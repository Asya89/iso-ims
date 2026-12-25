<?php

namespace App\Http\Requests;

use App\Enums\MembershipRole;
use App\Enums\TaskPriority;
use App\Enums\TaskRecurrenceFrequency;
use App\Models\Organization;
use App\Models\Standard;
use App\Models\Task;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $organization = app(CurrentOrganization::class)->get($this->user());

        return $organization instanceof Organization
            && ($this->user()?->can('create', [Task::class, $organization]) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->taskRules();
    }

    /**
     * @return array<string, mixed>
     */
    protected function taskRules(?Task $task = null): array
    {
        $organization = app(CurrentOrganization::class)->get($this->user());
        $activeStandardIds = $organization?->activeStandards()->pluck('standards.id')->all() ?? [];

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'standard_id' => ['required', 'integer', Rule::in($activeStandardIds)],
            'responsible_user_id' => [
                'required',
                'integer',
                Rule::exists('organization_memberships', 'user_id')->where(function ($query) use ($organization) {
                    $query->where('organization_id', $organization?->id)->where('status', 'active');
                }),
            ],
            'priority' => ['required', Rule::enum(TaskPriority::class)],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['required', 'date', Rule::when($this->filled('start_date'), ['after_or_equal:start_date'])],
            'is_recurring' => ['sometimes', 'boolean'],
            'recurrence_frequency' => ['nullable', 'required_if:is_recurring,true,1', Rule::enum(TaskRecurrenceFrequency::class)],
            'recurrence_interval' => ['nullable', 'integer', 'min:1', 'max:365'],
            'recurrence_ends_on' => ['nullable', 'date', 'after_or_equal:due_date'],
            'document_id' => [
                'nullable',
                'integer',
                Rule::exists('documents', 'id')->where('organization_id', $organization?->id),
            ],
            'register_record_id' => [
                'nullable',
                'integer',
                Rule::exists($this->registerRecordTable(), 'id')->where(function ($query) use ($organization) {
                    $query->where('organization_id', $organization?->id);
                }),
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $organization = app(CurrentOrganization::class)->get($this->user());
        $user = $this->user();

        if (
            $organization
            && $user
            && ! $user->hasActiveRole($organization, [MembershipRole::Owner, MembershipRole::Admin, MembershipRole::Manager])
        ) {
            $this->merge(['responsible_user_id' => $user->id]);
        }

        if (! $this->boolean('is_recurring')) {
            $this->merge([
                'is_recurring' => false,
                'recurrence_frequency' => null,
                'recurrence_interval' => 1,
                'recurrence_ends_on' => null,
            ]);
        }

        foreach (['document_id', 'register_record_id', 'start_date', 'description'] as $field) {
            if ($this->input($field) === '') {
                $this->merge([$field => null]);
            }
        }
    }

    private function registerRecordTable(): string
    {
        $standardCode = Standard::query()->where('id', $this->integer('standard_id'))->value('code');

        return $standardCode === 'ISO_IEC_27001' ? 'iso27001_register_records' : 'iso22000_register_records';
    }
}
