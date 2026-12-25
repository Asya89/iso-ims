<?php

namespace App\Http\Controllers;

use App\Enums\RegisterRecordStatus;
use App\Http\Requests\StoreRegisterRecordRequest;
use App\Http\Requests\UpdateRegisterRecordRequest;
use App\Http\Requests\UpdateRegisterTemplateConfigRequest;
use App\Models\Organization;
use App\Models\RegisterRecord;
use App\Models\RegisterRecordAttachment;
use App\Models\RegisterTemplate;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use App\Support\RegisterExporter;
use App\Support\RegisterRecordService;
use App\Support\RegisterSchema;
use App\Support\RegisterStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RegisterController extends Controller
{
    public function index(Request $request, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->authorize('viewAny', [RegisterRecord::class, $organization]);

        $activeStandardIds = $organization->activeStandards()->pluck('standards.id');

        $records = $organization->registerRecords()
            ->with(['template:id,code,name,name_hy', 'standard:id,code,name', 'responsibleUser:id,name'])
            ->whereIn('standard_id', $activeStandardIds)
            ->when($request->date('date_from'), fn ($query, $date) => $query->whereDate('record_date', '>=', $date))
            ->when($request->date('date_to'), fn ($query, $date) => $query->whereDate('record_date', '<=', $date))
            ->when($request->integer('template_id'), fn ($query, int $templateId) => $query->where('register_template_id', $templateId))
            ->when($request->integer('standard_id'), fn ($query, int $standardId) => $query->where('standard_id', $standardId))
            ->when($request->string('status')->toString(), fn ($query, string $status) => $query->where('status', $status))
            ->when($request->integer('responsible_user_id'), fn ($query, int $userId) => $query->where('responsible_user_id', $userId))
            ->latest('record_date')
            ->latest('id')
            ->get()
            ->map(fn (RegisterRecord $record) => $this->listItem($record));

        return Inertia::render('Registers/Index', [
            'organization' => $this->organizationPayload($organization),
            'records' => $records,
            'filters' => [
                'date_from' => $request->string('date_from')->toString(),
                'date_to' => $request->string('date_to')->toString(),
                'template_id' => $request->integer('template_id') ?: '',
                'standard_id' => $request->integer('standard_id') ?: '',
                'status' => $request->string('status')->toString(),
                'responsible_user_id' => $request->integer('responsible_user_id') ?: '',
            ],
            'options' => $this->filterOptions($organization),
            'can' => [
                'create' => $request->user()->can('create', [RegisterRecord::class, $organization]),
                'configure' => $request->user()->can('configure', [RegisterRecord::class, $organization]),
                'export' => true,
            ],
        ]);
    }

    public function templates(Request $request, CurrentOrganization $currentOrganization, RegisterSchema $schema): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->authorize('viewAny', [RegisterRecord::class, $organization]);

        $templates = RegisterTemplate::query()
            ->with('standard:id,code,name')
            ->whereIn('standard_id', $organization->activeStandards()->pluck('standards.id'))
            ->orderBy('code')
            ->get()
            ->map(function (RegisterTemplate $template) use ($organization, $schema) {
                $config = $schema->configFor($organization, $template);

                return [
                    'id' => $template->id,
                    'code' => $template->code,
                    'name' => $template->name,
                    'name_hy' => $template->name_hy,
                    'description' => $template->description,
                    'standard' => $template->standard?->name,
                    'standard_code' => $template->standard?->code,
                    'status' => $template->status->value,
                    'is_mandatory' => false,
                    'current_version' => $template->current_version,
                    'enabled' => $config->enabled,
                    'retention_days' => $config->retention_days,
                ];
            });

        return Inertia::render('Registers/Templates', [
            'organization' => $this->organizationPayload($organization),
            'templates' => $templates,
            'can' => [
                'create' => $request->user()->can('create', [RegisterRecord::class, $organization]),
                'configure' => $request->user()->can('configure', [RegisterRecord::class, $organization]),
            ],
        ]);
    }

    public function showTemplate(
        Request $request,
        RegisterTemplate $template,
        CurrentOrganization $currentOrganization,
        RegisterSchema $schema,
    ): Response {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->authorize('viewAny', [RegisterRecord::class, $organization]);
        $this->ensureTemplateAvailable($organization, $template);

        $config = $schema->configFor($organization, $template);

        return Inertia::render('Registers/TemplateShow', [
            'organization' => $this->organizationPayload($organization),
            'template' => [
                'id' => $template->id,
                'code' => $template->code,
                'name' => $template->name,
                'name_hy' => $template->name_hy,
                'description' => $template->description,
                'description_hy' => $template->description_hy,
                'standard' => $template->standard()->first(['id', 'code', 'name']),
                'status' => $template->status->value,
                'is_mandatory' => false,
                'current_version' => $template->current_version,
                'schema' => $schema->effectiveSchema($template, $organization),
            ],
            'config' => [
                'enabled' => $config->enabled,
                'retention_days' => $config->retention_days,
                'field_overrides' => $config->field_overrides ?? [],
            ],
            'can' => [
                'create' => $request->user()->can('create', [RegisterRecord::class, $organization]) && $config->enabled,
                'configure' => $request->user()->can('configure', [RegisterRecord::class, $organization]),
            ],
        ]);
    }

    public function updateTemplate(
        UpdateRegisterTemplateConfigRequest $request,
        RegisterTemplate $template,
        CurrentOrganization $currentOrganization,
        RegisterSchema $schema,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureTemplateAvailable($organization, $template);

        $config = $schema->configFor($organization, $template);
        $config->update([
            'enabled' => $request->boolean('enabled'),
            'retention_days' => $request->input('retention_days'),
            'field_overrides' => $request->input('field_overrides', []),
        ]);

        return redirect()->route('registers.templates.show', $template);
    }

    public function create(Request $request, CurrentOrganization $currentOrganization, RegisterSchema $schema): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->authorize('create', [RegisterRecord::class, $organization]);

        $template = RegisterTemplate::query()->findOrFail($request->integer('template_id'));
        $this->ensureTemplateAvailable($organization, $template);
        $config = $schema->configFor($organization, $template);
        abort_unless($config->enabled, 403);

        return Inertia::render('Registers/Create', [
            'organization' => $this->organizationPayload($organization),
            'template' => [
                'id' => $template->id,
                'code' => $template->code,
                'name' => $template->name,
                'name_hy' => $template->name_hy,
                'schema' => $schema->effectiveSchema($template, $organization),
            ],
            'options' => $this->formOptions($organization),
        ]);
    }

    public function store(
        StoreRegisterRecordRequest $request,
        CurrentOrganization $currentOrganization,
        RegisterRecordService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $template = RegisterTemplate::query()->findOrFail($request->integer('register_template_id'));
        $this->ensureTemplateAvailable($organization, $template);

        $record = $service->create(
            $organization,
            $template,
            $request->user(),
            $request->validated(),
            $request->file('files', []) ?? [],
        );

        return redirect()->route('registers.show', $record);
    }

    public function show(Request $request, RegisterRecord $record, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureRecordAccess($record, $organization);
        $this->authorize('view', $record);

        $record->load([
            'template:id,code,name,name_hy',
            'templateVersion:id,version_number',
            'standard:id,code,name',
            'responsibleUser:id,name',
            'creator:id,name',
            'confirmer:id,name',
            'revisions.changer:id,name',
            'attachments',
        ]);

        return Inertia::render('Registers/Show', [
            'organization' => $this->organizationPayload($organization),
            'record' => $this->detailPayload($record),
            'can' => [
                'update' => $request->user()->can('update', $record),
                'submit' => $request->user()->can('submit', $record),
                'review' => $request->user()->can('review', $record),
                'archive' => $request->user()->can('archive', $record),
                'export' => $request->user()->can('export', $record),
                'download' => $request->user()->can('download', $record),
            ],
        ]);
    }

    public function edit(
        Request $request,
        RegisterRecord $record,
        CurrentOrganization $currentOrganization,
    ): Response {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureRecordAccess($record, $organization);
        $this->authorize('update', $record);

        $record->load('template:id,code,name,name_hy');

        return Inertia::render('Registers/Edit', [
            'organization' => $this->organizationPayload($organization),
            'record' => [
                'id' => $record->id,
                'record_date' => $record->record_date?->toDateString(),
                'responsible_user_id' => $record->responsible_user_id,
                'status' => $record->status->value,
                'data' => $record->data,
                'schema' => $record->schema_snapshot,
                'template' => [
                    'id' => $record->template?->id,
                    'code' => $record->template?->code,
                    'name_hy' => $record->template?->name_hy,
                ],
            ],
            'options' => $this->formOptions($organization),
        ]);
    }

    public function update(
        UpdateRegisterRecordRequest $request,
        RegisterRecord $record,
        CurrentOrganization $currentOrganization,
        RegisterRecordService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureRecordAccess($record, $organization);

        $service->update($record, $request->user(), $request->validated(), $request->file('files', []) ?? []);

        return redirect()->route('registers.show', $record);
    }

    public function submit(
        Request $request,
        RegisterRecord $record,
        CurrentOrganization $currentOrganization,
        RegisterRecordService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureRecordAccess($record, $organization);
        $this->authorize('submit', $record);

        $service->transition($record, $request->user(), RegisterRecordStatus::Submitted, 'Record submitted');

        return redirect()->route('registers.show', $record);
    }

    public function review(
        Request $request,
        RegisterRecord $record,
        CurrentOrganization $currentOrganization,
        RegisterRecordService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureRecordAccess($record, $organization);
        $this->authorize('review', $record);

        $service->transition($record, $request->user(), RegisterRecordStatus::Reviewed, 'Record reviewed');

        return redirect()->route('registers.show', $record);
    }

    public function archive(
        Request $request,
        RegisterRecord $record,
        CurrentOrganization $currentOrganization,
        RegisterRecordService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureRecordAccess($record, $organization);
        $this->authorize('archive', $record);

        $service->transition($record, $request->user(), RegisterRecordStatus::Archived, 'Record archived');

        return redirect()->route('registers.show', $record);
    }

    public function exportRecord(
        Request $request,
        RegisterRecord $record,
        string $format,
        CurrentOrganization $currentOrganization,
        RegisterExporter $exporter,
    ): StreamedResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureRecordAccess($record, $organization);
        $this->authorize('export', $record);

        $record->load(['template', 'templateVersion', 'standard', 'responsibleUser']);
        abort_unless(in_array($format, ['pdf', 'xlsx'], true), 404);

        return $format === 'pdf'
            ? $exporter->pdf($record, 'register-record-'.$record->id.'.pdf')
            : $exporter->excel(collect([$record]), 'register-record-'.$record->id.'.xlsx');
    }

    public function exportIndex(
        Request $request,
        CurrentOrganization $currentOrganization,
        RegisterExporter $exporter,
    ): StreamedResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->authorize('viewAny', [RegisterRecord::class, $organization]);

        $records = $organization->registerRecords()
            ->with(['template', 'standard', 'responsibleUser'])
            ->whereIn('standard_id', $organization->activeStandards()->pluck('standards.id'))
            ->latest('record_date')
            ->get();

        return $exporter->excel($records, 'register-records.xlsx');
    }

    public function download(
        Request $request,
        RegisterRecord $record,
        RegisterRecordAttachment $attachment,
        CurrentOrganization $currentOrganization,
        RegisterStorage $storage,
    ): StreamedResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureRecordAccess($record, $organization);
        $this->authorize('download', $record);
        abort_unless($attachment->register_record_id === $record->id, 404);

        return $storage->download($attachment);
    }

    private function currentOrganization(Request $request, CurrentOrganization $currentOrganization): Organization
    {
        $organization = $currentOrganization->get($request->user());
        abort_unless($organization !== null, 403);

        return $organization;
    }

    private function ensureTemplateAvailable(Organization $organization, RegisterTemplate $template): void
    {
        $template->loadMissing('standard');
        abort_unless($template->standard && $organization->hasActiveStandard($template->standard), 403);
    }

    private function ensureRecordAccess(RegisterRecord $record, Organization $organization): void
    {
        abort_unless($record->organization_id === $organization->id, 404);
        $record->loadMissing('standard');
        abort_unless($record->standard && $organization->hasActiveStandard($record->standard), 403);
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
            'templates' => RegisterTemplate::query()
                ->whereIn('standard_id', $organization->activeStandards()->pluck('standards.id'))
                ->orderBy('code')
                ->get(['id', 'code', 'name_hy', 'standard_id']),
            'standards' => $organization->activeStandards()->orderBy('name')->get(['standards.id', 'standards.code', 'standards.name']),
            'statuses' => collect(RegisterRecordStatus::cases())->map(fn (RegisterRecordStatus $status) => $status->value),
            'members' => $this->members($organization),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(Organization $organization): array
    {
        return [
            'members' => $this->members($organization),
            'max_file_kb' => RegisterStorage::MAX_KILOBYTES,
            'allowed_extensions' => RegisterStorage::allowedExtensions(),
        ];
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
    private function listItem(RegisterRecord $record): array
    {
        return [
            'id' => $record->id,
            'record_date' => $record->record_date?->toDateString(),
            'status' => $record->status->value,
            'template' => $record->template?->name_hy,
            'template_code' => $record->template?->code,
            'standard' => $record->standard?->name,
            'responsible_user' => $record->responsibleUser?->name,
            'revision' => $record->current_revision,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detailPayload(RegisterRecord $record): array
    {
        return [
            'id' => $record->id,
            'record_date' => $record->record_date?->toDateString(),
            'status' => $record->status->value,
            'revision' => $record->current_revision,
            'retain_until' => $record->retain_until?->toDateString(),
            'schema' => $record->schema_snapshot,
            'data' => $record->data,
            'template' => [
                'code' => $record->template?->code,
                'name' => $record->template?->name,
                'name_hy' => $record->template?->name_hy,
                'version' => $record->templateVersion?->version_number,
            ],
            'standard' => $record->standard?->name,
            'responsible_user' => $record->responsibleUser?->name,
            'creator' => $record->creator?->name,
            'confirmation' => $record->confirmed_at ? [
                'by' => $record->confirmer?->name,
                'at' => $record->confirmed_at?->toDayDateTimeString(),
                'notice' => 'Authenticated confirmation is not a legally valid electronic signature.',
            ] : null,
            'attachments' => $record->attachments->map(fn (RegisterRecordAttachment $attachment) => [
                'id' => $attachment->id,
                'field_key' => $attachment->field_key,
                'original_filename' => $attachment->original_filename,
                'revision_number' => $attachment->revision_number,
            ]),
            'revisions' => $record->revisions->map(fn ($revision) => [
                'revision_number' => $revision->revision_number,
                'status' => $revision->status->value,
                'change_summary' => $revision->change_summary,
                'changed_by' => $revision->changer?->name,
                'created_at' => $revision->created_at?->toDayDateTimeString(),
            ]),
        ];
    }
}
