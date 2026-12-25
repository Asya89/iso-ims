<?php

namespace Tests\Feature;

use App\Enums\Iso22000\AuditChecklistResult;
use App\Enums\Iso22000\AuditFindingClassification;
use App\Enums\Iso22000\AuditStatus;
use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Models\Iso22000Audit;
use App\Models\Iso22000AuditChecklistItem;
use App\Models\Iso22000AuditFinding;
use App\Models\Iso22000AuditProgram;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use App\Support\Iso22000AuditChecklistCatalog;
use Database\Seeders\StandardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Iso22000AuditManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StandardSeeder::class);
    }

    public function test_audit_tables_are_independent_of_iso_27001_and_start_empty(): void
    {
        $this->assertTrue(Schema::hasTable('iso22000_audit_programs'));
        $this->assertTrue(Schema::hasTable('iso22000_audits'));
        $this->assertTrue(Schema::hasTable('iso22000_audit_checklist_items'));
        $this->assertTrue(Schema::hasTable('iso22000_audit_findings'));
        $this->assertTrue(Schema::hasTable('iso27001_audits'));
        $this->assertFalse(Schema::hasTable('audits'));
        $this->assertFalse(Schema::hasTable('iso_audits'));
        $this->assertDatabaseCount('iso22000_audits', 0);
        $this->assertDatabaseCount('iso22000_audit_findings', 0);
        $this->assertDatabaseCount('iso27001_audits', 0);
    }

    public function test_audit_routes_require_the_active_iso_22000_module(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/audits')
            ->assertForbidden();

        $organization->activateStandard(Standard::query()->where('code', 'ISO_IEC_27001')->firstOrFail());

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/audits')
            ->assertForbidden();

        $organization->activateStandard(Standard::query()->where('code', 'ISO_22000')->firstOrFail());

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/audits')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Iso22000/Audits/Index'));
    }

    public function test_owner_can_create_an_annual_program_and_audit_with_pending_checklists(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/audits/programs', [
                'year' => 2026,
                'title' => '2026 food safety audit program',
                'objectives' => 'Confirm HACCP, PRP, CCP and OPRP implementation.',
                'status' => 'approved',
            ])
            ->assertRedirect(route('iso22000.audits.index'));

        $program = Iso22000AuditProgram::query()->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/audits', $this->auditPayload($owner, [
                'iso22000_audit_program_id' => $program->id,
            ]))
            ->assertRedirect();

        $audit = Iso22000Audit::query()->firstOrFail();
        $this->assertSame(AuditStatus::Draft, $audit->status);
        $this->assertSame($owner->id, $audit->auditor_user_id);
        $this->assertSame($owner->id, $audit->responsible_user_id);
        $this->assertNull($audit->report_summary);
        $this->assertSame(count(Iso22000AuditChecklistCatalog::questions()), $audit->checklistItems()->count());
        $this->assertTrue($audit->checklistItems()->where('result', '!=', AuditChecklistResult::Pending->value)->doesntExist());
        $this->assertTrue($audit->checklistItems()->where('area', 'haccp')->exists());
        $this->assertTrue($audit->checklistItems()->where('area', 'prp')->exists());
        $this->assertTrue($audit->checklistItems()->where('area', 'ccp')->exists());
        $this->assertTrue($audit->checklistItems()->where('area', 'oprp')->exists());
        $this->assertTrue($audit->checklistItems()->where('area', 'process')->exists());
        $this->assertDatabaseCount('iso27001_audits', 0);
        $this->assertDatabaseCount('iso22000_audit_findings', 0);
    }

    public function test_checklist_results_and_findings_can_be_recorded_with_classification(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/audits', $this->auditPayload($owner))
            ->assertRedirect();

        $audit = Iso22000Audit::query()->firstOrFail();
        $item = $audit->checklistItems()->where('area', 'ccp')->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->put("/iso-22000/audits/{$audit->id}/checklist/{$item->id}", [
                'result' => 'nonconforming',
                'evidence' => 'CCP cook log missing for 12 March.',
                'notes' => 'Critical limit records incomplete.',
            ])
            ->assertRedirect();

        $item->refresh();
        $audit->refresh();
        $this->assertSame(AuditChecklistResult::Nonconforming, $item->result);
        $this->assertSame(AuditStatus::InProgress, $audit->status);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-22000/audits/{$audit->id}/findings", [
                'iso22000_audit_checklist_item_id' => $item->id,
                'classification' => 'nonconformity',
                'description' => 'CCP monitoring records were incomplete.',
                'evidence' => 'CCP cook log missing for 12 March.',
                'responsible_user_id' => $owner->id,
                'follow_up' => 'Restore monitoring records and verify the next production run.',
            ])
            ->assertRedirect();

        $finding = Iso22000AuditFinding::query()->firstOrFail();
        $this->assertSame(AuditFindingClassification::Nonconformity, $finding->classification);
        $this->assertNull($finding->iso22000_capa_id);
        $this->assertDatabaseCount('iso27001_audit_findings', 0);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-22000/audits/{$audit->id}/report", [
                'report_summary' => 'Internal audit completed with one CCP nonconformity.',
                'follow_up' => 'Verify restored CCP records.',
            ])
            ->assertRedirect();

        $audit->refresh();
        $this->assertSame(AuditStatus::Reported, $audit->status);
        $this->assertSame('Internal audit completed with one CCP nonconformity.', $audit->report_summary);
    }

    public function test_member_can_view_audits_but_cannot_create_or_record_findings(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);
        $member = User::factory()->create();
        $this->membership($member, $organization, MembershipRole::Member);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/audits', $this->auditPayload($owner))
            ->assertRedirect();

        $audit = Iso22000Audit::query()->firstOrFail();

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/audits')
            ->assertOk();

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get("/iso-22000/audits/{$audit->id}")
            ->assertOk();

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/audits', $this->auditPayload($member))
            ->assertForbidden();

        $item = Iso22000AuditChecklistItem::query()->firstOrFail();

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->put("/iso-22000/audits/{$audit->id}/checklist/{$item->id}", [
                'result' => 'conforming',
            ])
            ->assertForbidden();

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-22000/audits/{$audit->id}/findings", [
                'classification' => 'observation',
                'description' => 'Member should not record this finding.',
            ])
            ->assertForbidden();
    }

    public function test_auditor_can_create_audits_and_other_organizations_cannot_access_them(): void
    {
        [$auditor, $organization] = $this->activateIso22000(MembershipRole::Auditor);

        $this->actingAs($auditor)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/audits', $this->auditPayload($auditor))
            ->assertRedirect();

        $audit = Iso22000Audit::query()->firstOrFail();

        [$otherOwner, $otherOrganization] = $this->activateIso22000(MembershipRole::Owner);

        $this->actingAs($otherOwner)
            ->withSession([CurrentOrganization::SESSION_KEY => $otherOrganization->id])
            ->get("/iso-22000/audits/{$audit->id}")
            ->assertNotFound();

        $this->actingAs($auditor)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/audits')
            ->assertForbidden();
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

    private function membership(User $user, Organization $organization, MembershipRole $role): void
    {
        OrganizationMembership::query()->create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'role' => $role,
            'status' => MembershipStatus::Active,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function auditPayload(User $user, array $overrides = []): array
    {
        return array_merge([
            'title' => 'Receiving and CCP audit',
            'scope' => 'Receiving, production and CCP monitoring.',
            'criteria' => 'ISO 22000, HACCP plan, PRP, CCP and OPRP procedures.',
            'auditor_user_id' => $user->id,
            'responsible_user_id' => $user->id,
            'status' => 'draft',
        ], $overrides);
    }
}
