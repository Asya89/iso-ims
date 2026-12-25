<?php

namespace App\Support;

use App\Enums\TaskRecurrenceFrequency;
use App\Enums\TaskStatus;
use App\Models\Organization;
use App\Models\Standard;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class TaskService
{
    public function __construct(private TaskNotificationService $notifications) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(Organization $organization, User $user, array $payload): Task
    {
        return DB::transaction(function () use ($organization, $user, $payload) {
            $task = $organization->tasks()->create([
                'standard_id' => $payload['standard_id'],
                'title' => $payload['title'],
                'description' => $payload['description'] ?? null,
                'responsible_user_id' => $payload['responsible_user_id'],
                'created_by' => $user->id,
                'priority' => $payload['priority'],
                'start_date' => $payload['start_date'] ?? null,
                'due_date' => $payload['due_date'],
                'status' => TaskStatus::Pending,
                'is_recurring' => (bool) ($payload['is_recurring'] ?? false),
                'recurrence_frequency' => $payload['recurrence_frequency'] ?? null,
                'recurrence_interval' => $payload['recurrence_interval'] ?? 1,
                'recurrence_ends_on' => $payload['recurrence_ends_on'] ?? null,
                'document_id' => $payload['document_id'] ?? null,
                ...$this->registerRecordLinks($payload),
            ]);

            $this->notifications->notifyAssignment($task);

            return $task;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(Task $task, array $payload): Task
    {
        $previousAssignee = $task->responsible_user_id;

        $task->update([
            'standard_id' => $payload['standard_id'],
            'title' => $payload['title'],
            'description' => $payload['description'] ?? null,
            'responsible_user_id' => $payload['responsible_user_id'],
            'priority' => $payload['priority'],
            'start_date' => $payload['start_date'] ?? null,
            'due_date' => $payload['due_date'],
            'status' => $payload['status'] ?? $task->status,
            'is_recurring' => (bool) ($payload['is_recurring'] ?? false),
            'recurrence_frequency' => $payload['recurrence_frequency'] ?? null,
            'recurrence_interval' => $payload['recurrence_interval'] ?? 1,
            'recurrence_ends_on' => $payload['recurrence_ends_on'] ?? null,
            'document_id' => $payload['document_id'] ?? null,
            ...$this->registerRecordLinks($payload),
        ]);

        if ((int) $previousAssignee !== (int) $task->responsible_user_id) {
            $this->notifications->notifyAssignment($task->fresh());
        }

        return $task->fresh();
    }

    public function complete(Task $task): Task
    {
        return DB::transaction(function () use ($task) {
            $task->update([
                'status' => TaskStatus::Completed,
                'completed_at' => now(),
            ]);

            if ($task->is_recurring) {
                $this->createNextOccurrence($task->fresh());
            }

            return $task->fresh();
        });
    }

    public function cancel(Task $task): Task
    {
        $task->update([
            'status' => TaskStatus::Cancelled,
        ]);

        return $task->fresh();
    }

    private function createNextOccurrence(Task $task): ?Task
    {
        $frequency = $task->recurrence_frequency;
        $interval = max(1, (int) $task->recurrence_interval);

        if (! $frequency instanceof TaskRecurrenceFrequency) {
            return null;
        }

        $nextDue = $this->shiftDate($task->due_date, $frequency, $interval);
        $nextStart = $task->start_date ? $this->shiftDate($task->start_date, $frequency, $interval) : null;

        if ($task->recurrence_ends_on && $nextDue->gt($task->recurrence_ends_on)) {
            return null;
        }

        $next = $task->organization->tasks()->create([
            'standard_id' => $task->standard_id,
            'title' => $task->title,
            'description' => $task->description,
            'responsible_user_id' => $task->responsible_user_id,
            'created_by' => $task->created_by,
            'priority' => $task->priority,
            'start_date' => $nextStart,
            'due_date' => $nextDue,
            'status' => TaskStatus::Pending,
            'is_recurring' => true,
            'recurrence_frequency' => $frequency,
            'recurrence_interval' => $interval,
            'recurrence_ends_on' => $task->recurrence_ends_on,
            'parent_task_id' => $task->parent_task_id ?: $task->id,
            'document_id' => $task->document_id,
            'iso22000_register_record_id' => $task->iso22000_register_record_id,
            'iso27001_register_record_id' => $task->iso27001_register_record_id,
        ]);

        $this->notifications->notifyAssignment($next);

        return $next;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{iso22000_register_record_id: int|null, iso27001_register_record_id: int|null}
     */
    private function registerRecordLinks(array $payload): array
    {
        $recordId = $payload['register_record_id'] ?? null;
        $standardCode = Standard::query()->where('id', $payload['standard_id'] ?? null)->value('code');

        return [
            'iso22000_register_record_id' => $standardCode === 'ISO_22000' ? $recordId : null,
            'iso27001_register_record_id' => $standardCode === 'ISO_IEC_27001' ? $recordId : null,
        ];
    }

    private function shiftDate(CarbonInterface $date, TaskRecurrenceFrequency $frequency, int $interval): CarbonInterface
    {
        return match ($frequency) {
            TaskRecurrenceFrequency::Daily => $date->copy()->addDays($interval),
            TaskRecurrenceFrequency::Weekly => $date->copy()->addWeeks($interval),
            TaskRecurrenceFrequency::Monthly => $date->copy()->addMonths($interval),
            TaskRecurrenceFrequency::Yearly => $date->copy()->addYears($interval),
        };
    }
}
