<?php

namespace Tests\Feature;

use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Models\Iso27001RegisterRecord;
use App\Models\Iso27001RegisterTemplate;
use App\Models\Iso27001Risk;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use Database\Seeders\Iso27001RegisterTemplateSeeder;
use Database\Seeders\StandardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Iso27001ReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StandardSeeder::class);
        $this->seed(Iso27001RegisterTemplateSeeder::class);
    }

    public function test_report_routes_require_the_active_iso_27001_module(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/reports')
            ->assertForbidden();

        $organization->activateStandard(Standard::query()->where('code', 'ISO_IEC_27001')->firstOrFail());

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/reports')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Iso27001/Reports/Index')
                ->has('reports', 7)
                ->where('reports.0.total', 0)
            );
    }

    public function test_empty_reports_do_not_invent_statistics(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/reports/asset-inventory')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Iso27001/Reports/Show')
                ->where('report.statistics.total', 0)
                ->where('report.rows', [])
                ->where('report.organization', $organization->name)
                ->where('report.title_hy', 'Տեղեկատվական ակտիվների գույքագրում')
            );
    }

    public function test_risk_and_soa_reports_count_only_actual_records(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/risks', [
                'asset_name' => 'Customer database',
                'asset_owner' => 'IT Manager',
                'threat' => 'Unauthorized access',
                'vulnerability' => 'Shared administrator password',
                'risk_owner_id' => $owner->id,
                'status' => 'draft',
            ])
            ->assertRedirect();

        $risk = Iso27001Risk::query()->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/reports/risk-assessment')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('report.statistics.total', 1)
                ->where('report.rows.0.reference', 'RISK-'.$risk->id)
            );

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/reports/statement-of-applicability')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('report.statistics.total', 0));

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->put('/iso-27001/risks/'.$risk->id, [
                'asset_name' => 'Customer database',
                'asset_owner' => 'IT Manager',
                'threat' => 'Unauthorized access',
                'vulnerability' => 'Shared administrator password',
                'risk_owner_id' => $owner->id,
                'status' => 'draft',
                'soa_reference' => 'SoA-2026 A.8.5',
                'annex_a_references' => 'A.8.5',
            ])
            ->assertRedirect();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/reports/statement-of-applicability')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('report.statistics.total', 1)
                ->where('report.rows.0.reference', 'SoA-2026 A.8.5')
            );
    }

    public function test_asset_report_filters_by_category(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);
        $template = Iso27001RegisterTemplate::query()->where('code', 'ISMS-ASSET')->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/registers', [
                'iso27001_register_template_id' => $template->id,
                'record_date' => '2026-12-25',
                'responsible_user_id' => $owner->id,
                'status' => 'draft',
                'fields' => [
                    'asset_id' => 'A-100',
                    'asset_type' => 'information',
                ],
            ])
            ->assertRedirect();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/reports/asset-inventory?category=information')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('report.statistics.total', 1));

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/reports/asset-inventory?category=hardware')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('report.statistics.total', 0));

        $this->assertSame(1, Iso27001RegisterRecord::query()->count());
    }

    public function test_reports_can_be_exported_to_pdf_and_excel(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);

        $pdf = $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/reports/incidents/export/pdf');

        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->streamedContent());

        $excel = $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/reports/incidents/export/xlsx');

        $excel->assertOk();
        $this->assertNotSame('', $excel->streamedContent());
    }

    public function test_members_can_view_reports_and_guests_cannot_download(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);
        $member = User::factory()->create();
        $this->membership($member, $organization, MembershipRole::Member);

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/reports/backup-recovery')
            ->assertOk();

        $this->post('/logout');

        $this->get('/iso-27001/reports/backup-recovery/export/xlsx')
            ->assertRedirect(route('login'));
    }

    public function test_reports_are_isolated_between_organizations(): void
    {
        [$ownerA, $organizationA] = $this->activateIso27001(MembershipRole::Owner);
        [$ownerB, $organizationB] = $this->activateIso27001(MembershipRole::Owner);

        $this->actingAs($ownerA)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationA->id])
            ->post('/iso-27001/risks', [
                'asset_name' => 'Customer database',
                'asset_owner' => 'IT Manager',
                'threat' => 'Unauthorized access',
                'vulnerability' => 'Shared administrator password',
                'risk_owner_id' => $ownerA->id,
                'status' => 'draft',
            ])
            ->assertRedirect();

        $this->actingAs($ownerB)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
            ->get('/iso-27001/reports/risk-assessment')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('report.statistics.total', 0));
    }

    /**
     * @return array{0: User, 1: Organization}
     */
    private function member(MembershipRole $role): array
    {
        $user = User::factory()->create();
        $organization = Organization::factory()->create();
        $this->membership($user, $organization, $role);

        return [$user, $organization];
    }

    /**
     * @return array{0: User, 1: Organization}
     */
    private function activateIso27001(MembershipRole $role): array
    {
        [$user, $organization] = $this->member($role);
        $organization->activateStandard(Standard::query()->where('code', 'ISO_IEC_27001')->firstOrFail());

        return [$user, $organization];
    }

    private function membership(User $user, Organization $organization, MembershipRole $role): void
    {
        OrganizationMembership::query()->create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'role' => $role,
            'status' => MembershipStatus::Active,
        ]);
    }
}
