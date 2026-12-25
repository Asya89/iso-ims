<?php

namespace App\Support;

use App\Enums\AppNotificationType;
use App\Enums\TaskStatus;
use App\Models\AppNotification;
use App\Models\Organization;
use App\Models\Task;
use App\Models\User;

class TaskNotificationService
{
    public const UPCOMING_DAYS = 7;

    public function notifyAssignment(Task $task): void
    {
        AppNotification::query()->create([
            'organization_id' => $task->organization_id,
            'user_id' => $task->responsible_user_id,
            'task_id' => $task->id,
            'type' => AppNotificationType::Assignment,
            'title' => 'Task assigned',
            'body' => 'You were assigned the task "'.$task->title.'".',
        ]);
    }

    public function syncDeadlineNotifications(?Organization $organization = null, ?User $user = null): void
    {
        $query = Task::query()
            ->with('responsibleUser')
            ->whereIn('status', [TaskStatus::Pending->value, TaskStatus::InProgress->value]);

        if ($organization) {
            $query->where('organization_id', $organization->id);
        }

        if ($user) {
            $query->where('responsible_user_id', $user->id);
        }

        $today = now()->startOfDay();
        $upcomingLimit = $today->copy()->addDays(self::UPCOMING_DAYS);

        foreach ($query->get() as $task) {
            if ($task->due_date->lt($today)) {
                $this->rememberDeadlineNotification(
                    $task,
                    AppNotificationType::Overdue,
                    'Task overdue',
                    'The task "'.$task->title.'" is overdue.',
                );

                continue;
            }

            if ($task->due_date->lte($upcomingLimit)) {
                $this->rememberDeadlineNotification(
                    $task,
                    AppNotificationType::UpcomingDeadline,
                    'Upcoming task deadline',
                    'The task "'.$task->title.'" is due on '.$task->due_date->toDateString().'.',
                );
            }
        }
    }

    private function rememberDeadlineNotification(
        Task $task,
        AppNotificationType $type,
        string $title,
        string $body,
    ): void {
        AppNotification::query()->firstOrCreate(
            [
                'user_id' => $task->responsible_user_id,
                'task_id' => $task->id,
                'type' => $type,
            ],
            [
                'organization_id' => $task->organization_id,
                'title' => $title,
                'body' => $body,
            ],
        );
    }
}
