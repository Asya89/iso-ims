<?php

namespace App\Http\Requests;

use App\Enums\Iso22000\ReportType;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterIso22000ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $organization = app(CurrentOrganization::class)->get($this->user());

        return $organization !== null && ($this->user()?->can('view', $organization) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'date_from' => $this->filled('date_from') ? $this->input('date_from') : null,
            'date_to' => $this->filled('date_to') ? $this->input('date_to') : null,
            'status' => $this->filled('status') ? $this->input('status') : null,
            'responsible_user_id' => $this->filled('responsible_user_id') ? $this->input('responsible_user_id') : null,
            'category' => $this->filled('category') ? $this->input('category') : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'status' => ['nullable', 'string', 'max:64'],
            'responsible_user_id' => [
                'nullable',
                'integer',
                Rule::exists('organization_memberships', 'user_id')->where(function ($query) {
                    $organization = app(CurrentOrganization::class)->get($this->user());
                    $query->where('organization_id', $organization?->id)->where('status', 'active');
                }),
            ],
            'category' => ['nullable', 'string', 'max:64'],
            'report' => ['nullable', Rule::enum(ReportType::class)],
        ];
    }

    /**
     * @return array{date_from: string, date_to: string, status: string, responsible_user_id: string, category: string}
     */
    public function filters(): array
    {
        return [
            'date_from' => $this->string('date_from')->toString(),
            'date_to' => $this->string('date_to')->toString(),
            'status' => $this->string('status')->toString(),
            'responsible_user_id' => $this->string('responsible_user_id')->toString(),
            'category' => $this->string('category')->toString(),
        ];
    }
}
