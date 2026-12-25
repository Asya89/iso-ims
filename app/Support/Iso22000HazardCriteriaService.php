<?php

namespace App\Support;

use App\Models\Iso22000HazardCriterion;
use App\Models\Organization;
use App\Models\User;

class Iso22000HazardCriteriaService
{
    public function forOrganization(Organization $organization): Iso22000HazardCriterion
    {
        return Iso22000HazardCriterion::query()->firstOrCreate(
            ['organization_id' => $organization->id],
            [
                'methodology_name' => 'ISO 22000 hazard evaluation',
                'methodology_description' => 'Organization-defined severity and likelihood scales for food safety hazard analysis. Scores do not automatically classify a hazard as a CCP or OPRP.',
                'severity_scale' => $this->defaultSeverityScale(),
                'likelihood_scale' => $this->defaultLikelihoodScale(),
                'evaluation_guidance' => 'Record the evaluation and justification. CCP or OPRP decisions must be made and justified by the organization.',
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(Organization $organization, User $user, array $payload): Iso22000HazardCriterion
    {
        $criteria = $this->forOrganization($organization);
        $criteria->update([
            'methodology_name' => $payload['methodology_name'],
            'methodology_description' => $payload['methodology_description'] ?? null,
            'severity_scale' => $payload['severity_scale'],
            'likelihood_scale' => $payload['likelihood_scale'],
            'evaluation_guidance' => $payload['evaluation_guidance'] ?? null,
            'updated_by' => $user->id,
        ]);

        return $criteria->fresh();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function defaultSeverityScale(): array
    {
        return [
            ['value' => 'negligible', 'label' => 'Negligible'],
            ['value' => 'minor', 'label' => 'Minor'],
            ['value' => 'moderate', 'label' => 'Moderate'],
            ['value' => 'major', 'label' => 'Major'],
            ['value' => 'severe', 'label' => 'Severe'],
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function defaultLikelihoodScale(): array
    {
        return [
            ['value' => 'rare', 'label' => 'Rare'],
            ['value' => 'unlikely', 'label' => 'Unlikely'],
            ['value' => 'possible', 'label' => 'Possible'],
            ['value' => 'likely', 'label' => 'Likely'],
            ['value' => 'almost_certain', 'label' => 'Almost certain'],
        ];
    }
}
