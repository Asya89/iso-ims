<?php

namespace App\Support;

use App\Enums\Iso22000\ReportType;
use App\Models\Iso22000Audit;
use App\Models\Iso22000Capa;
use App\Models\Iso22000Hazard;
use App\Models\Iso22000RegisterRecord;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Collection;

class Iso22000ReportService
{
    /**
     * @param  array{date_from?: string, date_to?: string, status?: string, responsible_user_id?: string, category?: string}  $filters
     * @return array<string, mixed>
     */
    public function build(Organization $organization, ReportType $type, array $filters): array
    {
        $rows = match ($type) {
            ReportType::HazardAnalysis => $this->hazardRows($organization, $filters),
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
            'columns' => $this->columns($type),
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
    private function hazardRows(Organization $organization, array $filters): Collection
    {
        return $organization->iso22000Hazards()
            ->with('responsibleUser:id,name')
            ->when($filters['date_from'] ?? '', fn ($query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? '', fn ($query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->when($filters['status'] ?? '', fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['responsible_user_id'] ?? '', fn ($query, string $userId) => $query->where('responsible_user_id', $userId))
            ->when($filters['category'] ?? '', function ($query, string $category) {
                $query->where(function ($inner) use ($category) {
                    $inner->where('hazard_type', $category)->orWhere('control_decision', $category);
                });
            })
            ->orderBy('id')
            ->get()
            ->map(fn (Iso22000Hazard $hazard) => [
                'id' => $hazard->id,
                'date' => $hazard->created_at?->toDateString(),
                'reference' => $hazard->hazard_name,
                'category' => $hazard->hazard_type->value,
                'category_hy' => $this->hazardTypeHy($hazard->hazard_type->value),
                'detail' => $hazard->process_step.' / '.$hazard->product,
                'control' => $hazard->control_decision->value,
                'status' => $hazard->status->value,
                'responsible' => $hazard->responsibleUser?->name,
            ]);
    }

    /**
     * @param  array<string, string>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function registerRows(Organization $organization, ReportType $type, array $filters): Collection
    {
        $codes = $type->templateCodes();

        return $organization->iso22000RegisterRecords()
            ->with(['template', 'responsibleUser:id,name'])
            ->whereHas('template', fn ($query) => $query->whereIn('code', $codes))
            ->when($filters['date_from'] ?? '', fn ($query, string $date) => $query->whereDate('record_date', '>=', $date))
            ->when($filters['date_to'] ?? '', fn ($query, string $date) => $query->whereDate('record_date', '<=', $date))
            ->when($filters['status'] ?? '', fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['responsible_user_id'] ?? '', fn ($query, string $userId) => $query->where('responsible_user_id', $userId))
            ->when($filters['category'] ?? '', fn ($query, string $category) => $query->whereHas('template', fn ($template) => $template->where('code', $category)))
            ->orderBy('record_date')
            ->orderBy('id')
            ->get()
            ->map(fn (Iso22000RegisterRecord $record) => [
                'id' => $record->id,
                'date' => $record->record_date?->toDateString(),
                'reference' => $record->template?->code,
                'category' => $record->template?->code,
                'category_hy' => RegisterTemplateLocalizer::armenianName('iso22000', $record->template?->code, $record->template?->name, $record->template?->name_hy),
                'detail' => $this->registerDetail($record),
                'control' => $record->template?->name,
                'status' => $record->status->value,
                'responsible' => $record->responsibleUser?->name,
            ]);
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
                $organization->iso22000Audits()
                    ->with('responsibleUser:id,name')
                    ->when($filters['date_from'] ?? '', fn ($query, string $date) => $query->whereDate('planned_start', '>=', $date))
                    ->when($filters['date_to'] ?? '', fn ($query, string $date) => $query->whereDate('planned_start', '<=', $date))
                    ->when($filters['status'] ?? '', fn ($query, string $status) => $query->where('status', $status))
                    ->when($filters['responsible_user_id'] ?? '', fn ($query, string $userId) => $query->where('responsible_user_id', $userId))
                    ->orderBy('id')
                    ->get()
                    ->map(fn (Iso22000Audit $audit) => [
                        'id' => $audit->id,
                        'date' => $audit->planned_start?->toDateString(),
                        'reference' => 'AUDIT-'.$audit->id,
                        'category' => 'audit',
                        'category_hy' => 'Ներքին աուդիտ',
                        'detail' => $audit->title,
                        'control' => $audit->scope,
                        'status' => $audit->status->value,
                        'responsible' => $audit->responsibleUser?->name,
                    ])
            );
        }

        if ($category === '' || $category === 'capa' || ! in_array($category, ['audit', 'capa', ''], true)) {
            $rows = $rows->concat(
                $organization->iso22000Capas()
                    ->with('responsibleUser:id,name')
                    ->when($filters['date_from'] ?? '', fn ($query, string $date) => $query->whereDate('created_at', '>=', $date))
                    ->when($filters['date_to'] ?? '', fn ($query, string $date) => $query->whereDate('created_at', '<=', $date))
                    ->when($filters['status'] ?? '', fn ($query, string $status) => $query->where('status', $status))
                    ->when($filters['responsible_user_id'] ?? '', fn ($query, string $userId) => $query->where('responsible_user_id', $userId))
                    ->when($category !== '' && $category !== 'capa' && $category !== 'audit', fn ($query) => $query->where('source', $category))
                    ->orderBy('id')
                    ->get()
                    ->map(fn (Iso22000Capa $capa) => [
                        'id' => $capa->id,
                        'date' => $capa->created_at?->toDateString(),
                        'reference' => 'CAPA-'.$capa->id,
                        'category' => $capa->source->value,
                        'category_hy' => 'Անհամապատասխանություններ և ուղղիչ գործողություններ',
                        'detail' => $capa->description,
                        'control' => $capa->corrective_action_plan,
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
    private function columns(ReportType $type): array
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
            ReportType::HazardAnalysis => ['draft', 'submitted', 'reviewed', 'archived'],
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
            ReportType::HazardAnalysis => [
                ['value' => 'biological', 'label' => 'Biological', 'label_hy' => 'Կենսաբանական'],
                ['value' => 'chemical', 'label' => 'Chemical', 'label_hy' => 'Քիմիական'],
                ['value' => 'physical', 'label' => 'Physical', 'label_hy' => 'Ֆիզիկական'],
                ['value' => 'allergen', 'label' => 'Allergen', 'label_hy' => 'Ալերգեն'],
                ['value' => 'ccp', 'label' => 'CCP', 'label_hy' => 'Հսկման կրիտիկական կետ (CCP)'],
                ['value' => 'oprp', 'label' => 'OPRP', 'label_hy' => 'Գործառնական նախապայմանային ծրագիր'],
                ['value' => 'prp', 'label' => 'PRP', 'label_hy' => 'Նախապայմանային ծրագիր'],
            ],
            ReportType::AuditsCapa => [
                ['value' => 'audit', 'label' => 'Audit', 'label_hy' => 'Աուդիտ'],
                ['value' => 'capa', 'label' => 'CAPA', 'label_hy' => 'Անհամապատասխանություններ և ուղղիչ գործողություններ'],
                ['value' => 'audit_finding', 'label' => 'Audit finding', 'label_hy' => 'Աուդիտի բացահայտում'],
                ['value' => 'ccp_oprp_deviation', 'label' => 'CCP/OPRP deviation', 'label_hy' => 'Հսկման կրիտիկական կետի (CCP) / գործառնական նախապայմանային ծրագրի (OPRP) շեղում'],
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

    private function registerDetail(Iso22000RegisterRecord $record): string
    {
        $data = $record->data ?? [];
        $parts = [];

        foreach (['ccp_number_name', 'location', 'area_or_equipment', 'unit_id', 'supplier_name', 'product_name', 'batch_number', 'actual_result', 'measured_temperature'] as $key) {
            if (! empty($data[$key])) {
                $value = $data[$key];
                $parts[] = is_array($value) ? trim(($value['value'] ?? '').' '.($value['unit'] ?? '')) : (string) $value;
            }
        }

        return $parts !== [] ? implode(' · ', $parts) : RegisterTemplateLocalizer::armenianName('iso22000', $record->template?->code, $record->template?->name, $record->template?->name_hy);
    }

    private function hazardTypeHy(string $type): string
    {
        return match ($type) {
            'biological' => 'Կենսաբանական',
            'chemical' => 'Քիմիական',
            'physical' => 'Ֆիզիկական',
            'allergen' => 'Ալերգեն',
            default => $type,
        };
    }
}
