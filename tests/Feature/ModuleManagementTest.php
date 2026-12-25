<?php

namespace Tests\Feature;

use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Enums\StandardActivationStatus;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\OrganizationStandard;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use Database\Seeders\StandardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StandardSeeder::class);
    }

    public function test_available_standards_are_listed_for_the_current_organization(): void
    {
        [$user, $organization] = $this->member(MembershipRole::Owner);

        $this->actingAs($user)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/modules')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Modules/Index')
                ->has('standards', 2)
                ->where('standards.0.name', 'ISO 22000')
                ->where('standards.1.name', 'ISO/IEC 27001')
                ->where('can.manage', true)
            );
    }

    public function test_owner_and_admin_can_activate_and_deactivate_modules(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);
        $admin = User::factory()->create();
        $this->membership($admin, $organization, MembershipRole::Admin);
        $iso22000 = Standard::query()->where('code', 'ISO_22000')->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post(route('modules.activate', $iso22000))
            ->assertRedirect(route('modules.index'));

        $this->assertDatabaseHas('organization_standards', [
            'organization_id' => $organization->id,
            'standard_id' => $iso22000->id,
            'status' => StandardActivationStatus::Active->value,
        ]);

        $this->actingAs($admin)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post(route('modules.deactivate', $iso22000))
            ->assertRedirect(route('modules.index'));

        $this->assertDatabaseHas('organization_standards', [
            'organization_id' => $organization->id,
            'standard_id' => $iso22000->id,
            'status' => StandardActivationStatus::Inactive->value,
        ]);
    }

    public function test_managers_auditors_and_members_cannot_change_modules(): void
    {
        [, $organization] = $this->member(MembershipRole::Owner);
        $iso22000 = Standard::query()->where('code', 'ISO_22000')->firstOrFail();

        foreach ([MembershipRole::Manager, MembershipRole::Auditor, MembershipRole::Member] as $role) {
            $user = User::factory()->create();
            $this->membership($user, $organization, $role);

            $this->actingAs($user)
                ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
                ->get('/modules')
                ->assertOk()
                ->assertInertia(fn ($page) => $page->where('can.manage', false));

            $this->actingAs($user)
                ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
                ->post(route('modules.activate', $iso22000))
                ->assertForbidden();

            $this->actingAs($user)
                ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
                ->post(route('modules.deactivate', $iso22000))
                ->assertForbidden();
        }

        $this->assertDatabaseMissing('organization_standards', [
            'organization_id' => $organization->id,
            'standard_id' => $iso22000->id,
        ]);
    }

    public function test_members_can_view_active_modules_but_not_inactive_modules(): void
    {
        [$user, $organization] = $this->member(MembershipRole::Member);
        $iso22000 = Standard::query()->where('code', 'ISO_22000')->firstOrFail();
        $iso27001 = Standard::query()->where('code', 'ISO_IEC_27001')->firstOrFail();

        $organization->activateStandard($iso22000);

        $this->actingAs($user)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get(route('modules.show', $iso22000))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Modules/Show')
                ->where('standard.code', 'ISO_22000')
            );

        $this->actingAs($user)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get(route('modules.show', $iso27001))
            ->assertForbidden();
    }

    public function test_deactivation_preserves_the_organization_standard_record(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);
        $iso22000 = Standard::query()->where('code', 'ISO_22000')->firstOrFail();

        $activation = $organization->activateStandard($iso22000);
        $activatedAt = $activation->activated_at;

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post(route('modules.deactivate', $iso22000))
            ->assertRedirect(route('modules.index'));

        $this->assertDatabaseHas('organization_standards', [
            'id' => $activation->id,
            'organization_id' => $organization->id,
            'standard_id' => $iso22000->id,
            'status' => StandardActivationStatus::Inactive->value,
        ]);

        $this->assertSame(
            $activatedAt?->toDateTimeString(),
            OrganizationStandard::query()->find($activation->id)?->activated_at?->toDateTimeString(),
        );

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get(route('modules.show', $iso22000))
            ->assertForbidden();
    }

    public function test_module_activation_is_isolated_between_organizations(): void
    {
        [$ownerA, $organizationA] = $this->member(MembershipRole::Owner);
        [$ownerB, $organizationB] = $this->member(MembershipRole::Owner);
        $iso22000 = Standard::query()->where('code', 'ISO_22000')->firstOrFail();

        $this->actingAs($ownerA)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationA->id])
            ->post(route('modules.activate', $iso22000))
            ->assertRedirect(route('modules.index'));

        $this->assertTrue($organizationA->fresh()->hasActiveStandard($iso22000));
        $this->assertFalse($organizationB->fresh()->hasActiveStandard($iso22000));

        $this->actingAs($ownerB)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
            ->get(route('modules.show', $iso22000))
            ->assertForbidden();

        $this->actingAs($ownerB)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
            ->get('/modules')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('organization.id', $organizationB->id)
                ->where('standards.0.status', 'inactive')
            );

        $this->actingAs($ownerA)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationA->id])
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('auth.modules', 1)
                ->where('auth.modules.0.code', 'ISO_22000')
            );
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
}
