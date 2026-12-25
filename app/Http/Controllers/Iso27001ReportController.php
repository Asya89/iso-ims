<?php

namespace App\Http\Controllers;

use App\Enums\Iso27001\ReportType;
use App\Http\Requests\FilterIso27001ReportRequest;
use App\Models\Organization;
use App\Models\Standard;
use App\Support\CurrentOrganization;
use App\Support\Iso27001ReportExporter;
use App\Support\Iso27001ReportService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Iso27001ReportController extends Controller
{
    public function index(Request $request, CurrentOrganization $currentOrganization, Iso27001ReportService $reports): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('view', $organization);

        return Inertia::render('Iso27001/Reports/Index', [
            'organization' => $this->organizationPayload($organization),
            'reports' => $reports->catalog($organization),
            'generated_at' => now()->toDayDateTimeString(),
        ]);
    }

    public function show(
        FilterIso27001ReportRequest $request,
        string $report,
        CurrentOrganization $currentOrganization,
        Iso27001ReportService $reports,
    ): Response {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('view', $organization);

        $type = ReportType::tryFrom($report);
        abort_unless($type !== null, 404);

        return Inertia::render('Iso27001/Reports/Show', [
            'organization' => $this->organizationPayload($organization),
            'report' => $reports->build($organization, $type, $request->filters()),
            'options' => $reports->options($organization, $type),
            'can' => ['download' => true],
        ]);
    }

    public function export(
        FilterIso27001ReportRequest $request,
        string $report,
        string $format,
        CurrentOrganization $currentOrganization,
        Iso27001ReportService $reports,
        Iso27001ReportExporter $exporter,
    ): StreamedResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('view', $organization);

        $type = ReportType::tryFrom($report);
        abort_unless($type !== null, 404);
        abort_unless(in_array($format, ['pdf', 'xlsx'], true), 404);

        $payload = $reports->build($organization, $type, $request->filters());
        $filename = 'iso27001-'.$type->value.'-'.now()->format('Ymd').'.'.$format;

        return $format === 'pdf'
            ? $exporter->pdf($payload, $filename)
            : $exporter->excel($payload, $filename);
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
}
