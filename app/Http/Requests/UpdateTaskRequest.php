<?php

namespace App\Http\Requests;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Support\CurrentOrganization;
use Illuminate\Validation\Rule;

class UpdateTaskRequest extends StoreTaskRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');
        $organization = app(CurrentOrganization::class)->get($this->user());

        if ($task instanceof Task && $organization && $task->organization_id !== $organization->id) {
            abort(404);
        }

        return $task instanceof Task && ($this->user()?->can('update', $task) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $task = $this->route('task');

        return [
            ...$this->taskRules($task instanceof Task ? $task : null),
            'status' => ['required', Rule::in([TaskStatus::Pending->value, TaskStatus::InProgress->value])],
        ];
    }
}
