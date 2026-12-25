<?php

namespace Tests\Feature;

use App\Enums\Iso27001\AuditChecklistResult;
use App\Enums\Iso27001\AuditFindingClassification;
use App\Enums\Iso27001\AuditStatus;
use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Models\Iso27001Audit;
use App\Models\Iso27001AuditChecklistItem;
use App\Models\Iso27001AuditFinding;
use App\Models\Iso27001AuditProgram;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use App\Support\Iso27001AuditChecklistCatalog;
use Database\Seeders\StandardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Iso27001AuditManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StandardSeeder::class);
    }

    public function test_audit_tables_are_independent_of_iso_22000_and_start_empty(): void
    {
        $this->assertTrue(Schema::hasTable('iso27001_audit_programs'));
        $this->assertTrue(Schema::hasTable('iso27001_audits'));
        $this->assertTrue(Schema::hasTable('iso27001_audit_checklist_items'));
        $this->assertTrue(Schema::hasTable('iso27001_audit_findings'));
        $this->assertTrue(Schema::hasTable('iso22000_audits'));
        $this->assertFalse(Schema::hasTable('audits'));
        $this->assertDatabaseCount('iso27001_audits', 0);
        $this->assertDatabaseCount('iso27001_audit_findings', 0);
        $this->assertDatabaseCount('iso22000_audits', 0);
    }

    public function test_audit_routes_require_the_active_iso_27001_module(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/audits')
            ->assertForbidden();

        $organization->activateStandard(Standard::query()->where('code', 'ISO_22000')->firstOrFail());

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/audits')
            ->assertForbidden();

        $organization->activateStandard(Standard::query()->where('code', 'ISO_IEC_27001')->firstOrFail());

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/audits')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Iso27001/Audits/Index'));
    }

    public function test_owner_can_create_a_program_and_audit_with_pending_annex_a_checklists(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/audits/programs', [
                'year' => 2026,
                'title' => '2026 ISMS audit program',
                'objectives' => 'Confirm ISMS clauses, Annex A controls and the Statement of Applicability.',
                'status' => 'approved',
            ])
            ->assertRedirect(route('iso27001.audits.index'));

        $program = Iso27001AuditProgram::query()->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/audits', $this->auditPayload($owner, [
                'iso27001_audit_program_id' => $program->id,
            ]))
            ->assertRedirect();

        $audit = Iso27001Audit::query()->firstOrFail();
        $this->assertSame(AuditStatus::Draft, $audit->status);
        $this->assertSame('A.5.1, A.5.15, A.8.13', $audit->annex_a_references);
        $this->assertSame('SoA 2026', $audit->soa_reference);
        $this->assertNull($audit->report_summary);
        $this->assertSame(count(Iso27001AuditChecklistCatalog::questions()), $audit->checklistItems()->count());
        $this->assertTrue($audit->checklistItems()->where('result', '!=', AuditChecklistResult::Pending->value)->doesntExist());
        $this->assertTrue($audit->checklistItems()->where('annex_a_reference', 'A.5.1')->exists());
        $this->assertTrue($audit->checklistItems()->where('soa_reference', 'SoA')->exists());
        $this->assertDatabaseCount('iso22000_audits', 0);
        $this->assertDatabaseCount('iso27001_audit_findings', 0);
    }

    public function test_checklist_results_and_findings_can_be_recorded_with_annex_a_references(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/audits', $this->auditPayload($owner))
            ->assertRedirect();

        $audit = Iso27001Audit::query()->firstOrFail();
        $item = $audit->checklistItems()->where('annex_a_reference', 'A.5.15')->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->put("/iso-27001/audits/{$audit->id}/checklist/{$item->id}", [
                'result' => 'nonconforming',
                'evidence' => 'Access review for privileged accounts was not completed.',
                'notes' => 'SoA A.5.15 evidence missing.',
            ])
            ->assertRedirect();

        $item->refresh();
        $audit->refresh();
        $this->assertSame(AuditChecklistResult::Nonconforming, $item->result);
        $this->assertSame(AuditStatus::InProgress, $audit->status);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-27001/audits/{$audit->id}/findings", [
                'iso27001_audit_checklist_item_id' => $item->id,
                'classification' => 'nonconformity',
                'description' => 'Privileged access review was not performed.',
                'evidence' => 'Access review for privileged accounts was not completed.',
                'annex_a_reference' => 'A.5.15',
                'soa_reference' => 'SoA A.5.15',
                'responsible_user_id' => $owner->id,
                'follow_up' => 'Complete the access review and retain evidence.',
            ])
            ->assertRedirect();

        $finding = Iso27001AuditFinding::query()->firstOrFail();
        $this->assertSame(AuditFindingClassification::Nonconformity, $finding->classification);
        $this->assertSame('A.5.15', $finding->annex_a_reference);
        $this->assertNull($finding->iso27001_capa_id);
        $this->assertDatabaseCount('iso22000_audit_findings', 0);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-27001/audits/{$audit->id}/report", [
                'report_summary' => 'Internal audit completed with one access-control nonconformity.',
                'follow_up' => 'Verify the completed access review.',
            ])
            ->assertRedirect();

        $audit->refresh();
        $this->assertSame(AuditStatus::Reported, $audit->status);
        $this->assertSame('Internal audit completed with one access-control nonconformity.', $audit->report_summary);
    }

    public function test_member_can_view_audits_but_cannot_create_or_record_findings(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);
        $member = User::factory()->create();
        $this->membership($member, $organization, MembershipRole::Member);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/audits', $this->auditPayload($owner))
            ->assertRedirect();

        $audit = Iso27001Audit::query()->firstOrFail();

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/audits')
            ->assertOk();

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get("/iso-27001/audits/{$audit->id}")
            ->assertOk();

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/audits', $this->auditPayload($member))
            ->assertForbidden();

        $item = Iso27001AuditChecklistItem::query()->firstOrFail();

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->put("/iso-27001/audits/{$audit->id}/checklist/{$item->id}", [
                'result' => 'conforming',
            ])
            ->assertForbidden();

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-27001/audits/{$audit->id}/findings", [
                'classification' => 'observation',
                'description' => 'Member should not record this finding.',
            ])
            ->assertForbidden();
    }

    public function test_auditor_can_create_audits_and_other_organizations_cannot_access_them(): void
    {
        [$auditor, $organization] = $this->activateIso27001(MembershipRole::Auditor);

        $this->actingAs($auditor)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/audits', $this->auditPayload($auditor))
            ->assertRedirect();

        $audit = Iso27001Audit::query()->firstOrFail();

        [$otherOwner, $otherOrganization] = $this->activateIso27001(MembershipRole::Owner);

        $this->actingAs($otherOwner)
            ->withSession([CurrentOrganization::SESSION_KEY => $otherOrganization->id])
            ->get("/iso-27001/audits/{$audit->id}")
            ->assertNotFound();

        $this->actingAs($auditor)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/audits')
            ->assertForbidden();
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
            'title' => 'ISMS access and backup audit',
            'scope' => 'ISMS scope, access control and backup operations.',
            'criteria' => 'ISO/IEC 27001 clauses 4 to 10 and applicable Annex A controls.',
            'annex_a_references' => 'A.5.1, A.5.15, A.8.13',
            'soa_reference' => 'SoA 2026',
            'auditor_user_id' => $user->id,
            'responsible_user_id' => $user->id,
            'status' => 'draft',
        ], $overrides);
    }
}
