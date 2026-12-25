<?php

namespace Tests\Feature;

use App\Enums\Iso27001\RiskStatus;
use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Models\Iso27001Risk;
use App\Models\Iso27001RiskCriterion;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use Database\Seeders\StandardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Iso27001RiskManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StandardSeeder::class);
    }

    public function test_risk_tables_are_independent_of_registers_and_iso_22000_hazards(): void
    {
        $this->assertTrue(Schema::hasTable('iso27001_risks'));
        $this->assertTrue(Schema::hasTable('iso27001_risk_criteria'));
        $this->assertTrue(Schema::hasTable('iso27001_risk_reviews'));
        $this->assertTrue(Schema::hasTable('iso22000_hazards'));
        $this->assertFalse(Schema::hasTable('risks'));
        $this->assertDatabaseCount('iso27001_risks', 0);
        $this->assertDatabaseCount('iso27001_register_records', 0);
    }

    public function test_risk_routes_require_the_active_iso_27001_module(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/risks')
            ->assertForbidden();

        $organization->activateStandard(Standard::query()->where('code', 'ISO_22000')->firstOrFail());

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/risks')
            ->assertForbidden();

        $organization->activateStandard(Standard::query()->where('code', 'ISO_IEC_27001')->firstOrFail());

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/risks')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Iso27001/Risks/Index'));
    }

    public function test_member_can_create_a_draft_risk_with_history(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/risks', $this->draftPayload($owner))
            ->assertRedirect();

        $risk = Iso27001Risk::query()->firstOrFail();
        $this->assertSame(RiskStatus::Draft, $risk->status);
        $this->assertSame(1, $risk->reviews()->count());
        $this->assertDatabaseCount('iso22000_hazards', 0);
        $this->assertDatabaseCount('iso27001_register_records', 0);
    }

    public function test_submitted_risks_require_cia_and_review_requires_treatment_residual_risk_and_annex_a(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/risks', $this->draftPayload($owner, ['status' => 'submitted']))
            ->assertSessionHasErrors(['confidentiality_impact', 'likelihood', 'initial_risk']);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/risks', $this->assessedPayload($owner, ['status' => 'submitted']))
            ->assertRedirect();

        $risk = Iso27001Risk::query()->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-27001/risks/{$risk->id}/review")
            ->assertSessionHasErrors(['treatment_plan', 'residual_risk', 'annex_a_references']);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->put("/iso-27001/risks/{$risk->id}", $this->assessedPayload($owner, [
                'treatment_plan' => 'Enforce MFA and privileged access reviews.',
                'residual_risk' => '2',
                'annex_a_references' => 'A.5.15, A.8.2, A.8.5',
                'soa_reference' => 'SoA-2026 A.8.5 applicable',
            ]))
            ->assertRedirect();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-27001/risks/{$risk->id}/review")
            ->assertRedirect();

        $risk->refresh();
        $this->assertSame(RiskStatus::Reviewed, $risk->status);
        $this->assertSame('A.5.15, A.8.2, A.8.5', $risk->annex_a_references);
        $this->assertGreaterThan(1, $risk->reviews()->count());
    }

    public function test_review_history_and_configurable_criteria_are_kept(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/risks/criteria')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Iso27001/Risks/Criteria'));

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->put('/iso-27001/risks/criteria', [
                'methodology_name' => 'Ben Labs ISMS matrix',
                'methodology_description' => 'Likelihood and consequence for information security risk.',
                'likelihood_scale' => [
                    ['value' => '1', 'label' => 'Low'],
                    ['value' => '2', 'label' => 'High'],
                ],
                'consequence_scale' => [
                    ['value' => '1', 'label' => 'Low'],
                    ['value' => '2', 'label' => 'High'],
                ],
                'cia_scale' => [
                    ['value' => 'low', 'label' => 'Low'],
                    ['value' => 'high', 'label' => 'High'],
                ],
                'acceptance_criteria' => 'Residual risk of 2 or below is acceptable.',
            ])
            ->assertRedirect();

        $this->assertSame('Ben Labs ISMS matrix', Iso27001RiskCriterion::query()->where('organization_id', $organization->id)->value('methodology_name'));

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/risks', $this->draftPayload($owner))
            ->assertRedirect();

        $risk = Iso27001Risk::query()->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->put("/iso-27001/risks/{$risk->id}", $this->draftPayload($owner, [
                'threat' => 'Credential stuffing against the customer portal',
            ]))
            ->assertRedirect();

        $this->assertSame(2, $risk->fresh()->current_revision);
        $this->assertSame(2, $risk->reviews()->count());
    }

    public function test_permissions_and_organization_isolation(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);
        $auditor = User::factory()->create();
        $member = User::factory()->create();
        $this->membership($auditor, $organization, MembershipRole::Auditor);
        $this->membership($member, $organization, MembershipRole::Member);

        $this->actingAs($auditor)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/risks')
            ->assertOk();

        $this->actingAs($auditor)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/risks', $this->draftPayload($auditor))
            ->assertForbidden();

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/risks', $this->draftPayload($member))
            ->assertRedirect();

        $risk = Iso27001Risk::query()->firstOrFail();

        [$otherOwner, $otherOrganization] = $this->activateIso27001(MembershipRole::Owner);

        $this->actingAs($otherOwner)
            ->withSession([CurrentOrganization::SESSION_KEY => $otherOrganization->id])
            ->get("/iso-27001/risks/{$risk->id}")
            ->assertNotFound();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/hazards')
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
    private function draftPayload(User $user, array $overrides = []): array
    {
        return array_merge([
            'asset_name' => 'Customer database',
            'asset_owner' => 'IT Manager',
            'threat' => 'Unauthorized access',
            'vulnerability' => 'Shared administrator password',
            'risk_owner_id' => $user->id,
            'status' => 'draft',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function assessedPayload(User $user, array $overrides = []): array
    {
        return array_merge($this->draftPayload($user), [
            'confidentiality_impact' => 'high',
            'integrity_impact' => 'high',
            'availability_impact' => 'medium',
            'likelihood' => '3',
            'consequence' => '4',
            'existing_controls' => 'Password policy and VPN',
            'initial_risk' => '12',
        ], $overrides);
    }
}
