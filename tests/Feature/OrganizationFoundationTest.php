<?php

namespace Tests\Feature;

use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Enums\OrganizationStatus;
use App\Enums\StandardActivationStatus;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\OrganizationStandard;
use App\Models\Standard;
use App\Models\User;
use Database\Seeders\StandardSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_organization_can_be_created(): void
    {
        $organization = Organization::factory()->create([
            'name' => 'Acme Foods',
            'slug' => 'acme-foods',
            'status' => OrganizationStatus::Active,
        ]);

        $this->assertDatabaseHas('organizations', [
            'id' => $organization->id,
            'name' => 'Acme Foods',
            'slug' => 'acme-foods',
            'status' => OrganizationStatus::Active->value,
        ]);
    }

    public function test_a_user_can_belong_to_multiple_organizations_with_different_roles(): void
    {
        $user = User::factory()->create();
        $firstOrganization = Organization::factory()->create();
        $secondOrganization = Organization::factory()->create();

        OrganizationMembership::query()->create([
            'organization_id' => $firstOrganization->id,
            'user_id' => $user->id,
            'role' => MembershipRole::Owner,
            'status' => MembershipStatus::Active,
        ]);

        OrganizationMembership::query()->create([
            'organization_id' => $secondOrganization->id,
            'user_id' => $user->id,
            'role' => MembershipRole::Auditor,
            'status' => MembershipStatus::Active,
        ]);

        $user->refresh();

        $this->assertCount(2, $user->organizations);
        $this->assertTrue($user->organizations->contains($firstOrganization));
        $this->assertTrue($user->organizations->contains($secondOrganization));
        $this->assertSame(
            MembershipRole::Owner->value,
            $user->organizations->firstWhere('id', $firstOrganization->id)?->pivot->role,
        );
        $this->assertSame(
            MembershipRole::Auditor->value,
            $user->organizations->firstWhere('id', $secondOrganization->id)?->pivot->role,
        );
        $this->assertTrue($firstOrganization->users->contains($user));
        $this->assertTrue($secondOrganization->users->contains($user));
    }

    public function test_an_organization_can_activate_both_iso_standards(): void
    {
        $this->seed(StandardSeeder::class);

        $organization = Organization::factory()->create();
        $iso22000 = Standard::query()->where('code', 'ISO_22000')->firstOrFail();
        $iso27001 = Standard::query()->where('code', 'ISO_IEC_27001')->firstOrFail();

        $organization->standards()->attach($iso22000->id, [
            'status' => StandardActivationStatus::Active->value,
            'activated_at' => now(),
        ]);
        $organization->standards()->attach($iso27001->id, [
            'status' => StandardActivationStatus::Active->value,
            'activated_at' => now(),
        ]);

        $organization->refresh();

        $this->assertCount(2, $organization->standards);
        $this->assertCount(2, $organization->activeStandards);
        $this->assertTrue($iso22000->organizations->contains($organization));
        $this->assertTrue($iso27001->organizations->contains($organization));
        $this->assertDatabaseHas('organization_standards', [
            'organization_id' => $organization->id,
            'standard_id' => $iso22000->id,
            'status' => StandardActivationStatus::Active->value,
        ]);
        $this->assertDatabaseHas('organization_standards', [
            'organization_id' => $organization->id,
            'standard_id' => $iso27001->id,
            'status' => StandardActivationStatus::Active->value,
        ]);
    }

    public function test_duplicate_standard_activation_is_prevented(): void
    {
        $organization = Organization::factory()->create();
        $standard = Standard::factory()->create();

        OrganizationStandard::query()->create([
            'organization_id' => $organization->id,
            'standard_id' => $standard->id,
            'status' => StandardActivationStatus::Active,
            'activated_at' => now(),
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        OrganizationStandard::query()->create([
            'organization_id' => $organization->id,
            'standard_id' => $standard->id,
            'status' => StandardActivationStatus::Active,
            'activated_at' => now(),
        ]);
    }

    public function test_organization_and_standard_relationships_work_correctly(): void
    {
        $organization = Organization::factory()->create();
        $activeStandard = Standard::factory()->create();
        $inactiveStandard = Standard::factory()->create();
        $user = User::factory()->create();

        $organization->users()->attach($user->id, [
            'role' => MembershipRole::Manager->value,
            'status' => MembershipStatus::Active->value,
        ]);

        $organization->standards()->attach($activeStandard->id, [
            'status' => StandardActivationStatus::Active->value,
            'activated_at' => now(),
        ]);
        $organization->standards()->attach($inactiveStandard->id, [
            'status' => StandardActivationStatus::Inactive->value,
            'activated_at' => now(),
        ]);

        $organization->refresh();
        $activeStandard->refresh();

        $this->assertTrue($organization->users->contains($user));
        $this->assertTrue($user->organizations->contains($organization));
        $this->assertCount(2, $organization->standards);
        $this->assertCount(1, $organization->activeStandards);
        $this->assertTrue($organization->activeStandards->contains($activeStandard));
        $this->assertFalse($organization->activeStandards->contains($inactiveStandard));
        $this->assertTrue($activeStandard->organizations->contains($organization));
    }
}
