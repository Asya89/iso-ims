<?php

namespace Tests\Feature;

use App\Enums\Iso22000\CapaStatus;
use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Models\Iso22000Audit;
use App\Models\Iso22000AuditFinding;
use App\Models\Iso22000Capa;
use App\Models\Iso22000Hazard;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use Database\Seeders\StandardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Iso22000CapaManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StandardSeeder::class);
    }

    public function test_capa_tables_are_independent_of_iso_27001_and_start_empty(): void
    {
        $this->assertTrue(Schema::hasTable('iso22000_capas'));
        $this->assertTrue(Schema::hasTable('iso22000_capa_reviews'));
        $this->assertTrue(Schema::hasTable('iso27001_capas'));
        $this->assertFalse(Schema::hasTable('capas'));
        $this->assertFalse(Schema::hasTable('capa_records'));
        $this->assertDatabaseCount('iso22000_capas', 0);
        $this->assertDatabaseCount('iso22000_capa_reviews', 0);
        $this->assertDatabaseCount('iso27001_capas', 0);
    }

    public function test_capa_routes_require_the_active_iso_22000_module(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/capa')
            ->assertForbidden();

        $organization->activateStandard(Standard::query()->where('code', 'ISO_IEC_27001')->firstOrFail());

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/capa')
            ->assertForbidden();

        $organization->activateStandard(Standard::query()->where('code', 'ISO_22000')->firstOrFail());

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/capa')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Iso22000/Capa/Index'));
    }

    public function test_owner_can_register_a_draft_and_open_capa_with_history(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/capa', $this->capaPayload($owner, [
                'status' => 'draft',
                'deadline' => null,
            ]))
            ->assertRedirect();

        $capa = Iso22000Capa::query()->firstOrFail();
        $this->assertSame(CapaStatus::Draft, $capa->status);
        $this->assertSame(1, $capa->current_revision);
        $this->assertSame(1, $capa->reviews()->count());
        $this->assertDatabaseCount('iso27001_capas', 0);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->put("/iso-22000/capa/{$capa->id}", $this->capaPayload($owner, [
                'status' => 'open',
                'deadline' => now()->addDays(14)->toDateString(),
            ]))
            ->assertRedirect();

        $capa->refresh();
        $this->assertSame(CapaStatus::Open, $capa->status);
        $this->assertSame(2, $capa->current_revision);
        $this->assertSame(2, $capa->reviews()->count());
    }

    public function test_opening_a_capa_requires_a_deadline_and_overdue_records_are_listed(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/capa', $this->capaPayload($owner, [
                'status' => 'open',
                'deadline' => null,
            ]))
            ->assertSessionHasErrors('deadline');

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/capa', $this->capaPayload($owner, [
                'status' => 'open',
                'deadline' => now()->subDay()->toDateString(),
                'description' => 'Overdue CCP deviation',
            ]))
            ->assertRedirect();

        $capa = Iso22000Capa::query()->firstOrFail();
        $this->assertTrue($capa->isOverdue());

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/capa?overdue=1')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Iso22000/Capa/Index')
                ->has('capas', 1)
                ->where('capas.0.overdue', true)
            );
    }

    public function test_capa_can_link_an_audit_finding_and_hazard_record(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);
        $finding = $this->createFinding($owner, $organization);
        $hazard = $this->createHazard($owner, $organization);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/capa', $this->capaPayload($owner, [
                'source' => 'audit',
                'iso22000_audit_finding_id' => $finding->id,
                'iso22000_hazard_id' => $hazard->id,
                'status' => 'open',
                'deadline' => now()->addDays(10)->toDateString(),
            ]))
            ->assertRedirect();

        $capa = Iso22000Capa::query()->firstOrFail();
        $finding->refresh();

        $this->assertSame($finding->id, $capa->iso22000_audit_finding_id);
        $this->assertSame($hazard->id, $capa->iso22000_hazard_id);
        $this->assertSame($capa->id, $finding->iso22000_capa_id);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/capa/create?finding_id='.$finding->id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Iso22000/Capa/Create')
                ->where('prefill.iso22000_audit_finding_id', $finding->id)
                ->where('prefill.source', 'audit')
            );
    }

    public function test_audit_source_requires_a_finding_and_rejects_another_organizations_finding(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);
        [$otherOwner, $otherOrganization] = $this->activateIso22000(MembershipRole::Owner);
        $foreignFinding = $this->createFinding($otherOwner, $otherOrganization);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/capa', $this->capaPayload($owner, [
                'source' => 'audit',
                'status' => 'open',
                'deadline' => now()->addDays(7)->toDateString(),
            ]))
            ->assertSessionHasErrors('iso22000_audit_finding_id');

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/capa', $this->capaPayload($owner, [
                'source' => 'audit',
                'iso22000_audit_finding_id' => $foreignFinding->id,
                'status' => 'open',
                'deadline' => now()->addDays(7)->toDateString(),
            ]))
            ->assertSessionHasErrors('iso22000_audit_finding_id');

        $this->assertDatabaseCount('iso22000_capas', 0);
    }

    public function test_effectiveness_verification_is_required_before_closure(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/capa', $this->capaPayload($owner, [
                'status' => 'open',
                'deadline' => now()->addDays(7)->toDateString(),
                'root_cause' => 'Monitoring frequency was not followed.',
                'corrective_action_plan' => 'Retrain operators and restore CCP logs.',
                'implementation_evidence' => 'Training attendance and restored CCP logs.',
            ]))
            ->assertRedirect();

        $capa = Iso22000Capa::query()->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-22000/capa/{$capa->id}/close", [
                'closure_notes' => 'Attempted close without verification.',
            ])
            ->assertForbidden();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-22000/capa/{$capa->id}/submit")
            ->assertRedirect();

        $capa->refresh();
        $this->assertSame(CapaStatus::PendingVerification, $capa->status);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-22000/capa/{$capa->id}/close", [
                'closure_notes' => 'Still unverified.',
            ])
            ->assertForbidden();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-22000/capa/{$capa->id}/verify", [
                'effectiveness_verification' => 'CCP logs complete for the following week.',
            ])
            ->assertRedirect();

        $capa->refresh();
        $this->assertNotNull($capa->effectiveness_verified_at);
        $this->assertSame($owner->id, $capa->effectiveness_verified_by);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-22000/capa/{$capa->id}/close", [
                'closure_notes' => 'Effectiveness confirmed.',
            ])
            ->assertRedirect();

        $capa->refresh();
        $this->assertSame(CapaStatus::Closed, $capa->status);
        $this->assertSame($owner->id, $capa->closed_by);
        $this->assertGreaterThanOrEqual(4, $capa->reviews()->count());
    }

    public function test_permissions_cover_create_verify_and_close(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);
        $member = User::factory()->create();
        $auditor = User::factory()->create();
        $this->membership($member, $organization, MembershipRole::Member);
        $this->membership($auditor, $organization, MembershipRole::Auditor);

        $this->actingAs($auditor)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/capa')
            ->assertOk();

        $this->actingAs($auditor)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/capa', $this->capaPayload($auditor, [
                'status' => 'open',
                'deadline' => now()->addDays(7)->toDateString(),
            ]))
            ->assertForbidden();

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/capa', $this->capaPayload($member, [
                'status' => 'open',
                'deadline' => now()->addDays(7)->toDateString(),
                'root_cause' => 'Cause identified.',
                'corrective_action_plan' => 'Corrective plan recorded.',
                'implementation_evidence' => 'Action completed.',
            ]))
            ->assertRedirect();

        $capa = Iso22000Capa::query()->firstOrFail();

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-22000/capa/{$capa->id}/submit")
            ->assertRedirect();

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-22000/capa/{$capa->id}/verify", [
                'effectiveness_verification' => 'Member should not verify.',
            ])
            ->assertForbidden();

        $this->actingAs($auditor)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-22000/capa/{$capa->id}/verify", [
                'effectiveness_verification' => 'Auditor confirmed effectiveness.',
            ])
            ->assertRedirect();

        $this->actingAs($auditor)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-22000/capa/{$capa->id}/close", [
                'closure_notes' => 'Auditor should not close.',
            ])
            ->assertForbidden();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-22000/capa/{$capa->id}/close", [
                'closure_notes' => 'Owner approved closure.',
            ])
            ->assertRedirect();

        $capa->refresh();
        $this->assertSame(CapaStatus::Closed, $capa->status);
    }

    public function test_other_organizations_cannot_access_capa_records(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/capa', $this->capaPayload($owner, [
                'status' => 'open',
                'deadline' => now()->addDays(5)->toDateString(),
            ]))
            ->assertRedirect();

        $capa = Iso22000Capa::query()->firstOrFail();
        [$otherOwner, $otherOrganization] = $this->activateIso22000(MembershipRole::Owner);

        $this->actingAs($otherOwner)
            ->withSession([CurrentOrganization::SESSION_KEY => $otherOrganization->id])
            ->get("/iso-22000/capa/{$capa->id}")
            ->assertNotFound();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/capa')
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
    private function capaPayload(User $user, array $overrides = []): array
    {
        return array_merge([
            'source' => 'ccp_oprp_deviation',
            'description' => 'CCP cook temperature was below the critical limit.',
            'evidence' => 'Cook log for batch 12.',
            'responsible_user_id' => $user->id,
            'status' => 'draft',
        ], $overrides);
    }

    private function createFinding(User $user, Organization $organization): Iso22000AuditFinding
    {
        $this->actingAs($user)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/audits', [
                'title' => 'CCP audit',
                'scope' => 'Cooking CCP',
                'criteria' => 'ISO 22000 and HACCP plan',
                'auditor_user_id' => $user->id,
                'responsible_user_id' => $user->id,
                'status' => 'draft',
            ])
            ->assertRedirect();

        $audit = Iso22000Audit::query()->where('organization_id', $organization->id)->latest('id')->firstOrFail();

        $this->actingAs($user)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-22000/audits/{$audit->id}/findings", [
                'classification' => 'nonconformity',
                'description' => 'CCP monitoring records were incomplete.',
                'evidence' => 'Missing cook log.',
                'responsible_user_id' => $user->id,
            ])
            ->assertRedirect();

        return Iso22000AuditFinding::query()->where('iso22000_audit_id', $audit->id)->firstOrFail();
    }

    private function createHazard(User $user, Organization $organization): Iso22000Hazard
    {
        $this->actingAs($user)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/hazards', [
                'process_step' => 'Cooking',
                'product' => 'Ready meal',
                'hazard_type' => 'biological',
                'hazard_name' => 'Salmonella',
                'responsible_user_id' => $user->id,
                'status' => 'draft',
                'control_decision' => 'undecided',
            ])
            ->assertRedirect();

        return Iso22000Hazard::query()->where('organization_id', $organization->id)->latest('id')->firstOrFail();
    }
}
