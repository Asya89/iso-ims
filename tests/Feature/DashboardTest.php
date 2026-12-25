<?php

namespace Tests\Feature;

use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Enums\StandardActivationStatus;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use Database\Seeders\StandardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StandardSeeder::class);
    }

    public function test_dashboard_shows_real_organization_statistics_and_active_modules(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $inactiveMember = User::factory()->create();
        $organization = Organization::factory()->create(['name' => 'Northwind Foods']);
        $otherOrganization = Organization::factory()->create();

        $this->membership($owner, $organization, MembershipRole::Owner, MembershipStatus::Active);
        $this->membership($member, $organization, MembershipRole::Member, MembershipStatus::Active);
        $this->membership($inactiveMember, $organization, MembershipRole::Member, MembershipStatus::Inactive);
        $this->membership(User::factory()->create(), $otherOrganization, MembershipRole::Owner, MembershipStatus::Active);

        $iso22000 = Standard::query()->where('code', 'ISO_22000')->firstOrFail();
        $iso27001 = Standard::query()->where('code', 'ISO_IEC_27001')->firstOrFail();

        $organization->activateStandard($iso22000);
        $organization->standards()->attach($iso27001->id, [
            'status' => StandardActivationStatus::Inactive->value,
            'activated_at' => now(),
        ]);
        $otherOrganization->activateStandard($iso27001);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->where('organization.name', 'Northwind Foods')
                ->where('stats.members', 2)
                ->where('stats.activeModules', 1)
                ->has('standards', 1)
                ->where('standards.0.code', 'ISO_22000')
                ->has('auth.modules', 1)
                ->where('auth.modules.0.code', 'ISO_22000')
                ->where('can.manageModules', true)
                ->where('can.settings', true)
                ->where('can.audit', true)
            );
    }

    public function test_dashboard_data_is_isolated_to_the_selected_organization(): void
    {
        $user = User::factory()->create();
        $firstOrganization = Organization::factory()->create(['name' => 'First Org']);
        $secondOrganization = Organization::factory()->create(['name' => 'Second Org']);
        $iso22000 = Standard::query()->where('code', 'ISO_22000')->firstOrFail();

        $this->membership($user, $firstOrganization, MembershipRole::Owner, MembershipStatus::Active);
        $this->membership($user, $secondOrganization, MembershipRole::Member, MembershipStatus::Active);
        $this->membership(User::factory()->create(), $firstOrganization, MembershipRole::Admin, MembershipStatus::Active);

        $firstOrganization->activateStandard($iso22000);

        $this->actingAs($user)
            ->withSession([CurrentOrganization::SESSION_KEY => $secondOrganization->id])
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('organization.name', 'Second Org')
                ->where('stats.members', 1)
                ->where('stats.activeModules', 0)
                ->has('standards', 0)
                ->has('auth.modules', 0)
                ->where('role', MembershipRole::Member->value)
                ->where('can.manageModules', false)
                ->where('can.settings', false)
                ->where('can.audit', false)
            );
    }

    public function test_dashboard_requires_authentication_and_an_active_organization(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));

        $user = User::factory()->create();
        $organization = Organization::factory()->create();
        $this->membership($user, $organization, MembershipRole::Member, MembershipStatus::Active);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('organizations.index'));
    }

    public function test_workspace_pages_enforce_role_authorization(): void
    {
        $organization = Organization::factory()->create();
        $owner = User::factory()->create();
        $auditor = User::factory()->create();
        $member = User::factory()->create();

        $this->membership($owner, $organization, MembershipRole::Owner, MembershipStatus::Active);
        $this->membership($auditor, $organization, MembershipRole::Auditor, MembershipStatus::Active);
        $this->membership($member, $organization, MembershipRole::Member, MembershipStatus::Active);

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/documents')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Documents/Index'));

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/tasks')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Tasks/Index'));

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/audits')
            ->assertForbidden();

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/settings')
            ->assertForbidden();

        $this->actingAs($auditor)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/audits')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Audits'));

        $this->actingAs($auditor)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/settings')
            ->assertForbidden();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/settings')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Settings'));
    }

    public function test_workspace_pages_require_a_selected_organization(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/documents')
            ->assertRedirect(route('organizations.index'));
    }

    private function membership(
        User $user,
        Organization $organization,
        MembershipRole $role,
        MembershipStatus $status,
    ): void {
        OrganizationMembership::query()->create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'role' => $role,
            'status' => $status,
        ]);
    }
}
