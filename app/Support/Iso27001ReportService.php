<?php

namespace App\Support;

use App\Enums\Iso27001\ReportType;
use App\Models\Iso27001Audit;
use App\Models\Iso27001Capa;
use App\Models\Iso27001RegisterRecord;
use App\Models\Iso27001Risk;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Collection;

class Iso27001ReportService
{
    /**
     * @param  array{date_from?: string, date_to?: string, status?: string, responsible_user_id?: string, category?: string}  $filters
     * @return array<string, mixed>
     */
    public function build(Organization $organization, ReportType $type, array $filters): array
    {
        $rows = match ($type) {
            ReportType::RiskAssessment => $this->riskRows($organization, $filters),
            ReportType::StatementOfApplicability => $this->soaRows($organization, $filters),
            ReportType::AuditsCapa => $this->auditCapaRows($organization, $filters),
            default => $this->registerRows($organization, $type, $filters),
        };

        return [
            'type' => $type->value,
            'title' => $type->title(),
            'title_hy' => $type->titleHy(),
            'organization' => $organization->name,
            'period' => $this->periodLabel($filters),
            'generated_at' => now()->toDayDateTimeString(),
            'filters' => $filters,
            'statistics' => $this->statistics($rows),
            'columns' => $this->columns(),
            'rows' => $rows->values()->all(),
        ];
    }

