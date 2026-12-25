<?php

namespace App\Support;

use App\Models\Iso27001OrganizationRegisterTemplate;
use App\Models\Iso27001RegisterTemplate;
use App\Models\Iso27001RegisterTemplateVersion;
use App\Models\Organization;

class Iso27001RegisterSchema
{
    /**
     * @return array{fields: list<array<string, mixed>>}
     */
    public function effectiveSchema(Iso27001RegisterTemplate $template, Organization $organization, ?Iso27001RegisterTemplateVersion $version = null): array
    {
        $version ??= $template->currentVersion();
        $schema = $version?->schema ?? ['fields' => []];
        $config = $this->configFor($organization, $template);

        return $this->applyOverrides($schema, $config?->field_overrides ?? []);
    }

    public function configFor(Organization $organization, Iso27001RegisterTemplate $template): Iso27001OrganizationRegisterTemplate
    {
        return Iso27001OrganizationRegisterTemplate::query()->firstOrCreate(
            [
                'organization_id' => $organization->id,
                'iso27001_register_template_id' => $template->id,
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
