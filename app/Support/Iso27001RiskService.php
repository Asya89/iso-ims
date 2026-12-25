<?php

namespace App\Support;

use App\Enums\Iso27001\RiskStatus;
use App\Models\Iso27001Risk;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Iso27001RiskService
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(Organization $organization, User $user, array $payload): Iso27001Risk
    {
        return DB::transaction(function () use ($organization, $user, $payload) {
            $status = RiskStatus::from($payload['status'] ?? RiskStatus::Draft->value);
            $risk = $organization->iso27001Risks()->create([
                ...$this->attributes($payload),
                'created_by' => $user->id,
                'status' => $status,
                'current_revision' => 1,
            ]);

            $this->assertReady($risk->fresh(), $status);
            $this->writeReview($risk->fresh(), $user, 'Risk created');

            return $risk->fresh(['riskOwner', 'reviews']);
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(Iso27001Risk $risk, User $user, array $payload): Iso27001Risk
    {
        return DB::transaction(function () use ($risk, $user, $payload) {
            $risk->update([
                ...$this->attributes($payload),
                'current_revision' => $risk->current_revision + 1,
            ]);

            $this->assertReady($risk->fresh(), $risk->status);
            $this->writeReview($risk->fresh(), $user, 'Risk updated');

            return $risk->fresh(['riskOwner', 'reviews']);
        });
    }

    public function transition(Iso27001Risk $risk, User $user, RiskStatus $status, string $summary): Iso27001Risk
    {
        $this->assertReady($risk, $status);

        return DB::transaction(function () use ($risk, $user, $status, $summary) {
            $risk->update([
                'status' => $status,
                'current_revision' => $risk->current_revision + 1,
                'reviewed_by' => $status === RiskStatus::Reviewed ? $user->id : $risk->reviewed_by,
                'reviewed_at' => $status === RiskStatus::Reviewed ? now() : $risk->reviewed_at,
            ]);

            $this->writeReview($risk->fresh(), $user, $summary);

            return $risk->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function attributes(array $payload): array
    {
        return [
            'asset_name' => $payload['asset_name'],
            'asset_owner' => $payload['asset_owner'],
            'threat' => $payload['threat'],
            'vulnerability' => $payload['vulnerability'],
            'confidentiality_impact' => $payload['confidentiality_impact'] ?? null,
            'integrity_impact' => $payload['integrity_impact'] ?? null,
            'availability_impact' => $payload['availability_impact'] ?? null,
            'likelihood' => $payload['likelihood'] ?? null,
            'consequence' => $payload['consequence'] ?? null,
            'existing_controls' => $payload['existing_controls'] ?? null,
            'risk_owner_id' => $payload['risk_owner_id'],
            'treatment_plan' => $payload['treatment_plan'] ?? null,
            'initial_risk' => $payload['initial_risk'] ?? null,
            'residual_risk' => $payload['residual_risk'] ?? null,
            'annex_a_references' => $payload['annex_a_references'] ?? null,
            'soa_reference' => $payload['soa_reference'] ?? null,
        ];
    }

    private function assertReady(Iso27001Risk $risk, RiskStatus $status): void
    {
        if ($status === RiskStatus::Draft || $status === RiskStatus::Archived) {
            return;
        }

        $errors = [];

        foreach ([
            'confidentiality_impact' => 'Confidentiality impact is required before submission.',
            'integrity_impact' => 'Integrity impact is required before submission.',
            'availability_impact' => 'Availability impact is required before submission.',
            'likelihood' => 'Likelihood is required before submission.',
            'consequence' => 'Consequence is required before submission.',
            'existing_controls' => 'Existing controls are required before submission.',
            'initial_risk' => 'Initial risk is required before submission.',
        ] as $field => $message) {
            $value = $risk->{$field};
            if ($value instanceof \BackedEnum) {
                $value = $value->value;
            }
            if (blank($value)) {
                $errors[$field] = $message;
            }
        }

        if ($status === RiskStatus::Reviewed) {
            foreach ([
                'treatment_plan' => 'Treatment plan is required before review.',
                'residual_risk' => 'Residual risk is required before review.',
                'annex_a_references' => 'Annex A references are required before review.',
            ] as $field => $message) {
                if (blank($risk->{$field})) {
                    $errors[$field] = $message;
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function writeReview(Iso27001Risk $risk, User $user, string $summary): void
    {
        $risk->reviews()->create([
            'revision_number' => $risk->current_revision,
            'status' => $risk->status,
            'snapshot' => [
                'asset_name' => $risk->asset_name,
                'asset_owner' => $risk->asset_owner,
                'threat' => $risk->threat,
                'vulnerability' => $risk->vulnerability,
                'confidentiality_impact' => $risk->confidentiality_impact?->value,
                'integrity_impact' => $risk->integrity_impact?->value,
                'availability_impact' => $risk->availability_impact?->value,
                'likelihood' => $risk->likelihood,
                'consequence' => $risk->consequence,
                'existing_controls' => $risk->existing_controls,
                'risk_owner_id' => $risk->risk_owner_id,
                'treatment_plan' => $risk->treatment_plan,
                'initial_risk' => $risk->initial_risk,
                'residual_risk' => $risk->residual_risk,
                'annex_a_references' => $risk->annex_a_references,
                'soa_reference' => $risk->soa_reference,
            ],
            'changed_by' => $user->id,
            'change_summary' => $summary,
        ]);
    }
}
