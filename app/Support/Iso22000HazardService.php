<?php

namespace App\Support;

use App\Enums\Iso22000\HazardControlDecision;
use App\Enums\Iso22000\HazardStatus;
use App\Models\Iso22000Hazard;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Iso22000HazardService
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(Organization $organization, User $user, array $payload): Iso22000Hazard
    {
        return DB::transaction(function () use ($organization, $user, $payload) {
            $status = HazardStatus::from($payload['status'] ?? HazardStatus::Draft->value);
            $hazard = $organization->iso22000Hazards()->create([
                ...$this->attributes($payload),
                'created_by' => $user->id,
                'status' => $status,
                'current_revision' => 1,
                'control_decision' => $payload['control_decision'] ?? HazardControlDecision::Undecided->value,
            ]);

            $this->assertReady($hazard->fresh(), $status);
            $this->writeReview($hazard->fresh(), $user, 'Hazard created');

            return $hazard->fresh(['responsibleUser', 'reviews']);
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(Iso22000Hazard $hazard, User $user, array $payload): Iso22000Hazard
    {
        return DB::transaction(function () use ($hazard, $user, $payload) {
            $hazard->update([
                ...$this->attributes($payload),
                'current_revision' => $hazard->current_revision + 1,
            ]);

            $this->assertReady($hazard->fresh(), $hazard->status);
            $this->writeReview($hazard->fresh(), $user, 'Hazard updated');

            return $hazard->fresh(['responsibleUser', 'reviews']);
        });
    }

    public function transition(Iso22000Hazard $hazard, User $user, HazardStatus $status, string $summary): Iso22000Hazard
    {
        $this->assertReady($hazard, $status);

        return DB::transaction(function () use ($hazard, $user, $status, $summary) {
            $hazard->update([
                'status' => $status,
                'current_revision' => $hazard->current_revision + 1,
                'reviewed_by' => $status === HazardStatus::Reviewed ? $user->id : $hazard->reviewed_by,
                'reviewed_at' => $status === HazardStatus::Reviewed ? now() : $hazard->reviewed_at,
            ]);

            $this->writeReview($hazard->fresh(), $user, $summary);

            return $hazard->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function attributes(array $payload): array
    {
        return [
            'process_step' => $payload['process_step'],
            'product' => $payload['product'],
            'hazard_type' => $payload['hazard_type'],
            'hazard_name' => $payload['hazard_name'],
            'source' => $payload['source'] ?? null,
            'cause' => $payload['cause'] ?? null,
            'severity' => $payload['severity'] ?? null,
            'likelihood' => $payload['likelihood'] ?? null,
            'risk_evaluation' => $payload['risk_evaluation'] ?? null,
            'evaluation_justification' => $payload['evaluation_justification'] ?? null,
            'existing_control_measures' => $payload['existing_control_measures'] ?? null,
            'additional_control_measures' => $payload['additional_control_measures'] ?? null,
            'control_decision' => $payload['control_decision'] ?? HazardControlDecision::Undecided->value,
            'decision_justification' => $payload['decision_justification'] ?? null,
            'responsible_user_id' => $payload['responsible_user_id'],
        ];
    }

    private function assertReady(Iso22000Hazard $hazard, HazardStatus $status): void
    {
        if ($status === HazardStatus::Draft || $status === HazardStatus::Archived) {
            return;
        }

        $errors = [];

        foreach ([
            'source' => 'Source is required before submission.',
            'cause' => 'Cause is required before submission.',
            'severity' => 'Severity is required before submission.',
            'likelihood' => 'Likelihood is required before submission.',
            'risk_evaluation' => 'Risk evaluation is required before submission.',
            'evaluation_justification' => 'Evaluation justification is required before submission.',
            'existing_control_measures' => 'Existing control measures are required before submission.',
        ] as $field => $message) {
            if (blank($hazard->{$field})) {
                $errors[$field] = $message;
            }
        }

        if ($status === HazardStatus::Reviewed || $status === HazardStatus::Submitted) {
            if ($status === HazardStatus::Reviewed && $hazard->control_decision === HazardControlDecision::Undecided) {
                $errors['control_decision'] = 'A CCP, OPRP, PRP or not-significant decision is required before review. Hazards are not classified automatically.';
            }

            if ($hazard->control_decision !== HazardControlDecision::Undecided && blank($hazard->decision_justification)) {
                $errors['decision_justification'] = 'Decision justification is required when a control decision is recorded.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function writeReview(Iso22000Hazard $hazard, User $user, string $summary): void
    {
        $hazard->reviews()->create([
            'revision_number' => $hazard->current_revision,
            'status' => $hazard->status,
            'snapshot' => [
                'process_step' => $hazard->process_step,
                'product' => $hazard->product,
                'hazard_type' => $hazard->hazard_type->value,
                'hazard_name' => $hazard->hazard_name,
                'source' => $hazard->source,
                'cause' => $hazard->cause,
                'severity' => $hazard->severity,
                'likelihood' => $hazard->likelihood,
                'risk_evaluation' => $hazard->risk_evaluation,
                'evaluation_justification' => $hazard->evaluation_justification,
                'existing_control_measures' => $hazard->existing_control_measures,
                'additional_control_measures' => $hazard->additional_control_measures,
                'control_decision' => $hazard->control_decision->value,
                'decision_justification' => $hazard->decision_justification,
                'responsible_user_id' => $hazard->responsible_user_id,
            ],
            'changed_by' => $user->id,
            'change_summary' => $summary,
        ]);
    }
}
