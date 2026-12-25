<?php

namespace App\Http\Controllers;

use App\Enums\TaskPriority;
use App\Enums\TaskRecurrenceFrequency;
use App\Enums\TaskStatus;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Document;
use App\Models\Organization;
use App\Models\Task;
use App\Models\User;
use App\Support\CurrentOrganization;
use App\Support\TaskNotificationService;
use App\Support\TaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends Controller
{
    public function index(
        Request $request,
        CurrentOrganization $currentOrganization,
        TaskNotificationService $notifications,
    ): Response {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->authorize('viewAny', [Task::class, $organization]);
        $notifications->syncDeadlineNotifications($organization);

        $activeStandardIds = $organization->activeStandards()->pluck('standards.id');
        $today = now()->toDateString();
        $view = $request->string('view')->toString() ?: 'all';

        $tasks = $organization->tasks()
            ->with(['standard:id,code,name', 'responsibleUser:id,name'])
            ->whereIn('standard_id', $activeStandardIds)
            ->when($view === 'upcoming', function ($query) use ($today) {
                $query->whereIn('status', [TaskStatus::Pending->value, TaskStatus::InProgress->value])
                    ->whereDate('due_date', '>=', $today);
            })
            ->when($view === 'overdue', function ($query) use ($today) {
                $query->whereIn('status', [TaskStatus::Pending->value, TaskStatus::InProgress->value])
                    ->whereDate('due_date', '<', $today);
            })
            ->when($view === 'completed', fn ($query) => $query->where('status', TaskStatus::Completed->value))
            ->when($request->integer('standard_id'), fn ($query, int $standardId) => $query->where('standard_id', $standardId))
            ->when($request->integer('responsible_user_id'), fn ($query, int $userId) => $query->where('responsible_user_id', $userId))
            ->when($request->date('due_from'), fn ($query, $date) => $query->whereDate('due_date', '>=', $date))
            ->when($request->date('due_to'), fn ($query, $date) => $query->whereDate('due_date', '<=', $date))
            ->when($request->string('status')->toString(), function ($query, string $status) use ($today) {
                if ($status === TaskStatus::Overdue->value) {
                    $query->whereIn('status', [TaskStatus::Pending->value, TaskStatus::InProgress->value])
                        ->whereDate('due_date', '<', $today);

                    return;
                }

                $query->where('status', $status);

                if (in_array($status, [TaskStatus::Pending->value, TaskStatus::InProgress->value], true)) {
                    $query->whereDate('due_date', '>=', $today);
                }
            })
            ->orderBy('due_date')
            ->orderBy('id')
            ->get()
            ->map(fn (Task $task) => $this->listItem($task));

        return Inertia::render('Tasks/Index', [
            'organization' => $this->organizationPayload($organization),
            'tasks' => $tasks,
            'filters' => [
                'view' => $view,
                'standard_id' => $request->integer('standard_id') ?: '',
                'status' => $request->string('status')->toString(),
                'responsible_user_id' => $request->integer('responsible_user_id') ?: '',
                'due_from' => $request->string('due_from')->toString(),
                'due_to' => $request->string('due_to')->toString(),
            ],
            'options' => $this->filterOptions($organization),
            'can' => [
                'create' => $request->user()->can('create', [Task::class, $organization])
                    && $activeStandardIds->isNotEmpty(),
            ],
        ]);
    }

    public function create(Request $request, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->authorize('create', [Task::class, $organization]);
        abort_unless($organization->activeStandards()->exists(), 403);

        return Inertia::render('Tasks/Create', [
            'organization' => $this->organizationPayload($organization),
            'options' => $this->formOptions($organization, $request->user()),
            'can' => [
                'assign' => $request->user()->can('assign', [Task::class, $organization]),
            ],
        ]);
    }

    public function store(
        StoreTaskRequest $request,
        CurrentOrganization $currentOrganization,
        TaskService $tasks,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        abort_unless($organization->activeStandards()->exists(), 403);

        $task = $tasks->create($organization, $request->user(), $request->validated());

        return redirect()->route('tasks.show', $task);
    }

    public function show(
        Request $request,
        Task $task,
        CurrentOrganization $currentOrganization,
        TaskNotificationService $notifications,
    ): Response {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureTaskAccessible($task, $organization);
        $this->authorize('view', $task);
        $notifications->syncDeadlineNotifications($organization, $request->user());

        $task->load([
            'standard:id,code,name',
            'responsibleUser:id,name',
            'creator:id,name',
            'document:id,code,title',
            'iso22000RegisterRecord:id,record_date,iso22000_register_template_id',
            'iso22000RegisterRecord.template:id,code,name',
            'iso27001RegisterRecord:id,record_date,iso27001_register_template_id',
            'iso27001RegisterRecord.template:id,code,name',
            'parent:id,title',
        ]);

        return Inertia::render('Tasks/Show', [
            'organization' => $this->organizationPayload($organization),
            'task' => $this->detailPayload($task),
            'can' => [
                'update' => $request->user()->can('update', $task),
                'complete' => $request->user()->can('complete', $task),
                'cancel' => $request->user()->can('cancel', $task),
            ],
        ]);
    }

    public function edit(Request $request, Task $task, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureTaskAccessible($task, $organization);
        $this->authorize('update', $task);

        return Inertia::render('Tasks/Edit', [
            'organization' => $this->organizationPayload($organization),
            'task' => [
                'id' => $task->id,
                'title' => $task->title,
                'description' => $task->description,
                'standard_id' => $task->standard_id,
                'responsible_user_id' => $task->responsible_user_id,
                'priority' => $task->priority->value,
                'start_date' => $task->start_date?->toDateString(),
                'due_date' => $task->due_date?->toDateString(),
                'status' => $task->status->value,
                'is_recurring' => $task->is_recurring,
                'recurrence_frequency' => $task->recurrence_frequency?->value,
                'recurrence_interval' => $task->recurrence_interval,
                'recurrence_ends_on' => $task->recurrence_ends_on?->toDateString(),
                'document_id' => $task->document_id,
                'register_record_id' => $task->linkedRegisterRecordId(),
            ],
            'options' => $this->formOptions($organization, $request->user()),
            'can' => [
                'assign' => $request->user()->can('assign', [Task::class, $organization]),
            ],
        ]);
    }

    public function update(
        UpdateTaskRequest $request,
        Task $task,
        CurrentOrganization $currentOrganization,
        TaskService $tasks,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureTaskAccessible($task, $organization);

        $tasks->update($task, $request->validated());

        return redirect()->route('tasks.show', $task);
    }

    public function complete(
        Request $request,
        Task $task,
        CurrentOrganization $currentOrganization,
        TaskService $tasks,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureTaskAccessible($task, $organization);
        $this->authorize('complete', $task);

        $tasks->complete($task);

        return redirect()->route('tasks.show', $task);
    }

    public function cancel(
        Request $request,
        Task $task,
        CurrentOrganization $currentOrganization,
        TaskService $tasks,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureTaskAccessible($task, $organization);
        $this->authorize('cancel', $task);

        $tasks->cancel($task);

        return redirect()->route('tasks.show', $task);
    }

    private function currentOrganization(Request $request, CurrentOrganization $currentOrganization): Organization
    {
        $organization = $currentOrganization->get($request->user());

        abort_unless($organization !== null, 403);

        return $organization;
    }

    private function ensureTaskAccessible(Task $task, Organization $organization): void
    {
        abort_unless($task->organization_id === $organization->id, 404);
        abort_unless($organization->hasActiveStandard($task->standard), 403);
    }

    /**
     * @return array{id: int, name: string}
     */
    private function organizationPayload(Organization $organization): array
    {
        return [
            'id' => $organization->id,
            'name' => $organization->name,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function filterOptions(Organization $organization): array
    {
        return [
            'statuses' => collect(TaskStatus::cases())->map(fn (TaskStatus $status) => [
                'value' => $status->value,
                'label' => str_replace('_', ' ', $status->value),
            ]),
            'members' => $this->members($organization),
            'standards' => $organization->activeStandards()
                ->orderBy('name')
                ->get(['standards.id', 'standards.code', 'standards.name']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(Organization $organization, User $user): array
    {
        return [
            'priorities' => collect(TaskPriority::cases())->map(fn (TaskPriority $priority) => [
                'value' => $priority->value,
                'label' => $priority->value,
            ]),
            'statuses' => [
                ['value' => TaskStatus::Pending->value, 'label' => 'pending'],
                ['value' => TaskStatus::InProgress->value, 'label' => 'in progress'],
            ],
            'frequencies' => collect(TaskRecurrenceFrequency::cases())->map(fn (TaskRecurrenceFrequency $frequency) => [
                'value' => $frequency->value,
                'label' => $frequency->value,
            ]),
            'members' => $this->members($organization),
            'standards' => $organization->activeStandards()
                ->orderBy('name')
                ->get(['standards.id', 'standards.code', 'standards.name']),
            'documents' => $organization->documents()
                ->orderBy('code')
                ->get(['id', 'code', 'title'])
                ->map(fn (Document $document) => [
                    'id' => $document->id,
                    'label' => $document->code.' · '.$document->title,
                ]),
            'register_records' => $this->registerRecordOptions($organization),
            'current_user_id' => $user->id,
        ];
    }

    /**
     * @return list<array{id: int, standard_id: int, label: string}>
     */
    private function registerRecordOptions(Organization $organization): array
    {
        $standards = $organization->activeStandards()->get(['standards.id', 'standards.code']);
        $options = [];

        foreach ($standards as $standard) {
            if ($standard->code === 'ISO_22000') {
                foreach ($organization->iso22000RegisterRecords()->with('template:id,code,name')->latest('record_date')->get() as $record) {
                    $options[] = [
                        'id' => $record->id,
                        'standard_id' => $standard->id,
                        'label' => ($record->template?->code ?? 'Record').' · '.$record->record_date?->toDateString(),
                    ];
                }
            }

            if ($standard->code === 'ISO_IEC_27001') {
                foreach ($organization->iso27001RegisterRecords()->with('template:id,code,name')->latest('record_date')->get() as $record) {
                    $options[] = [
                        'id' => $record->id,
                        'standard_id' => $standard->id,
                        'label' => ($record->template?->code ?? 'Record').' · '.$record->record_date?->toDateString(),
                    ];
                }
            }
        }

        return $options;
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function members(Organization $organization): array
    {
        return $organization->users()
            ->wherePivot('status', 'active')
            ->orderBy('name')
            ->get(['users.id', 'users.name'])
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function listItem(Task $task): array
    {
        return [
            'id' => $task->id,
            'title' => $task->title,
            'priority' => $task->priority->value,
            'status' => $task->effectiveStatus()->value,
            'due_date' => $task->due_date?->toDateString(),
            'responsible_user' => $task->responsibleUser?->name,
            'standard' => $task->standard?->name,
            'is_recurring' => $task->is_recurring,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detailPayload(Task $task): array
    {
        return [
            'id' => $task->id,
            'title' => $task->title,
            'description' => $task->description,
            'priority' => $task->priority->value,
            'status' => $task->effectiveStatus()->value,
            'stored_status' => $task->status->value,
            'start_date' => $task->start_date?->toDateString(),
            'due_date' => $task->due_date?->toDateString(),
            'completed_at' => $task->completed_at?->toDayDateTimeString(),
            'responsible_user' => $task->responsibleUser?->name,
            'created_by' => $task->creator?->name,
            'standard' => $task->standard ? [
                'id' => $task->standard->id,
                'code' => $task->standard->code,
                'name' => $task->standard->name,
            ] : null,
            'is_recurring' => $task->is_recurring,
            'recurrence_frequency' => $task->recurrence_frequency?->value,
            'recurrence_interval' => $task->recurrence_interval,
            'recurrence_ends_on' => $task->recurrence_ends_on?->toDateString(),
            'parent' => $task->parent ? [
                'id' => $task->parent->id,
                'title' => $task->parent->title,
            ] : null,
            'document' => $task->document ? [
                'id' => $task->document->id,
                'code' => $task->document->code,
                'title' => $task->document->title,
            ] : null,
            'register_record' => $task->linkedRegisterRecord(),
        ];
    }
}
