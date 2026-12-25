<?php

namespace App\Http\Controllers;

use App\Enums\Iso27001\RegisterRecordStatus;
use App\Http\Requests\StoreIso27001RegisterRecordRequest;
use App\Http\Requests\UpdateIso27001RegisterRecordRequest;
use App\Http\Requests\UpdateIso27001RegisterTemplateConfigRequest;
use App\Models\Iso27001RegisterRecord;
use App\Models\Iso27001RegisterRecordAttachment;
use App\Models\Iso27001RegisterTemplate;
use App\Models\Organization;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use App\Support\Iso27001RegisterExporter;
use App\Support\Iso27001RegisterRecordService;
use App\Support\Iso27001RegisterLocalizer;
use App\Support\Iso27001RegisterSchema;
use App\Support\Iso27001RegisterStorage;
use App\Support\RegisterTemplateLocalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Iso27001RegisterController extends Controller
{
    public function index(Request $request, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('viewAny', [Iso27001RegisterRecord::class, $organization]);

        $records = $organization->iso27001RegisterRecords()
            ->with(['template:id,code,name,name_hy', 'responsibleUser:id,name'])
            ->when($request->date('date_from'), fn ($query, $date) => $query->whereDate('record_date', '>=', $date))
            ->when($request->date('date_to'), fn ($query, $date) => $query->whereDate('record_date', '<=', $date))
            ->when($request->integer('template_id'), fn ($query, int $templateId) => $query->where('iso27001_register_template_id', $templateId))
            ->when($request->string('status')->toString(), fn ($query, string $status) => $query->where('status', $status))
            ->when($request->integer('responsible_user_id'), fn ($query, int $userId) => $query->where('responsible_user_id', $userId))
            ->latest('record_date')
            ->latest('id')
            ->get()
            ->map(fn (Iso27001RegisterRecord $record) => $this->listItem($record));

        return Inertia::render('Iso27001/Registers/Index', [
            'organization' => $this->organizationPayload($organization),
            'records' => $records,
            'filters' => [
                'date_from' => $request->string('date_from')->toString(),
                'date_to' => $request->string('date_to')->toString(),
                'template_id' => $request->integer('template_id') ?: '',
                'status' => $request->string('status')->toString(),
                'responsible_user_id' => $request->integer('responsible_user_id') ?: '',
            ],
            'options' => $this->filterOptions($organization),
            'can' => [
                'create' => $request->user()->can('create', [Iso27001RegisterRecord::class, $organization]),
                'configure' => $request->user()->can('configure', [Iso27001RegisterRecord::class, $organization]),
                'export' => true,
            ],
        ]);
    }

    public function templates(Request $request, CurrentOrganization $currentOrganization, Iso27001RegisterSchema $schema): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('viewAny', [Iso27001RegisterRecord::class, $organization]);

        $templates = Iso27001RegisterTemplate::query()
            ->orderBy('code')
            ->get()
            ->map(function (Iso27001RegisterTemplate $template) use ($organization, $schema) {
                $config = $schema->configFor($organization, $template);

                return [
                    'id' => $template->id,
                    'code' => $template->code,
                    'name' => $template->name,
                    'name_hy' => RegisterTemplateLocalizer::armenianName('iso27001', $template->code, $template->name, $template->name_hy),
                    'description' => $template->description,
                    'description_hy' => RegisterTemplateLocalizer::armenianDescription('iso27001', $template->code, $template->description, $template->description_hy),
                    'status' => $template->status->value,
                    'is_mandatory' => false,
                    'current_version' => $template->current_version,
                    'enabled' => $config->enabled,
                    'retention_days' => $config->retention_days,
                ];
            });

        return Inertia::render('Iso27001/Registers/Templates', [
            'organization' => $this->organizationPayload($organization),
            'templates' => $templates,
            'can' => [
                'create' => $request->user()->can('create', [Iso27001RegisterRecord::class, $organization]),
                'configure' => $request->user()->can('configure', [Iso27001RegisterRecord::class, $organization]),
            ],
        ]);
    }

    public function showTemplate(
        Request $request,
        Iso27001RegisterTemplate $template,
        CurrentOrganization $currentOrganization,
        Iso27001RegisterSchema $schema,
    ): Response {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('viewAny', [Iso27001RegisterRecord::class, $organization]);

        $config = $schema->configFor($organization, $template);

        return Inertia::render('Iso27001/Registers/TemplateShow', [
            'organization' => $this->organizationPayload($organization),
            'template' => [
                'id' => $template->id,
                'code' => $template->code,
                'name' => $template->name,
                'name_hy' => RegisterTemplateLocalizer::armenianName('iso27001', $template->code, $template->name, $template->name_hy),
                'description' => $template->description,
                'description_hy' => RegisterTemplateLocalizer::armenianDescription('iso27001', $template->code, $template->description, $template->description_hy),
                'status' => $template->status->value,
                'is_mandatory' => false,
                'current_version' => $template->current_version,
                'schema' => app(Iso27001RegisterLocalizer::class)->localize($schema->effectiveSchema($template, $organization)),
            ],
            'config' => [
                'enabled' => $config->enabled,
                'retention_days' => $config->retention_days,
                'field_overrides' => $config->field_overrides ?? [],
            ],
            'can' => [
                'create' => $request->user()->can('create', [Iso27001RegisterRecord::class, $organization]) && $config->enabled,
                'configure' => $request->user()->can('configure', [Iso27001RegisterRecord::class, $organization]),
            ],
        ]);
    }

    public function updateTemplate(
        UpdateIso27001RegisterTemplateConfigRequest $request,
        Iso27001RegisterTemplate $template,
        CurrentOrganization $currentOrganization,
        Iso27001RegisterSchema $schema,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);

        $config = $schema->configFor($organization, $template);
        $config->update([
            'enabled' => $request->boolean('enabled'),
            'retention_days' => $request->input('retention_days'),
            'field_overrides' => $request->input('field_overrides', []),
        ]);

        return redirect()->route('iso27001.registers.templates.show', $template);
    }

    public function create(Request $request, CurrentOrganization $currentOrganization, Iso27001RegisterSchema $schema): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('create', [Iso27001RegisterRecord::class, $organization]);

        $template = Iso27001RegisterTemplate::query()->findOrFail($request->integer('template_id'));
        $config = $schema->configFor($organization, $template);
        abort_unless($config->enabled, 403);

        return Inertia::render('Iso27001/Registers/Create', [
            'organization' => $this->organizationPayload($organization),
            'template' => [
                'id' => $template->id,
                'code' => $template->code,
                'name' => $template->name,
                'name_hy' => RegisterTemplateLocalizer::armenianName('iso27001', $template->code, $template->name, $template->name_hy),
                'schema' => app(Iso27001RegisterLocalizer::class)->localize($schema->effectiveSchema($template, $organization)),
            ],
            'options' => $this->formOptions($organization),
        ]);
    }

    public function store(
        StoreIso27001RegisterRecordRequest $request,
        CurrentOrganization $currentOrganization,
        Iso27001RegisterRecordService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $template = Iso27001RegisterTemplate::query()->findOrFail($request->integer('iso27001_register_template_id'));

        $record = $service->create(
            $organization,
            $template,
            $request->user(),
            $request->validated(),
            $request->file('files', []) ?? [],
        );

        return redirect()->route('iso27001.registers.show', $record);
    }

    public function show(Request $request, Iso27001RegisterRecord $record, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureRecordAccess($record, $organization);
        $this->authorize('view', $record);

        $record->load([
            'template:id,code,name,name_hy',
            'templateVersion:id,version_number',
            'responsibleUser:id,name',
            'creator:id,name',
            'confirmer:id,name',
            'revisions.changer:id,name',
            'attachments',
        ]);

        return Inertia::render('Iso27001/Registers/Show', [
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

    public function edit(Request $request, Iso27001RegisterRecord $record, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureRecordAccess($record, $organization);
        $this->authorize('update', $record);

        $record->load('template:id,code,name,name_hy');

        return Inertia::render('Iso27001/Registers/Edit', [
            'organization' => $this->organizationPayload($organization),
            'record' => [
                'id' => $record->id,
                'record_date' => $record->record_date?->toDateString(),
                'responsible_user_id' => $record->responsible_user_id,
                'status' => $record->status->value,
                'data' => $record->data,
                'schema' => app(Iso27001RegisterLocalizer::class)->localize($record->schema_snapshot ?? ['fields' => []]),
                'template' => [
                    'id' => $record->template?->id,
                    'code' => $record->template?->code,
                    'name' => $record->template?->name,
                    'name_hy' => RegisterTemplateLocalizer::armenianName('iso27001', $record->template?->code, $record->template?->name, $record->template?->name_hy),
                ],
            ],
            'options' => $this->formOptions($organization),
        ]);
    }

    public function update(
        UpdateIso27001RegisterRecordRequest $request,
        Iso27001RegisterRecord $record,
        CurrentOrganization $currentOrganization,
        Iso27001RegisterRecordService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureRecordAccess($record, $organization);

        $service->update($record, $request->user(), $request->validated(), $request->file('files', []) ?? []);

        return redirect()->route('iso27001.registers.show', $record);
    }

    public function submit(
        Request $request,
        Iso27001RegisterRecord $record,
        CurrentOrganization $currentOrganization,
        Iso27001RegisterRecordService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureRecordAccess($record, $organization);
        $this->authorize('submit', $record);

        $service->transition($record, $request->user(), RegisterRecordStatus::Submitted, 'Record submitted');

        return redirect()->route('iso27001.registers.show', $record);
    }

    public function review(
        Request $request,
        Iso27001RegisterRecord $record,
        CurrentOrganization $currentOrganization,
        Iso27001RegisterRecordService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureRecordAccess($record, $organization);
        $this->authorize('review', $record);

        $service->transition($record, $request->user(), RegisterRecordStatus::Reviewed, 'Record reviewed');

        return redirect()->route('iso27001.registers.show', $record);
    }

    public function archive(
        Request $request,
        Iso27001RegisterRecord $record,
        CurrentOrganization $currentOrganization,
        Iso27001RegisterRecordService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureRecordAccess($record, $organization);
        $this->authorize('archive', $record);

        $service->transition($record, $request->user(), RegisterRecordStatus::Archived, 'Record archived');

        return redirect()->route('iso27001.registers.show', $record);
    }

    public function exportRecord(
        Request $request,
        Iso27001RegisterRecord $record,
        string $format,
        CurrentOrganization $currentOrganization,
        Iso27001RegisterExporter $exporter,
    ): StreamedResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureRecordAccess($record, $organization);
        $this->authorize('export', $record);

        $record->load(['template', 'templateVersion', 'responsibleUser']);
        abort_unless(in_array($format, ['pdf', 'xlsx'], true), 404);

        return $format === 'pdf'
            ? $exporter->pdf($record, 'iso27001-register-record-'.$record->id.'.pdf')
            : $exporter->excel(collect([$record]), 'iso27001-register-record-'.$record->id.'.xlsx');
    }

    public function exportIndex(
        Request $request,
        CurrentOrganization $currentOrganization,
        Iso27001RegisterExporter $exporter,
    ): StreamedResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('viewAny', [Iso27001RegisterRecord::class, $organization]);

        $records = $organization->iso27001RegisterRecords()
            ->with(['template', 'responsibleUser'])
            ->latest('record_date')
            ->get();

        return $exporter->excel($records, 'iso27001-register-records.xlsx');
    }

    public function download(
        Request $request,
        Iso27001RegisterRecord $record,
        Iso27001RegisterRecordAttachment $attachment,
        CurrentOrganization $currentOrganization,
        Iso27001RegisterStorage $storage,
    ): StreamedResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureRecordAccess($record, $organization);
        $this->authorize('download', $record);
        abort_unless($attachment->iso27001_register_record_id === $record->id, 404);

        return $storage->download($attachment);
    }

    private function currentOrganization(Request $request, CurrentOrganization $currentOrganization): Organization
    {
        $organization = $currentOrganization->get($request->user());
        abort_unless($organization !== null, 403);

        return $organization;
    }

    private function ensureModuleActive(Organization $organization): void
    {
        $standard = Standard::query()->where('code', 'ISO_IEC_27001')->first();
        abort_unless($standard && $organization->hasActiveStandard($standard), 403);
    }

    private function ensureRecordAccess(Iso27001RegisterRecord $record, Organization $organization): void
    {
        abort_unless($record->organization_id === $organization->id, 404);
        $this->ensureModuleActive($organization);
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
            'templates' => Iso27001RegisterTemplate::query()->orderBy('code')->get(['id', 'code', 'name', 'name_hy'])->map(fn (Iso27001RegisterTemplate $template) => [
                'id' => $template->id,
                'code' => $template->code,
                'name' => $template->name,
                'name_hy' => RegisterTemplateLocalizer::armenianName('iso27001', $template->code, $template->name, $template->name_hy),
            ]),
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
            'max_file_kb' => Iso27001RegisterStorage::MAX_KILOBYTES,
            'allowed_extensions' => Iso27001RegisterStorage::allowedExtensions(),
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
    private function listItem(Iso27001RegisterRecord $record): array
    {
        return [
            'id' => $record->id,
            'record_date' => $record->record_date?->toDateString(),
            'status' => $record->status->value,
            'template' => RegisterTemplateLocalizer::name('iso27001', $record->template?->code, $record->template?->name, $record->template?->name_hy),
            'template_name' => $record->template?->name,
            'template_name_hy' => RegisterTemplateLocalizer::armenianName('iso27001', $record->template?->code, $record->template?->name, $record->template?->name_hy),
            'template_code' => $record->template?->code,
            'responsible_user' => $record->responsibleUser?->name,
            'revision' => $record->current_revision,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detailPayload(Iso27001RegisterRecord $record): array
    {
        return [
            'id' => $record->id,
            'record_date' => $record->record_date?->toDateString(),
            'status' => $record->status->value,
            'revision' => $record->current_revision,
            'retain_until' => $record->retain_until?->toDateString(),
            'schema' => app(Iso27001RegisterLocalizer::class)->localize($record->schema_snapshot ?? ['fields' => []]),
            'data' => $record->data,
            'template' => [
                'code' => $record->template?->code,
                'name' => $record->template?->name,
                'name_hy' => RegisterTemplateLocalizer::armenianName('iso27001', $record->template?->code, $record->template?->name, $record->template?->name_hy),
                'version' => $record->templateVersion?->version_number,
            ],
            'responsible_user' => $record->responsibleUser?->name,
            'creator' => $record->creator?->name,
            'confirmation' => $record->confirmed_at ? [
                'by' => $record->confirmer?->name,
                'at' => $record->confirmed_at?->toDayDateTimeString(),
                'notice' => __('ui.common.not_signature'),
            ] : null,
            'attachments' => $record->attachments->map(fn (Iso27001RegisterRecordAttachment $attachment) => [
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
