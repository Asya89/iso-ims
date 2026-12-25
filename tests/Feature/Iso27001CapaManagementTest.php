<?php

namespace Tests\Feature;

use App\Enums\Iso27001\CapaStatus;
use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Models\Iso27001Audit;
use App\Models\Iso27001AuditFinding;
use App\Models\Iso27001Capa;
use App\Models\Iso27001Risk;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use Database\Seeders\StandardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Iso27001CapaManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StandardSeeder::class);
    }

    public function test_capa_tables_are_independent_of_iso_22000_and_start_empty(): void
    {
        $this->assertTrue(Schema::hasTable('iso27001_capas'));
        $this->assertTrue(Schema::hasTable('iso27001_capa_reviews'));
        $this->assertTrue(Schema::hasTable('iso22000_capas'));
        $this->assertFalse(Schema::hasTable('capas'));
        $this->assertDatabaseCount('iso27001_capas', 0);
        $this->assertDatabaseCount('iso27001_capa_reviews', 0);
        $this->assertDatabaseCount('iso22000_capas', 0);
    }

    public function test_capa_routes_require_the_active_iso_27001_module(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/capa')
            ->assertForbidden();

        $organization->activateStandard(Standard::query()->where('code', 'ISO_22000')->firstOrFail());

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/capa')
            ->assertForbidden();

        $organization->activateStandard(Standard::query()->where('code', 'ISO_IEC_27001')->firstOrFail());

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/capa')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Iso27001/Capa/Index'));
    }

    public function test_owner_can_register_a_draft_and_open_capa_with_history(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/capa', $this->capaPayload($owner, [
                'status' => 'draft',
                'deadline' => null,
            ]))
            ->assertRedirect();

        $capa = Iso27001Capa::query()->firstOrFail();
        $this->assertSame(CapaStatus::Draft, $capa->status);
        $this->assertSame(1, $capa->current_revision);
        $this->assertSame(1, $capa->reviews()->count());
        $this->assertDatabaseCount('iso22000_capas', 0);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->put("/iso-27001/capa/{$capa->id}", $this->capaPayload($owner, [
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
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/capa', $this->capaPayload($owner, [
                'status' => 'open',
                'deadline' => null,
            ]))
            ->assertSessionHasErrors('deadline');

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/capa', $this->capaPayload($owner, [
                'status' => 'open',
                'deadline' => now()->subDay()->toDateString(),
                'description' => 'Overdue access-control failure',
            ]))
            ->assertRedirect();

        $capa = Iso27001Capa::query()->firstOrFail();
        $this->assertTrue($capa->isOverdue());

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/capa?overdue=1')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Iso27001/Capa/Index')
                ->has('capas', 1)
                ->where('capas.0.overdue', true)
            );
    }

    public function test_capa_can_link_an_audit_finding_and_risk_record(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);
        $finding = $this->createFinding($owner, $organization);
        $risk = $this->createRisk($owner, $organization);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/capa', $this->capaPayload($owner, [
                'source' => 'audit',
                'iso27001_audit_finding_id' => $finding->id,
                'iso27001_risk_id' => $risk->id,
                'status' => 'open',
                'deadline' => now()->addDays(10)->toDateString(),
            ]))
            ->assertRedirect();

        $capa = Iso27001Capa::query()->firstOrFail();
        $finding->refresh();

        $this->assertSame($finding->id, $capa->iso27001_audit_finding_id);
        $this->assertSame($risk->id, $capa->iso27001_risk_id);
        $this->assertSame($capa->id, $finding->iso27001_capa_id);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/capa/create?finding_id='.$finding->id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Iso27001/Capa/Create')
                ->where('prefill.iso27001_audit_finding_id', $finding->id)
                ->where('prefill.source', 'audit')
            );
    }

    public function test_audit_source_requires_a_finding_and_rejects_another_organizations_finding(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);
        [$otherOwner, $otherOrganization] = $this->activateIso27001(MembershipRole::Owner);
        $foreignFinding = $this->createFinding($otherOwner, $otherOrganization);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/capa', $this->capaPayload($owner, [
                'source' => 'audit',
                'status' => 'open',
                'deadline' => now()->addDays(7)->toDateString(),
            ]))
            ->assertSessionHasErrors('iso27001_audit_finding_id');

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/capa', $this->capaPayload($owner, [
                'source' => 'audit',
                'iso27001_audit_finding_id' => $foreignFinding->id,
                'status' => 'open',
                'deadline' => now()->addDays(7)->toDateString(),
            ]))
            ->assertSessionHasErrors('iso27001_audit_finding_id');

        $this->assertDatabaseCount('iso27001_capas', 0);
    }

    public function test_effectiveness_verification_is_required_before_closure(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/capa', $this->capaPayload($owner, [
                'status' => 'open',
                'deadline' => now()->addDays(7)->toDateString(),
                'root_cause' => 'Privileged access reviews were not scheduled.',
                'corrective_action_plan' => 'Schedule quarterly reviews and retain evidence.',
                'implementation_evidence' => 'Completed access review records.',
            ]))
            ->assertRedirect();

        $capa = Iso27001Capa::query()->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-27001/capa/{$capa->id}/close", [
                'closure_notes' => 'Attempted close without verification.',
            ])
            ->assertForbidden();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-27001/capa/{$capa->id}/submit")
            ->assertRedirect();

        $capa->refresh();
        $this->assertSame(CapaStatus::PendingVerification, $capa->status);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-27001/capa/{$capa->id}/close", [
                'closure_notes' => 'Still unverified.',
            ])
            ->assertForbidden();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-27001/capa/{$capa->id}/verify", [
                'effectiveness_verification' => 'Access reviews completed for the next quarter.',
            ])
            ->assertRedirect();

        $capa->refresh();
        $this->assertNotNull($capa->effectiveness_verified_at);
        $this->assertSame($owner->id, $capa->effectiveness_verified_by);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-27001/capa/{$capa->id}/close", [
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
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);
        $member = User::factory()->create();
        $auditor = User::factory()->create();
        $this->membership($member, $organization, MembershipRole::Member);
        $this->membership($auditor, $organization, MembershipRole::Auditor);

        $this->actingAs($auditor)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/capa')
            ->assertOk();

        $this->actingAs($auditor)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/capa', $this->capaPayload($auditor, [
                'status' => 'open',
                'deadline' => now()->addDays(7)->toDateString(),
            ]))
            ->assertForbidden();

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/capa', $this->capaPayload($member, [
                'status' => 'open',
                'deadline' => now()->addDays(7)->toDateString(),
                'root_cause' => 'Cause identified.',
                'corrective_action_plan' => 'Corrective plan recorded.',
                'implementation_evidence' => 'Action completed.',
            ]))
            ->assertRedirect();

        $capa = Iso27001Capa::query()->firstOrFail();

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-27001/capa/{$capa->id}/submit")
            ->assertRedirect();

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-27001/capa/{$capa->id}/verify", [
                'effectiveness_verification' => 'Member should not verify.',
            ])
            ->assertForbidden();

        $this->actingAs($auditor)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-27001/capa/{$capa->id}/verify", [
                'effectiveness_verification' => 'Auditor confirmed effectiveness.',
            ])
            ->assertRedirect();

        $this->actingAs($auditor)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-27001/capa/{$capa->id}/close", [
                'closure_notes' => 'Auditor should not close.',
            ])
            ->assertForbidden();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-27001/capa/{$capa->id}/close", [
                'closure_notes' => 'Owner approved closure.',
            ])
            ->assertRedirect();

        $capa->refresh();
        $this->assertSame(CapaStatus::Closed, $capa->status);
    }

    public function test_other_organizations_cannot_access_capa_records(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/capa', $this->capaPayload($owner, [
                'status' => 'open',
                'deadline' => now()->addDays(5)->toDateString(),
            ]))
            ->assertRedirect();

        $capa = Iso27001Capa::query()->firstOrFail();
        [$otherOwner, $otherOrganization] = $this->activateIso27001(MembershipRole::Owner);

        $this->actingAs($otherOwner)
            ->withSession([CurrentOrganization::SESSION_KEY => $otherOrganization->id])
            ->get("/iso-27001/capa/{$capa->id}")
            ->assertNotFound();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/capa')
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
    private function capaPayload(User $user, array $overrides = []): array
    {
        return array_merge([
            'source' => 'control_failure',
            'description' => 'Privileged access review was not performed.',
            'evidence' => 'Missing access review records.',
            'responsible_user_id' => $user->id,
            'status' => 'draft',
        ], $overrides);
    }

    private function createFinding(User $user, Organization $organization): Iso27001AuditFinding
    {
        $this->actingAs($user)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/audits', [
                'title' => 'Access control audit',
                'scope' => 'Identity and access management',
                'criteria' => 'ISO/IEC 27001 and Annex A',
                'auditor_user_id' => $user->id,
                'responsible_user_id' => $user->id,
                'status' => 'draft',
            ])
            ->assertRedirect();

        $audit = Iso27001Audit::query()->where('organization_id', $organization->id)->latest('id')->firstOrFail();

        $this->actingAs($user)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-27001/audits/{$audit->id}/findings", [
                'classification' => 'nonconformity',
                'description' => 'Privileged access review was not performed.',
                'evidence' => 'Missing access review records.',
                'annex_a_reference' => 'A.5.15',
                'soa_reference' => 'SoA A.5.15',
                'responsible_user_id' => $user->id,
            ])
            ->assertRedirect();

        return Iso27001AuditFinding::query()->where('iso27001_audit_id', $audit->id)->firstOrFail();
    }

    private function createRisk(User $user, Organization $organization): Iso27001Risk
    {
        $this->actingAs($user)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/risks', [
                'asset_name' => 'Customer database',
                'asset_owner' => 'IT Manager',
                'threat' => 'Unauthorized access',
                'vulnerability' => 'Shared administrator password',
                'risk_owner_id' => $user->id,
                'status' => 'draft',
            ])
            ->assertRedirect();

        return Iso27001Risk::query()->where('organization_id', $organization->id)->latest('id')->firstOrFail();
    }
}
