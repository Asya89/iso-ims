<?php

namespace App\Support;

use App\Models\Iso22000OrganizationRegisterTemplate;
use App\Models\Iso22000RegisterTemplate;
use App\Models\Iso22000RegisterTemplateVersion;
use App\Models\Organization;

class Iso22000RegisterSchema
{
    /**
     * @return array{fields: list<array<string, mixed>>}
     */
    public function effectiveSchema(Iso22000RegisterTemplate $template, Organization $organization, ?Iso22000RegisterTemplateVersion $version = null): array
    {
        $version ??= $template->currentVersion();
        $schema = $version?->schema ?? ['fields' => []];
        $config = $this->configFor($organization, $template);

        return $this->applyOverrides($schema, $config?->field_overrides ?? []);
    }

    public function configFor(Organization $organization, Iso22000RegisterTemplate $template): Iso22000OrganizationRegisterTemplate
    {
        return Iso22000OrganizationRegisterTemplate::query()->firstOrCreate(
            [
                'organization_id' => $organization->id,
                'iso22000_register_template_id' => $template->id,
            ],
            [
                'enabled' => true,
                'retention_days' => null,
                'field_overrides' => [],
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $schema
     * @param  array<string, mixed>  $overrides
     * @return array{fields: list<array<string, mixed>>}
     */
    public function applyOverrides(array $schema, array $overrides): array
    {
        $fields = collect($schema['fields'] ?? [])
            ->map(function (array $field) use ($overrides) {
                $override = $overrides[$field['key']] ?? [];

                if (array_key_exists('required', $override)) {
                    $field['required'] = (bool) $override['required'];
                }

                if (array_key_exists('unit', $override) && $override['unit'] !== null && $override['unit'] !== '') {
                    $field['unit'] = $override['unit'];
                }

                if (array_key_exists('order', $override) && $override['order'] !== null && $override['order'] !== '') {
                    $field['order'] = (int) $override['order'];
                }

                if (! empty($override['options']) && is_array($override['options'])) {
                    $field['options'] = $override['options'];
                }

                if (array_key_exists('help_hy', $override)) {
                    $field['help_hy'] = $override['help_hy'];
                }

                return $field;
            })
            ->sortBy('order')
            ->values()
            ->all();

        return ['fields' => $fields];
    }

    /**
     * @param  array<string, mixed>  $schema
     * @return list<array<string, mixed>>
     */
    public function fields(array $schema): array
    {
        return collect($schema['fields'] ?? [])->sortBy('order')->values()->all();
    }
}
