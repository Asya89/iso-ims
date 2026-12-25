<?php

namespace Tests\Feature;

use App\Enums\Iso22000\HazardControlDecision;
use App\Enums\Iso22000\HazardStatus;
use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Models\Iso22000Hazard;
use App\Models\Iso22000HazardCriterion;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use Database\Seeders\StandardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Iso22000HazardManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StandardSeeder::class);
    }

    public function test_hazard_tables_are_independent_of_registers_and_iso_27001_risks(): void
    {
        $this->assertTrue(Schema::hasTable('iso22000_hazards'));
        $this->assertTrue(Schema::hasTable('iso22000_hazard_criteria'));
        $this->assertTrue(Schema::hasTable('iso22000_hazard_reviews'));
        $this->assertTrue(Schema::hasTable('iso27001_risks'));
        $this->assertFalse(Schema::hasTable('risks'));
        $this->assertFalse(Schema::hasTable('hazards'));
        $this->assertDatabaseCount('iso22000_hazards', 0);
        $this->assertDatabaseCount('iso22000_register_records', 0);
    }

    public function test_hazard_routes_require_the_active_iso_22000_module(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/hazards')
            ->assertForbidden();

        $organization->activateStandard(Standard::query()->where('code', 'ISO_IEC_27001')->firstOrFail());

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/hazards')
            ->assertForbidden();

        $organization->activateStandard(Standard::query()->where('code', 'ISO_22000')->firstOrFail());

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/hazards')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Iso22000/Hazards/Index'));
    }

    public function test_member_can_create_a_draft_without_automatic_ccp_or_oprp_classification(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/hazards', $this->draftPayload($owner, [
                'severity' => 'severe',
                'likelihood' => 'almost_certain',
            ]))
            ->assertRedirect();

        $hazard = Iso22000Hazard::query()->firstOrFail();
        $this->assertSame(HazardStatus::Draft, $hazard->status);
        $this->assertSame(HazardControlDecision::Undecided, $hazard->control_decision);
        $this->assertSame(1, $hazard->reviews()->count());
        $this->assertDatabaseCount('iso27001_risks', 0);
        $this->assertDatabaseCount('iso22000_register_records', 0);
    }

    public function test_submitted_hazards_require_evaluation_and_review_requires_a_justified_decision(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/hazards', $this->draftPayload($owner, ['status' => 'submitted']))
            ->assertSessionHasErrors(['source', 'cause', 'risk_evaluation']);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/hazards', $this->completePayload($owner, [
                'status' => 'submitted',
                'control_decision' => 'undecided',
            ]))
            ->assertRedirect();

        $hazard = Iso22000Hazard::query()->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-22000/hazards/{$hazard->id}/review")
            ->assertSessionHasErrors('control_decision');

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->put("/iso-22000/hazards/{$hazard->id}", $this->completePayload($owner, [
                'control_decision' => 'ccp',
                'decision_justification' => 'Thermal kill step is the last control that can reduce Salmonella to an acceptable level.',
            ]))
            ->assertRedirect();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-22000/hazards/{$hazard->id}/review")
            ->assertRedirect();

        $hazard->refresh();
        $this->assertSame(HazardStatus::Reviewed, $hazard->status);
        $this->assertSame(HazardControlDecision::Ccp, $hazard->control_decision);
        $this->assertGreaterThan(1, $hazard->reviews()->count());
    }

    public function test_review_history_and_configurable_criteria_are_kept(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/hazards/criteria')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Iso22000/Hazards/Criteria'));

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->put('/iso-22000/hazards/criteria', [
                'methodology_name' => 'Ben Labs hazard matrix',
                'methodology_description' => 'Severity and likelihood only. CCP decisions remain manual.',
                'severity_scale' => [
                    ['value' => 'low', 'label' => 'Low'],
                    ['value' => 'high', 'label' => 'High'],
                ],
                'likelihood_scale' => [
                    ['value' => 'rare', 'label' => 'Rare'],
                    ['value' => 'often', 'label' => 'Often'],
                ],
                'evaluation_guidance' => 'Do not auto-classify.',
            ])
            ->assertRedirect();

        $this->assertSame('Ben Labs hazard matrix', Iso22000HazardCriterion::query()->where('organization_id', $organization->id)->value('methodology_name'));

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/hazards', $this->draftPayload($owner))
            ->assertRedirect();

        $hazard = Iso22000Hazard::query()->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->put("/iso-22000/hazards/{$hazard->id}", $this->draftPayload($owner, [
                'hazard_name' => 'Salmonella spp.',
            ]))
            ->assertRedirect();

        $this->assertSame(2, $hazard->fresh()->current_revision);
        $this->assertSame(2, $hazard->reviews()->count());
        $this->assertSame('Hazard updated', $hazard->reviews()->orderByDesc('revision_number')->first()?->change_summary);
    }

    public function test_permissions_and_organization_isolation(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);
        $auditor = User::factory()->create();
        $member = User::factory()->create();
        $this->membership($auditor, $organization, MembershipRole::Auditor);
        $this->membership($member, $organization, MembershipRole::Member);

        $this->actingAs($auditor)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/hazards')
            ->assertOk();

        $this->actingAs($auditor)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/hazards', $this->draftPayload($auditor))
            ->assertForbidden();

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/hazards', $this->draftPayload($member))
            ->assertRedirect();

        $hazard = Iso22000Hazard::query()->firstOrFail();

        [$otherOwner, $otherOrganization] = $this->activateIso22000(MembershipRole::Owner);

        $this->actingAs($otherOwner)
            ->withSession([CurrentOrganization::SESSION_KEY => $otherOrganization->id])
            ->get("/iso-22000/hazards/{$hazard->id}")
            ->assertNotFound();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/risks')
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
    private function draftPayload(User $user, array $overrides = []): array
    {
        return array_merge([
            'process_step' => 'Cooking',
            'product' => 'Ready meal',
            'hazard_type' => 'biological',
            'hazard_name' => 'Salmonella',
            'responsible_user_id' => $user->id,
            'status' => 'draft',
            'control_decision' => 'undecided',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function completePayload(User $user, array $overrides = []): array
    {
        return array_merge($this->draftPayload($user), [
            'source' => 'Raw poultry',
            'cause' => 'Undercooking',
            'severity' => 'severe',
            'likelihood' => 'possible',
            'risk_evaluation' => 'Significant food safety hazard',
            'evaluation_justification' => 'Pathogen can cause severe illness if the cook step fails.',
            'existing_control_measures' => 'Approved supplier and cooking SOP',
            'additional_control_measures' => 'Continuous cook temperature monitoring',
        ], $overrides);
    }
}
