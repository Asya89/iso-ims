<?php

namespace Tests\Feature;

use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Models\Iso22000Hazard;
use App\Models\Iso22000RegisterRecord;
use App\Models\Iso22000RegisterTemplate;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use Database\Seeders\Iso22000RegisterTemplateSeeder;
use Database\Seeders\StandardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Iso22000ReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StandardSeeder::class);
        $this->seed(Iso22000RegisterTemplateSeeder::class);
    }

    public function test_report_routes_require_the_active_iso_22000_module(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/reports')
            ->assertForbidden();

        $organization->activateStandard(Standard::query()->where('code', 'ISO_22000')->firstOrFail());

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/reports')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Iso22000/Reports/Index')
                ->has('reports', 8)
                ->where('reports.0.total', 0)
            );
    }

    public function test_empty_reports_do_not_invent_statistics(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/reports/hazard-analysis')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Iso22000/Reports/Show')
                ->where('report.statistics.total', 0)
                ->where('report.rows', [])
                ->where('report.organization', $organization->name)
                ->where('report.title_hy', 'Սննդամթերքի անվտանգության վտանգների վերլուծություն')
            );
    }

    public function test_hazard_report_filters_and_counts_only_actual_records(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);
        $other = User::factory()->create();
        $this->membership($other, $organization, MembershipRole::Member);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/hazards', [
                'process_step' => 'Cooking',
                'product' => 'Ready meal',
                'hazard_type' => 'biological',
                'hazard_name' => 'Salmonella',
                'responsible_user_id' => $owner->id,
                'status' => 'draft',
                'control_decision' => 'ccp',
            ])
            ->assertRedirect();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/hazards', [
                'process_step' => 'Packing',
                'product' => 'Ready meal',
                'hazard_type' => 'physical',
                'hazard_name' => 'Metal fragment',
                'responsible_user_id' => $other->id,
                'status' => 'draft',
                'control_decision' => 'prp',
            ])
            ->assertRedirect();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/reports/hazard-analysis')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('report.statistics.total', 2)
                ->where('report.statistics.by_status.draft', 2)
                ->has('report.rows', 2)
            );

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/reports/hazard-analysis?category=biological&responsible_user_id='.$owner->id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('report.statistics.total', 1)
                ->where('report.rows.0.reference', 'Salmonella')
            );

        $this->assertSame(2, Iso22000Hazard::query()->count());
    }

    public function test_register_reports_use_the_matching_template_records(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);
        $pest = Iso22000RegisterTemplate::query()->where('code', 'PRP-03-01')->firstOrFail();
        $ccp = Iso22000RegisterTemplate::query()->where('code', 'CCP-THERMAL')->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/registers', [
                'iso22000_register_template_id' => $pest->id,
                'record_date' => '2026-12-25',
                'responsible_user_id' => $owner->id,
                'status' => 'draft',
                'fields' => ['trap_id' => 'T-12'],
            ])
            ->assertRedirect();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/reports/pest-cleaning')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('report.statistics.total', 1));

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/reports/ccp-oprp-monitoring')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('report.statistics.total', 0));

        $this->assertTrue(Iso22000RegisterRecord::query()->where('iso22000_register_template_id', $pest->id)->exists());
        $this->assertFalse(Iso22000RegisterRecord::query()->where('iso22000_register_template_id', $ccp->id)->exists());
    }

    public function test_reports_can_be_exported_to_pdf_and_excel(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);

        $pdf = $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/reports/hazard-analysis/export/pdf');

        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->streamedContent());
        $pdf->assertHeader('content-type', 'application/pdf');

        $excel = $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/reports/hazard-analysis/export/xlsx');

        $excel->assertOk();
        $this->assertNotSame('', $excel->streamedContent());
        $excel->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_members_can_view_reports_and_guests_cannot_download(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);
        $member = User::factory()->create();
        $this->membership($member, $organization, MembershipRole::Member);

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/reports/temperature')
            ->assertOk();

        $this->post('/logout');

        $this->get('/iso-22000/reports/temperature/export/pdf')
            ->assertRedirect(route('login'));
    }

    public function test_reports_are_isolated_between_organizations(): void
    {
        [$ownerA, $organizationA] = $this->activateIso22000(MembershipRole::Owner);
        [$ownerB, $organizationB] = $this->activateIso22000(MembershipRole::Owner);

        $this->actingAs($ownerA)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationA->id])
            ->post('/iso-22000/hazards', [
                'process_step' => 'Cooking',
                'product' => 'Ready meal',
                'hazard_type' => 'biological',
                'hazard_name' => 'Salmonella',
                'responsible_user_id' => $ownerA->id,
                'status' => 'draft',
                'control_decision' => 'undecided',
            ])
            ->assertRedirect();

        $this->actingAs($ownerB)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
            ->get('/iso-22000/reports/hazard-analysis')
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
    private function activateIso22000(MembershipRole $role): array
    {
        [$user, $organization] = $this->member($role);
        $organization->activateStandard(Standard::query()->where('code', 'ISO_22000')->firstOrFail());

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
