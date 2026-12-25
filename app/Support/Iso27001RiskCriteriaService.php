<?php

namespace App\Support;

use App\Models\Iso27001RiskCriterion;
use App\Models\Organization;
use App\Models\User;

class Iso27001RiskCriteriaService
{
    public function forOrganization(Organization $organization): Iso27001RiskCriterion
    {
        return Iso27001RiskCriterion::query()->firstOrCreate(
            ['organization_id' => $organization->id],
            [
                'methodology_name' => 'ISO/IEC 27001 information security risk assessment',
                'methodology_description' => 'Organization-defined likelihood, consequence and CIA scales for information security risk management.',
                'likelihood_scale' => $this->defaultLikelihoodScale(),
                'consequence_scale' => $this->defaultConsequenceScale(),
                'cia_scale' => $this->defaultCiaScale(),
                'acceptance_criteria' => 'Record initial and residual risk against the organization acceptance criteria. Treatment and Annex A / SoA references remain organization-specific.',
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(Organization $organization, User $user, array $payload): Iso27001RiskCriterion
    {
        $criteria = $this->forOrganization($organization);
        $criteria->update([
            'methodology_name' => $payload['methodology_name'],
            'methodology_description' => $payload['methodology_description'] ?? null,
            'likelihood_scale' => $payload['likelihood_scale'],
            'consequence_scale' => $payload['consequence_scale'],
            'cia_scale' => $payload['cia_scale'],
            'acceptance_criteria' => $payload['acceptance_criteria'] ?? null,
            'updated_by' => $user->id,
        ]);

        return $criteria->fresh();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function defaultLikelihoodScale(): array
    {
        return [
            ['value' => '1', 'label' => '1 · Rare'],
            ['value' => '2', 'label' => '2 · Unlikely'],
            ['value' => '3', 'label' => '3 · Possible'],
            ['value' => '4', 'label' => '4 · Likely'],
            ['value' => '5', 'label' => '5 · Almost certain'],
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function defaultConsequenceScale(): array
    {
        return [
            ['value' => '1', 'label' => '1 · Insignificant'],
            ['value' => '2', 'label' => '2 · Minor'],
            ['value' => '3', 'label' => '3 · Moderate'],
            ['value' => '4', 'label' => '4 · Major'],
            ['value' => '5', 'label' => '5 · Severe'],
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function defaultCiaScale(): array
    {
        return [
            ['value' => 'low', 'label' => 'Low'],
            ['value' => 'medium', 'label' => 'Medium'],
            ['value' => 'high', 'label' => 'High'],
        ];
    }
}
