<?php

namespace App\Http\Controllers;

use App\Enums\AppNotificationType;
use App\Models\AppNotification;
use App\Models\Organization;
use App\Support\CurrentOrganization;
use App\Support\TaskNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(
        Request $request,
        CurrentOrganization $currentOrganization,
        TaskNotificationService $notifications,
    ): Response {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->authorize('view', $organization);
        $notifications->syncDeadlineNotifications($organization, $request->user());

        $items = AppNotification::query()
            ->with('task:id,title')
            ->where('organization_id', $organization->id)
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get()
            ->map(fn (AppNotification $notification) => [
                'id' => $notification->id,
                'type' => $notification->type->value,
                'title' => $this->localizedTitle($notification),
                'body' => $this->localizedBody($notification),
                'read_at' => $notification->read_at?->toDayDateTimeString(),
                'created_at' => $notification->created_at?->toDayDateTimeString(),
                'task_id' => $notification->task_id,
                'task_title' => $notification->task?->title,
            ]);

        return Inertia::render('Notifications/Index', [
            'organization' => [
                'id' => $organization->id,
                'name' => $organization->name,
            ],
            'notifications' => $items,
        ]);
    }

    public function markRead(
        Request $request,
        AppNotification $notification,
        CurrentOrganization $currentOrganization,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        abort_unless($notification->organization_id === $organization->id, 404);
        abort_unless($notification->user_id === $request->user()->id, 404);

        $notification->update(['read_at' => now()]);

        if ($notification->task_id) {
            return redirect()->route('tasks.show', $notification->task_id);
        }

        return redirect()->route('notifications');
    }

    public function markAllRead(Request $request, CurrentOrganization $currentOrganization): RedirectResponse
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->authorize('view', $organization);

        AppNotification::query()
            ->where('organization_id', $organization->id)
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return redirect()->route('notifications');
    }

    private function currentOrganization(Request $request, CurrentOrganization $currentOrganization): Organization
    {
        $organization = $currentOrganization->get($request->user());

        abort_unless($organization !== null, 403);

        return $organization;
    }

    private function localizedTitle(AppNotification $notification): string
    {
        return match ($notification->type) {
            AppNotificationType::Assignment => __('ui.notifications.assignment_title'),
            AppNotificationType::Overdue => __('ui.notifications.overdue_title'),
            AppNotificationType::UpcomingDeadline => __('ui.notifications.upcoming_title'),
        };
    }

    private function localizedBody(AppNotification $notification): string
    {
        $title = $notification->task?->title ?? '';

        return match ($notification->type) {
            AppNotificationType::Assignment => __('ui.notifications.assignment_body', ['title' => $title]),
            AppNotificationType::Overdue => __('ui.notifications.overdue_body', ['title' => $title]),
            AppNotificationType::UpcomingDeadline => __('ui.notifications.upcoming_body', [
                'title' => $title,
                'date' => $notification->task?->due_date?->toDateString() ?? '',
            ]),
        };
    }
}
