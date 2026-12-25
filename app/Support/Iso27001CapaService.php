<?php

namespace App\Support;

use App\Enums\Iso27001\CapaSource;
use App\Enums\Iso27001\CapaStatus;
use App\Models\Iso27001AuditFinding;
use App\Models\Iso27001Capa;
use App\Models\Iso27001Risk;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Iso27001CapaService
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(Organization $organization, User $user, array $payload): Iso27001Capa
    {
        return DB::transaction(function () use ($organization, $user, $payload) {
            $status = CapaStatus::from($payload['status'] ?? CapaStatus::Draft->value);
            $this->assertLinks($organization, $payload);

            $capa = $organization->iso27001Capas()->create([
                ...$this->attributes($payload),
                'created_by' => $user->id,
                'status' => $status,
                'current_revision' => 1,
            ]);

            $this->assertReady($capa->fresh(), $status);
            $this->syncFindingLink($capa->fresh());
            $this->writeReview($capa->fresh(), $user, 'CAPA created');

            return $capa->fresh(['responsibleUser', 'finding', 'risk', 'reviews']);
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(Iso27001Capa $capa, User $user, array $payload): Iso27001Capa
    {
        return DB::transaction(function () use ($capa, $user, $payload) {
            $this->assertLinks($capa->organization, $payload, $capa);
            $previousFindingId = $capa->iso27001_audit_finding_id;

            $capa->update([
                ...$this->attributes($payload),
                'current_revision' => $capa->current_revision + 1,
                'status' => $capa->status === CapaStatus::Draft && ($payload['status'] ?? null) === CapaStatus::Open->value
                    ? CapaStatus::Open
                    : ($capa->status === CapaStatus::Open || $capa->status === CapaStatus::Draft
                        ? ($capa->hasActionProgress($payload) ? CapaStatus::InProgress : $capa->status)
                        : $capa->status),
            ]);

            $fresh = $capa->fresh();
            $this->assertReady($fresh, $fresh->status);
            $this->syncFindingLink($fresh, $previousFindingId);
            $this->writeReview($fresh, $user, 'CAPA updated');

            return $fresh->fresh(['responsibleUser', 'finding', 'risk', 'reviews']);
        });
    }

    public function submitForVerification(Iso27001Capa $capa, User $user): Iso27001Capa
    {
        if (blank($capa->implementation_evidence)) {
            throw ValidationException::withMessages([
                'implementation_evidence' => __('iso27001.messages.implementation_required'),
            ]);
        }

        if (blank($capa->root_cause) || blank($capa->corrective_action_plan)) {
            throw ValidationException::withMessages([
                'root_cause' => __('iso27001.messages.root_cause_required'),
            ]);
        }

        return DB::transaction(function () use ($capa, $user) {
            $capa->update([
                'status' => CapaStatus::PendingVerification,
                'current_revision' => $capa->current_revision + 1,
            ]);

            $this->writeReview($capa->fresh(), $user, __('iso27001.messages.capa_submitted'));

            return $capa->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function verify(Iso27001Capa $capa, User $user, array $payload): Iso27001Capa
    {
        if ($capa->status !== CapaStatus::PendingVerification) {
            throw ValidationException::withMessages([
                'status' => __('iso27001.messages.verify_after_evidence'),
            ]);
        }

        if (blank($payload['effectiveness_verification'] ?? null)) {
            throw ValidationException::withMessages([
                'effectiveness_verification' => __('iso27001.messages.effectiveness_required'),
            ]);
        }

        return DB::transaction(function () use ($capa, $user, $payload) {
            $capa->update([
                'effectiveness_verification' => $payload['effectiveness_verification'],
                'effectiveness_verified_by' => $user->id,
                'effectiveness_verified_at' => now(),
                'current_revision' => $capa->current_revision + 1,
            ]);

            $this->writeReview($capa->fresh(), $user, 'CAPA effectiveness verified');

            return $capa->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function close(Iso27001Capa $capa, User $user, array $payload): Iso27001Capa
    {
        if (blank($capa->effectiveness_verification) || $capa->effectiveness_verified_at === null) {
            throw ValidationException::withMessages([
                'effectiveness_verification' => __('iso27001.messages.effectiveness_before_close'),
            ]);
        }

        return DB::transaction(function () use ($capa, $user, $payload) {
            $capa->update([
                'status' => CapaStatus::Closed,
                'closure_notes' => $payload['closure_notes'] ?? $capa->closure_notes,
                'closed_by' => $user->id,
                'closed_at' => now(),
                'current_revision' => $capa->current_revision + 1,
            ]);

            $this->writeReview($capa->fresh(), $user, 'CAPA closure approved');

            return $capa->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function attributes(array $payload): array
    {
        return [
            'source' => $payload['source'],
            'iso27001_audit_finding_id' => $payload['iso27001_audit_finding_id'] ?? null,
            'iso27001_risk_id' => $payload['iso27001_risk_id'] ?? null,
            'description' => $payload['description'],
            'evidence' => $payload['evidence'] ?? null,
            'immediate_correction' => $payload['immediate_correction'] ?? null,
            'containment' => $payload['containment'] ?? null,
            'root_cause' => $payload['root_cause'] ?? null,
            'corrective_action_plan' => $payload['corrective_action_plan'] ?? null,
            'responsible_user_id' => $payload['responsible_user_id'],
            'deadline' => $payload['deadline'] ?? null,
            'implementation_evidence' => $payload['implementation_evidence'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function assertLinks(Organization $organization, array $payload, ?Iso27001Capa $capa = null): void
    {
        $source = CapaSource::from($payload['source']);
        $findingId = $payload['iso27001_audit_finding_id'] ?? null;
        $riskId = $payload['iso27001_risk_id'] ?? null;

        if ($source === CapaSource::Audit && blank($findingId)) {
            throw ValidationException::withMessages([
                'iso27001_audit_finding_id' => __('iso27001.messages.finding_required'),
            ]);
        }

        if ($findingId) {
            $finding = Iso27001AuditFinding::query()
                ->whereKey($findingId)
                ->whereHas('audit', fn ($query) => $query->where('organization_id', $organization->id))
                ->first();

            if (! $finding) {
                throw ValidationException::withMessages([
                    'iso27001_audit_finding_id' => __('iso27001.messages.finding_unavailable'),
                ]);
            }

            if ($finding->iso27001_capa_id && $finding->iso27001_capa_id !== $capa?->id) {
                throw ValidationException::withMessages([
                    'iso27001_audit_finding_id' => __('iso27001.messages.finding_linked'),
                ]);
            }
        }

        if ($riskId) {
            $exists = Iso27001Risk::query()
                ->whereKey($riskId)
                ->where('organization_id', $organization->id)
                ->exists();

            if (! $exists) {
                throw ValidationException::withMessages([
                    'iso27001_risk_id' => __('iso27001.messages.risk_unavailable'),
                ]);
            }
        }
    }

    private function assertReady(Iso27001Capa $capa, CapaStatus $status): void
    {
        if ($status === CapaStatus::Draft) {
            return;
        }

        $errors = [];

        if (blank($capa->description)) {
            $errors['description'] = __('iso27001.messages.description_required');
        }

        if ($capa->deadline === null) {
            $errors['deadline'] = __('iso27001.messages.deadline_required');
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function syncFindingLink(Iso27001Capa $capa, ?int $previousFindingId = null): void
    {
        if ($previousFindingId && $previousFindingId !== $capa->iso27001_audit_finding_id) {
            Iso27001AuditFinding::query()
                ->whereKey($previousFindingId)
                ->where('iso27001_capa_id', $capa->id)
                ->update(['iso27001_capa_id' => null]);
        }

        if ($capa->iso27001_audit_finding_id) {
            Iso27001AuditFinding::query()
                ->whereKey($capa->iso27001_audit_finding_id)
                ->update(['iso27001_capa_id' => $capa->id]);
        }
    }

    private function writeReview(Iso27001Capa $capa, User $user, string $summary): void
    {
        $capa->reviews()->create([
            'revision_number' => $capa->current_revision,
            'status' => $capa->status,
            'snapshot' => [
                'source' => $capa->source->value,
                'iso27001_audit_finding_id' => $capa->iso27001_audit_finding_id,
                'iso27001_risk_id' => $capa->iso27001_risk_id,
                'description' => $capa->description,
                'evidence' => $capa->evidence,
                'immediate_correction' => $capa->immediate_correction,
                'containment' => $capa->containment,
                'root_cause' => $capa->root_cause,
                'corrective_action_plan' => $capa->corrective_action_plan,
                'responsible_user_id' => $capa->responsible_user_id,
                'deadline' => $capa->deadline?->toDateString(),
                'implementation_evidence' => $capa->implementation_evidence,
                'effectiveness_verification' => $capa->effectiveness_verification,
                'closure_notes' => $capa->closure_notes,
            ],
            'changed_by' => $user->id,
            'change_summary' => $summary,
        ]);
    }
}
