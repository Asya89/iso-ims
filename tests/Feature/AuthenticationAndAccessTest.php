<?php

namespace Tests\Feature;

use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Enums\OrganizationStatus;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\User;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationAndAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_register_log_in_and_log_out(): void
    {
        $this->post('/register', [
            'name' => 'Ada Owner',
            'email' => 'ada@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'organization_name' => 'Ada Foods',
        ])->assertRedirect(route('organizations.index'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'ada@example.com']);
        $this->assertDatabaseHas('organizations', ['name' => 'Ada Foods']);
        $this->assertDatabaseHas('organization_memberships', [
            'role' => MembershipRole::Owner->value,
            'status' => MembershipStatus::Active->value,
        ]);

        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();

        $this->post('/login', [
            'email' => 'ada@example.com',
            'password' => 'password',
        ])->assertRedirect(route('organizations.index'));

        $this->assertAuthenticated();
    }

    public function test_invalid_login_is_rejected(): void
    {
        User::factory()->create([
            'email' => 'ada@example.com',
            'password' => 'password',
        ]);

        $this->post('/login', [
            'email' => 'ada@example.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_can_select_only_an_active_membership_organization(): void
    {
        $user = User::factory()->create();
        $allowed = Organization::factory()->create();
        $inactiveMembership = Organization::factory()->create();

        $this->membership($user, $allowed, MembershipRole::Manager, MembershipStatus::Active);
        $this->membership($user, $inactiveMembership, MembershipRole::Admin, MembershipStatus::Inactive);

        $this->actingAs($user)
            ->get('/organizations')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Organizations/Select')
                ->has('organizations', 1)
                ->where('organizations.0.id', $allowed->id)
                ->where('organizations.0.role', MembershipRole::Manager->value)
            );

        $this->actingAs($user)
            ->post(route('organizations.select', $allowed))
            ->assertRedirect(route('dashboard'));

        $this->assertSame($allowed->id, session(CurrentOrganization::SESSION_KEY));

        $this->actingAs($user)
            ->post(route('organizations.select', $inactiveMembership))
            ->assertForbidden();
    }

    public function test_users_cannot_view_another_organizations_data(): void
    {
        $user = User::factory()->create();
        $ownOrganization = Organization::factory()->create();
        $otherOrganization = Organization::factory()->create();

        $this->membership($user, $ownOrganization, MembershipRole::Member, MembershipStatus::Active);

        $this->actingAs($user)
            ->get(route('organizations.show', $ownOrganization))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Organizations/Show')
                ->where('organization.id', $ownOrganization->id)
            );

        $this->actingAs($user)
            ->get(route('organizations.show', $otherOrganization))
            ->assertForbidden();
    }

    public function test_inactive_organization_is_not_accessible(): void
    {
        $user = User::factory()->create();
        $organization = Organization::factory()->inactive()->create();

        $this->membership($user, $organization, MembershipRole::Owner, MembershipStatus::Active);

        $this->actingAs($user)
            ->get(route('organizations.show', $organization))
            ->assertForbidden();
    }

    public function test_roles_control_organization_permissions(): void
    {
        $organization = Organization::factory()->create();

        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $manager = User::factory()->create();
        $auditor = User::factory()->create();
        $member = User::factory()->create();

        $this->membership($owner, $organization, MembershipRole::Owner, MembershipStatus::Active);
        $this->membership($admin, $organization, MembershipRole::Admin, MembershipStatus::Active);
        $this->membership($manager, $organization, MembershipRole::Manager, MembershipStatus::Active);
        $this->membership($auditor, $organization, MembershipRole::Auditor, MembershipStatus::Active);
        $this->membership($member, $organization, MembershipRole::Member, MembershipStatus::Active);

        $this->assertTrue($owner->can('update', $organization));
        $this->assertTrue($owner->can('manageMembers', $organization));
        $this->assertTrue($owner->can('audit', $organization));

        $this->assertTrue($admin->can('update', $organization));
        $this->assertTrue($admin->can('manageMembers', $organization));
        $this->assertTrue($admin->can('audit', $organization));

        $this->assertFalse($manager->can('update', $organization));
        $this->assertFalse($manager->can('manageMembers', $organization));
        $this->assertFalse($manager->can('audit', $organization));

        $this->assertTrue($auditor->can('audit', $organization));
        $this->assertFalse($auditor->can('update', $organization));

        $this->assertFalse($member->can('update', $organization));
        $this->assertFalse($member->can('audit', $organization));

        session([CurrentOrganization::SESSION_KEY => $organization->id]);

        $this->actingAs($member)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('role', MembershipRole::Member->value)
                ->where('can.update', false)
                ->where('can.audit', false)
            );
    }

    public function test_dashboard_requires_a_selected_organization(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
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