    /**
     * @return list<array{type: string, title: string, title_hy: string, total: int}>
     */
    public function catalog(Organization $organization): array
    {
        return collect(ReportType::cases())->map(function (ReportType $type) use ($organization) {
            $report = $this->build($organization, $type, []);

            return [
                'type' => $type->value,
                'title' => $type->title(),
                'title_hy' => $type->titleHy(),
                'total' => $report['statistics']['total'],
            ];
        })->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function options(Organization $organization, ReportType $type): array
    {
        return [
            'members' => $organization->users()
                ->wherePivot('status', 'active')
                ->orderBy('name')
                ->get(['users.id', 'users.name'])
                ->map(fn (User $user) => ['id' => $user->id, 'name' => $user->name]),
            'statuses' => $this->statuses($type),
            'categories' => $this->categories($type),
        ];
    }

    /**
     * @param  array<string, string>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function registerRows(Organization $organization, ReportType $type, array $filters): Collection
    {
        $codes = $type->templateCodes();

        return $organization->iso27001RegisterRecords()
            ->with(['template', 'responsibleUser:id,name'])
            ->whereHas('template', fn ($query) => $query->whereIn('code', $codes))
            ->when($filters['date_from'] ?? '', fn ($query, string $date) => $query->whereDate('record_date', '>=', $date))
            ->when($filters['date_to'] ?? '', fn ($query, string $date) => $query->whereDate('record_date', '<=', $date))
            ->when($filters['status'] ?? '', fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['responsible_user_id'] ?? '', fn ($query, string $userId) => $query->where('responsible_user_id', $userId))
            ->when($filters['category'] ?? '', function ($query, string $category) {
                $query->where(function ($inner) use ($category) {
                    $inner->whereHas('template', fn ($template) => $template->where('code', $category))
                        ->orWhere('data->asset_type', $category)
                        ->orWhere('data->classification', $category)
                        ->orWhere('data->severity', $category)
                        ->orWhere('data->backup_type', $category);
                });
            })
            ->orderBy('record_date')
            ->orderBy('id')
            ->get()
            ->map(fn (Iso27001RegisterRecord $record) => [
                'id' => $record->id,
                'date' => $record->record_date?->toDateString(),
                'reference' => $record->template?->code,
                'category' => $record->data['asset_type'] ?? $record->data['backup_type'] ?? $record->template?->code,
                'category_hy' => RegisterTemplateLocalizer::armenianName('iso27001', $record->template?->code, $record->template?->name, $record->template?->name_hy),
                'detail' => $this->registerDetail($record),
                'status' => $record->status->value,
                'responsible' => $record->responsibleUser?->name,
            ]);
    }

    /**
     * @param  array<string, string>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function riskRows(Organization $organization, array $filters): Collection
    {
        $risks = $organization->iso27001Risks()
            ->with('riskOwner:id,name')
            ->when($filters['date_from'] ?? '', fn ($query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? '', fn ($query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->when($filters['status'] ?? '', fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['responsible_user_id'] ?? '', fn ($query, string $userId) => $query->where('risk_owner_id', $userId))
            ->when($filters['category'] ?? '', fn ($query, string $category) => $query->where('likelihood', $category))
            ->orderBy('id')
            ->get()
            ->map(fn (Iso27001Risk $risk) => [
                'id' => $risk->id,
                'date' => $risk->created_at?->toDateString(),
                'reference' => 'RISK-'.$risk->id,
                'category' => $risk->likelihood?->value,
                'category_hy' => $risk->asset_name,
                'detail' => trim(($risk->threat ?? '').' / '.($risk->treatment_plan ?? '')),
                'status' => $risk->status->value,
                'responsible' => $risk->riskOwner?->name,
            ]);

        return $risks->concat($this->registerRows($organization, ReportType::RiskAssessment, $filters))->values();
    }

    /**
     * @param  array<string, string>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function soaRows(Organization $organization, array $filters): Collection
    {
        $risks = $organization->iso27001Risks()
            ->with('riskOwner:id,name')
            ->where(function ($query) {
                $query->whereNotNull('soa_reference')->where('soa_reference', '!=', '')
                    ->orWhere(function ($inner) {
                        $inner->whereNotNull('annex_a_references')->where('annex_a_references', '!=', '');
                    });
            })
            ->when($filters['date_from'] ?? '', fn ($query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? '', fn ($query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->when($filters['status'] ?? '', fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['responsible_user_id'] ?? '', fn ($query, string $userId) => $query->where('risk_owner_id', $userId))
            ->orderBy('id')
            ->get()
            ->map(fn (Iso27001Risk $risk) => [
                'id' => $risk->id,
                'date' => $risk->created_at?->toDateString(),
                'reference' => $risk->soa_reference ?: 'RISK-'.$risk->id,
                'category' => 'risk',
                'category_hy' => 'Ռիսկի Կիրառելիության հայտարարության հղում',
                'detail' => trim(($risk->annex_a_references ?? '').' '.$risk->asset_name),
                'status' => $risk->status->value,
                'responsible' => $risk->riskOwner?->name,
            ]);

        $register = $organization->iso27001RegisterRecords()
            ->with(['template', 'responsibleUser:id,name'])
            ->whereHas('template', fn ($query) => $query->where('code', 'ISMS-RISK'))
            ->when($filters['date_from'] ?? '', fn ($query, string $date) => $query->whereDate('record_date', '>=', $date))
            ->when($filters['date_to'] ?? '', fn ($query, string $date) => $query->whereDate('record_date', '<=', $date))
            ->when($filters['status'] ?? '', fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['responsible_user_id'] ?? '', fn ($query, string $userId) => $query->where('responsible_user_id', $userId))
            ->orderBy('id')
            ->get()
            ->filter(fn (Iso27001RegisterRecord $record) => filled($record->data['soa_control_refs'] ?? null))
            ->map(fn (Iso27001RegisterRecord $record) => [
                'id' => $record->id,
                'date' => $record->record_date?->toDateString(),
                'reference' => (string) ($record->data['risk_id'] ?? 'ISMS-RISK-'.$record->id),
                'category' => 'register',
                'category_hy' => 'Գրանցամատյանի Կիրառելիության հայտարարության վերահսկիչ միջոցներ',
                'detail' => (string) $record->data['soa_control_refs'],
                'status' => $record->status->value,
                'responsible' => $record->responsibleUser?->name,
            ]);

        $audits = $organization->iso27001Audits()
            ->with('responsibleUser:id,name')
            ->where(function ($query) {
                $query->whereNotNull('soa_reference')->where('soa_reference', '!=', '')
                    ->orWhere(function ($inner) {
                        $inner->whereNotNull('annex_a_references')->where('annex_a_references', '!=', '');
                    });
            })
            ->when($filters['date_from'] ?? '', fn ($query, string $date) => $query->whereDate('planned_start', '>=', $date))
            ->when($filters['date_to'] ?? '', fn ($query, string $date) => $query->whereDate('planned_start', '<=', $date))
            ->when($filters['status'] ?? '', fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['responsible_user_id'] ?? '', fn ($query, string $userId) => $query->where('responsible_user_id', $userId))
            ->orderBy('id')
            ->get()
            ->map(fn (Iso27001Audit $audit) => [
                'id' => $audit->id,
                'date' => $audit->planned_start?->toDateString(),
                'reference' => $audit->soa_reference ?: 'AUDIT-'.$audit->id,
                'category' => 'audit',
                'category_hy' => 'Աուդիտի Կիրառելիության հայտարարության հղում',
                'detail' => trim(($audit->annex_a_references ?? '').' '.$audit->title),
                'status' => $audit->status->value,
                'responsible' => $audit->responsibleUser?->name,
            ]);

        $rows = $risks->concat($register)->concat($audits);

        if (($filters['category'] ?? '') !== '') {
            $rows = $rows->where('category', $filters['category'])->values();
        }

        return $rows->values();
    }

    /**
     * @param  array<string, string>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function auditCapaRows(Organization $organization, array $filters): Collection
    {
        $category = $filters['category'] ?? '';
        $rows = collect();

        if ($category === '' || $category === 'audit') {
            $rows = $rows->concat(
                $organization->iso27001Audits()
                    ->with('responsibleUser:id,name')
                    ->when($filters['date_from'] ?? '', fn ($query, string $date) => $query->whereDate('planned_start', '>=', $date))
                    ->when($filters['date_to'] ?? '', fn ($query, string $date) => $query->whereDate('planned_start', '<=', $date))
                    ->when($filters['status'] ?? '', fn ($query, string $status) => $query->where('status', $status))
                    ->when($filters['responsible_user_id'] ?? '', fn ($query, string $userId) => $query->where('responsible_user_id', $userId))
                    ->orderBy('id')
                    ->get()
                    ->map(fn (Iso27001Audit $audit) => [
                        'id' => $audit->id,
                        'date' => $audit->planned_start?->toDateString(),
                        'reference' => 'AUDIT-'.$audit->id,
                        'category' => 'audit',
                        'category_hy' => 'Ներքին աուդիտ',
                        'detail' => $audit->title,
                        'status' => $audit->status->value,
                        'responsible' => $audit->responsibleUser?->name,
                    ])
            );
        }

        if ($category === '' || $category === 'capa' || ! in_array($category, ['audit', 'capa', ''], true)) {
            $rows = $rows->concat(
                $organization->iso27001Capas()
                    ->with('responsibleUser:id,name')
                    ->when($filters['date_from'] ?? '', fn ($query, string $date) => $query->whereDate('created_at', '>=', $date))
                    ->when($filters['date_to'] ?? '', fn ($query, string $date) => $query->whereDate('created_at', '<=', $date))
                    ->when($filters['status'] ?? '', fn ($query, string $status) => $query->where('status', $status))
                    ->when($filters['responsible_user_id'] ?? '', fn ($query, string $userId) => $query->where('responsible_user_id', $userId))
                    ->when($category !== '' && $category !== 'capa' && $category !== 'audit', fn ($query) => $query->where('source', $category))
                    ->orderBy('id')
                    ->get()
                    ->map(fn (Iso27001Capa $capa) => [
                        'id' => $capa->id,
                        'date' => $capa->created_at?->toDateString(),
                        'reference' => 'CAPA-'.$capa->id,
                        'category' => $capa->source->value,
                        'category_hy' => 'Անհամապատասխանություններ և ուղղիչ գործողություններ',
                        'detail' => $capa->description,
                        'status' => $capa->status->value,
                        'responsible' => $capa->responsibleUser?->name,
                    ])
            );
        }

        return $rows->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array{total: int, by_status: array<string, int>, by_category: array<string, int>}
     */
    private function statistics(Collection $rows): array
    {
        return [
            'total' => $rows->count(),
            'by_status' => $rows->countBy(fn (array $row) => (string) $row['status'])->all(),
            'by_category' => $rows->countBy(fn (array $row) => (string) ($row['category_hy'] ?: $row['category']))->all(),
        ];
    }

    /**
     * @return list<array{key: string, label: string, label_hy: string}>
     */
    private function columns(): array
    {
        return [
            ['key' => 'date', 'label' => 'Date', 'label_hy' => 'Ամսաթիվ'],
            ['key' => 'reference', 'label' => 'Reference', 'label_hy' => 'Հղում'],
            ['key' => 'category_hy', 'label' => 'Category', 'label_hy' => 'Կատեգորիա'],
            ['key' => 'detail', 'label' => 'Detail', 'label_hy' => 'Մանրամասն'],
            ['key' => 'status', 'label' => 'Status', 'label_hy' => 'Կարգավիճակ'],
            ['key' => 'responsible', 'label' => 'Responsible', 'label_hy' => 'Պատասխանատու'],
        ];
    }

    /**
     * @return list<string>
     */
    private function statuses(ReportType $type): array
    {
        return match ($type) {
            ReportType::RiskAssessment, ReportType::StatementOfApplicability => ['draft', 'submitted', 'reviewed', 'archived'],
            ReportType::AuditsCapa => ['draft', 'planned', 'in_progress', 'reported', 'closed', 'open', 'pending_verification'],
            default => ['draft', 'submitted', 'reviewed', 'archived'],
        };
    }

    /**
     * @return list<array{value: string, label: string, label_hy: string}>
     */
    private function categories(ReportType $type): array
    {
        return match ($type) {
            ReportType::AssetInventory => [
                ['value' => 'information', 'label' => 'Information', 'label_hy' => 'Տեղեկատվություն'],
                ['value' => 'software', 'label' => 'Software', 'label_hy' => 'Ծրագրային ապահովում'],
                ['value' => 'hardware', 'label' => 'Hardware', 'label_hy' => 'Սարքավորում'],
                ['value' => 'service', 'label' => 'Service', 'label_hy' => 'Ծառայություն'],
            ],
            ReportType::RiskAssessment => [
                ['value' => 'low', 'label' => 'Low', 'label_hy' => 'Ցածր'],
                ['value' => 'medium', 'label' => 'Medium', 'label_hy' => 'Միջին'],
                ['value' => 'high', 'label' => 'High', 'label_hy' => 'Բարձր'],
            ],
            ReportType::StatementOfApplicability => [
                ['value' => 'risk', 'label' => 'Risk', 'label_hy' => 'Ռիսկ'],
                ['value' => 'register', 'label' => 'Register', 'label_hy' => 'Գրանցամատյան'],
                ['value' => 'audit', 'label' => 'Audit', 'label_hy' => 'Աուդիտ'],
            ],
            ReportType::BackupRecovery => [
                ['value' => 'full', 'label' => 'Full', 'label_hy' => 'Լրիվ'],
                ['value' => 'incremental', 'label' => 'Incremental', 'label_hy' => 'Աճող'],
                ['value' => 'differential', 'label' => 'Differential', 'label_hy' => 'Տարբերակային'],
            ],
            ReportType::AuditsCapa => [
                ['value' => 'audit', 'label' => 'Audit', 'label_hy' => 'Աուդիտ'],
                ['value' => 'capa', 'label' => 'CAPA', 'label_hy' => 'Անհամապատասխանություններ և ուղղիչ գործողություններ'],
            ],
            default => collect($type->templateCodes())->map(fn (string $code) => [
                'value' => $code,
                'label' => $code,
                'label_hy' => $code,
            ])->all(),
        };
    }

    /**
     * @param  array<string, string>  $filters
     */
    private function periodLabel(array $filters): string
    {
        $from = $filters['date_from'] ?? '';
        $to = $filters['date_to'] ?? '';

        if ($from === '' && $to === '') {
            return __('ui.reports.all_dates');
        }

        return trim(($from !== '' ? $from : '…').' — '.($to !== '' ? $to : '…'));
    }

    private function registerDetail(Iso27001RegisterRecord $record): string
    {
        $data = $record->data ?? [];
        $parts = [];

        foreach (['asset_name', 'asset_id', 'risk_id', 'user_identifier', 'system_name', 'incident_id', 'description', 'result'] as $key) {
            if (! empty($data[$key])) {
                $parts[] = (string) $data[$key];
            }
        }

        return $parts !== [] ? implode(' · ', $parts) : RegisterTemplateLocalizer::armenianName('iso27001', $record->template?->code, $record->template?->name, $record->template?->name_hy);
    }
}
