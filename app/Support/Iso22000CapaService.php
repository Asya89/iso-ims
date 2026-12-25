<?php

namespace App\Support;

use App\Enums\Iso22000\CapaSource;
use App\Enums\Iso22000\CapaStatus;
use App\Models\Iso22000AuditFinding;
use App\Models\Iso22000Capa;
use App\Models\Iso22000Hazard;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Iso22000CapaService
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(Organization $organization, User $user, array $payload): Iso22000Capa
    {
        return DB::transaction(function () use ($organization, $user, $payload) {
            $status = CapaStatus::from($payload['status'] ?? CapaStatus::Draft->value);
            $this->assertLinks($organization, $payload);

            $capa = $organization->iso22000Capas()->create([
                ...$this->attributes($payload),
                'created_by' => $user->id,
                'status' => $status,
                'current_revision' => 1,
            ]);

            $this->assertReady($capa->fresh(), $status);
            $this->syncFindingLink($capa->fresh());
            $this->writeReview($capa->fresh(), $user, 'CAPA created');

            return $capa->fresh(['responsibleUser', 'finding', 'hazard', 'reviews']);
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(Iso22000Capa $capa, User $user, array $payload): Iso22000Capa
    {
        return DB::transaction(function () use ($capa, $user, $payload) {
            $this->assertLinks($capa->organization, $payload, $capa);
            $previousFindingId = $capa->iso22000_audit_finding_id;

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

            return $fresh->fresh(['responsibleUser', 'finding', 'hazard', 'reviews']);
        });
    }

    public function submitForVerification(Iso22000Capa $capa, User $user): Iso22000Capa
    {
        if (blank($capa->implementation_evidence)) {
            throw ValidationException::withMessages([
                'implementation_evidence' => __('iso22000.messages.implementation_required'),
            ]);
        }

        if (blank($capa->root_cause) || blank($capa->corrective_action_plan)) {
            throw ValidationException::withMessages([
                'root_cause' => __('iso22000.messages.root_cause_required'),
            ]);
        }

        return DB::transaction(function () use ($capa, $user) {
            $capa->update([
                'status' => CapaStatus::PendingVerification,
                'current_revision' => $capa->current_revision + 1,
            ]);

            $this->writeReview($capa->fresh(), $user, __('iso22000.messages.capa_submitted'));

            return $capa->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function verify(Iso22000Capa $capa, User $user, array $payload): Iso22000Capa
    {
        if ($capa->status !== CapaStatus::PendingVerification) {
            throw ValidationException::withMessages([
                'status' => __('iso22000.messages.verify_after_evidence'),
            ]);
        }

        if (blank($payload['effectiveness_verification'] ?? null)) {
            throw ValidationException::withMessages([
                'effectiveness_verification' => __('iso22000.messages.effectiveness_required'),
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
    public function close(Iso22000Capa $capa, User $user, array $payload): Iso22000Capa
    {
        if (blank($capa->effectiveness_verification) || $capa->effectiveness_verified_at === null) {
            throw ValidationException::withMessages([
                'effectiveness_verification' => __('iso22000.messages.effectiveness_before_close'),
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
            'iso22000_audit_finding_id' => $payload['iso22000_audit_finding_id'] ?? null,
            'iso22000_hazard_id' => $payload['iso22000_hazard_id'] ?? null,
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
    private function assertLinks(Organization $organization, array $payload, ?Iso22000Capa $capa = null): void
    {
        $source = CapaSource::from($payload['source']);
        $findingId = $payload['iso22000_audit_finding_id'] ?? null;
        $hazardId = $payload['iso22000_hazard_id'] ?? null;

        if ($source === CapaSource::Audit && blank($findingId)) {
            throw ValidationException::withMessages([
                'iso22000_audit_finding_id' => __('iso22000.messages.finding_required'),
            ]);
        }

        if ($findingId) {
            $finding = Iso22000AuditFinding::query()
                ->whereKey($findingId)
                ->whereHas('audit', fn ($query) => $query->where('organization_id', $organization->id))
                ->first();

            if (! $finding) {
                throw ValidationException::withMessages([
                    'iso22000_audit_finding_id' => __('iso22000.messages.finding_unavailable'),
                ]);
            }

            if ($finding->iso22000_capa_id && $finding->iso22000_capa_id !== $capa?->id) {
                throw ValidationException::withMessages([
                    'iso22000_audit_finding_id' => __('iso22000.messages.finding_linked'),
                ]);
            }
        }

        if ($hazardId) {
            $exists = Iso22000Hazard::query()
                ->whereKey($hazardId)
                ->where('organization_id', $organization->id)
                ->exists();

            if (! $exists) {
                throw ValidationException::withMessages([
                    'iso22000_hazard_id' => __('iso22000.messages.hazard_unavailable'),
                ]);
            }
        }
    }

    private function assertReady(Iso22000Capa $capa, CapaStatus $status): void
    {
        if ($status === CapaStatus::Draft) {
            return;
        }

        $errors = [];

        if (blank($capa->description)) {
            $errors['description'] = __('iso22000.messages.description_required');
        }

        if ($capa->deadline === null) {
            $errors['deadline'] = __('iso22000.messages.deadline_required');
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function syncFindingLink(Iso22000Capa $capa, ?int $previousFindingId = null): void
    {
        if ($previousFindingId && $previousFindingId !== $capa->iso22000_audit_finding_id) {
            Iso22000AuditFinding::query()
                ->whereKey($previousFindingId)
                ->where('iso22000_capa_id', $capa->id)
                ->update(['iso22000_capa_id' => null]);
        }

        if ($capa->iso22000_audit_finding_id) {
            Iso22000AuditFinding::query()
                ->whereKey($capa->iso22000_audit_finding_id)
                ->update(['iso22000_capa_id' => $capa->id]);
        }
    }

    private function writeReview(Iso22000Capa $capa, User $user, string $summary): void
    {
        $capa->reviews()->create([
            'revision_number' => $capa->current_revision,
            'status' => $capa->status,
            'snapshot' => [
                'source' => $capa->source->value,
                'iso22000_audit_finding_id' => $capa->iso22000_audit_finding_id,
                'iso22000_hazard_id' => $capa->iso22000_hazard_id,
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
