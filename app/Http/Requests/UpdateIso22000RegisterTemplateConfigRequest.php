<?php

namespace App\Http\Requests;

use App\Models\Iso22000RegisterRecord;
use App\Models\Organization;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;

class UpdateIso22000RegisterTemplateConfigRequest extends FormRequest
{
    public function authorize(): bool
    {
        $organization = app(CurrentOrganization::class)->get($this->user());

        return $organization instanceof Organization
            && ($this->user()?->can('configure', [Iso22000RegisterRecord::class, $organization]) ?? false);
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('retention_days') === '') {
            $this->merge(['retention_days' => null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['required', 'boolean'],
            'retention_days' => ['nullable', 'integer', 'min:1', 'max:36500'],
            'field_overrides' => ['nullable', 'array'],
            'field_overrides.*.required' => ['nullable', 'boolean'],
            'field_overrides.*.unit' => ['nullable', 'string', 'max:32'],
            'field_overrides.*.order' => ['nullable', 'integer', 'min:1', 'max:999'],
            'field_overrides.*.help_hy' => ['nullable', 'string', 'max:1000'],
            'field_overrides.*.options' => ['nullable', 'array'],
            'field_overrides.*.options.*.value' => ['required_with:field_overrides.*.options', 'string', 'max:64'],
            'field_overrides.*.options.*.label_hy' => ['required_with:field_overrides.*.options', 'string', 'max:255'],
        ];
    }
}
