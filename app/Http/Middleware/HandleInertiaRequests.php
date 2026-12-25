<?php

namespace App\Http\Middleware;

use App\Models\AppNotification;
use App\Models\Document;
use App\Models\Organization;
use App\Models\Task;
use App\Support\CurrentOrganization;
use App\Support\Locale;
use App\Support\TaskNotificationService;
use App\Support\TranslationCatalog;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $currentOrganization = app(CurrentOrganization::class)->get($user);

        if ($user && $currentOrganization) {
            app(TaskNotificationService::class)->syncDeadlineNotifications($currentOrganization, $user);
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'locale' => Locale::current(),
            'translations' => TranslationCatalog::shared(),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ] : null,
                'organization' => $currentOrganization ? [
                    'id' => $currentOrganization->id,
                    'name' => $currentOrganization->name,
                    'slug' => $currentOrganization->slug,
                ] : null,
                'role' => $currentOrganization ? $user?->roleIn($currentOrganization)?->value : null,
                'can' => $user && $currentOrganization ? [
                    'update' => $user->can('update', $currentOrganization),
                    'manageMembers' => $user->can('manageMembers', $currentOrganization),
                    'manageModules' => $user->can('manageModules', $currentOrganization),
                    'audit' => $user->can('audit', $currentOrganization),
                    'settings' => $user->can('viewSettings', $currentOrganization),
                    'manageDocuments' => $user->can('create', [Document::class, $currentOrganization]),
                    'manageTasks' => $user->can('create', [Task::class, $currentOrganization]),
                ] : null,
                'unreadNotifications' => $user && $currentOrganization
                    ? AppNotification::query()
                        ->where('organization_id', $currentOrganization->id)
                        ->where('user_id', $user->id)
                        ->whereNull('read_at')
                        ->count()
                    : 0,
                'modules' => $currentOrganization
                    ? $currentOrganization->activeStandards()
                        ->orderBy('name')
                        ->get(['standards.id', 'standards.code', 'standards.name', 'standards.title'])
                        ->map(fn ($standard) => [
                            'id' => $standard->id,
                            'code' => $standard->code,
                            'name' => $standard->name,
                            'title' => $standard->title,
                        ])
                    : [],
                'organizations' => $user
                    ? $user->activeOrganizations()
                        ->orderBy('name')
                        ->get()
                        ->map(fn (Organization $organization) => [
                            'id' => $organization->id,
                            'name' => $organization->name,
                            'role' => $organization->pivot->role,
                        ])
                    : [],
            ],
        ];
    }
}
