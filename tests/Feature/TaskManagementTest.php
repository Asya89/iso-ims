<?php

namespace Tests\Feature;

use App\Enums\AppNotificationType;
use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskRecurrenceFrequency;
use App\Enums\TaskStatus;
use App\Models\AppNotification;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Standard;
use App\Models\Task;
use App\Models\User;
use App\Support\CurrentOrganization;
use Database\Seeders\StandardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TaskManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StandardSeeder::class);
        Mail::fake();
    }

    public function test_manager_can_create_assign_edit_and_complete_a_task(): void
    {
        [$manager, $organization, $iso22000] = $this->memberWithModule(MembershipRole::Manager);
        $assignee = User::factory()->create();
        $this->membership($assignee, $organization, MembershipRole::Member);

        $this->actingAs($manager)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/tasks', $this->payload($assignee, $iso22000, [
                'title' => 'Review CCP log',
            ]))
            ->assertRedirect();

        $task = Task::query()->firstOrFail();

        $this->assertSame($organization->id, $task->organization_id);
        $this->assertSame($assignee->id, $task->responsible_user_id);
        $this->assertSame(TaskStatus::Pending, $task->status);
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $assignee->id,
            'task_id' => $task->id,
            'type' => AppNotificationType::Assignment->value,
        ]);

        $this->actingAs($manager)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->put(route('tasks.update', $task), $this->payload($assignee, $iso22000, [
                'title' => 'Review CCP log again',
                'status' => TaskStatus::InProgress->value,
                'priority' => TaskPriority::High->value,
            ]))
            ->assertRedirect(route('tasks.show', $task));

        $this->assertSame('Review CCP log again', $task->fresh()->title);
        $this->assertSame(TaskStatus::InProgress, $task->fresh()->status);

        $this->actingAs($manager)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post(route('tasks.complete', $task))
            ->assertRedirect(route('tasks.show', $task));

        $this->assertSame(TaskStatus::Completed, $task->fresh()->status);
        $this->assertNotNull($task->fresh()->completed_at);
        Mail::assertNothingSent();
    }

    public function test_completing_a_recurring_task_creates_the_next_occurrence(): void
    {
        [$owner, $organization, $iso22000] = $this->memberWithModule(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/tasks', $this->payload($owner, $iso22000, [
                'title' => 'Weekly hygiene check',
                'due_date' => now()->addWeek()->toDateString(),
                'is_recurring' => true,
                'recurrence_frequency' => TaskRecurrenceFrequency::Weekly->value,
                'recurrence_interval' => 1,
            ]))
            ->assertRedirect();

        $task = Task::query()->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post(route('tasks.complete', $task))
            ->assertRedirect();

        $this->assertSame(2, Task::query()->count());
        $next = Task::query()->where('id', '!=', $task->id)->firstOrFail();

        $this->assertSame(TaskStatus::Completed, $task->fresh()->status);
        $this->assertSame(TaskStatus::Pending, $next->status);
        $this->assertTrue($next->is_recurring);
        $this->assertSame($task->id, $next->parent_task_id);
        $this->assertSame($task->due_date->copy()->addWeek()->toDateString(), $next->due_date->toDateString());
    }

    public function test_upcoming_and_overdue_notifications_are_created_without_email(): void
    {
        [$owner, $organization, $iso22000] = $this->memberWithModule(MembershipRole::Owner);

        $upcoming = $this->createTask($owner, $organization, $iso22000, [
            'title' => 'Upcoming calibration',
            'due_date' => now()->addDays(3)->toDateString(),
        ]);
        $overdue = $this->createTask($owner, $organization, $iso22000, [
            'title' => 'Overdue verification',
            'start_date' => now()->subDays(3)->toDateString(),
            'due_date' => now()->subDay()->toDateString(),
        ]);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/tasks?view=overdue')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Tasks/Index')
                ->has('tasks', 1)
                ->where('tasks.0.id', $overdue->id)
                ->where('tasks.0.status', TaskStatus::Overdue->value)
            );

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/tasks?view=upcoming')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('tasks', 1)
                ->where('tasks.0.id', $upcoming->id)
            );

        $this->assertDatabaseHas('app_notifications', [
            'task_id' => $upcoming->id,
            'user_id' => $owner->id,
            'type' => AppNotificationType::UpcomingDeadline->value,
        ]);
        $this->assertDatabaseHas('app_notifications', [
            'task_id' => $overdue->id,
            'user_id' => $owner->id,
            'type' => AppNotificationType::Overdue->value,
        ]);
        $this->assertSame(1, AppNotification::query()->where('task_id', $overdue->id)->where('type', AppNotificationType::Overdue)->count());

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/notifications')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Notifications/Index'));

        Mail::assertNothingSent();
    }

    public function test_auditors_can_view_tasks_but_cannot_create_or_complete_them(): void
    {
        [$owner, $organization, $iso22000] = $this->memberWithModule(MembershipRole::Owner);
        $auditor = User::factory()->create();
        $this->membership($auditor, $organization, MembershipRole::Auditor);
        $task = $this->createTask($owner, $organization, $iso22000);

        $this->actingAs($auditor)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/tasks')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Tasks/Index')
                ->where('can.create', false)
                ->has('tasks', 1)
            );

        $this->actingAs($auditor)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get(route('tasks.create'))
            ->assertForbidden();

        $this->actingAs($auditor)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post(route('tasks.complete', $task))
            ->assertForbidden();
    }

    public function test_members_can_create_tasks_for_themselves_and_complete_assigned_work(): void
    {
        [$owner, $organization, $iso22000] = $this->memberWithModule(MembershipRole::Owner);
        $member = User::factory()->create();
        $this->membership($member, $organization, MembershipRole::Member);

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/tasks', $this->payload($owner, $iso22000, [
                'title' => 'Member follow-up',
                'responsible_user_id' => $owner->id,
            ]))
            ->assertRedirect();

        $created = Task::query()->where('title', 'Member follow-up')->firstOrFail();
        $this->assertSame($member->id, $created->responsible_user_id);

        $assigned = $this->createTask($owner, $organization, $iso22000, [
            'title' => 'Assigned to member',
            'responsible_user_id' => $member->id,
        ]);

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post(route('tasks.complete', $assigned))
            ->assertRedirect(route('tasks.show', $assigned));

        $this->assertSame(TaskStatus::Completed, $assigned->fresh()->status);
    }

    public function test_tasks_require_an_active_iso_module(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);
        $iso22000 = Standard::query()->where('code', 'ISO_22000')->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/tasks/create')
            ->assertForbidden();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/tasks', $this->payload($owner, $iso22000))
            ->assertSessionHasErrors('standard_id');

        $organization->activateStandard($iso22000);
        $task = $this->createTask($owner, $organization, $iso22000);
        $organization->deactivateStandard($iso22000);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get(route('tasks.show', $task))
            ->assertForbidden();
    }

    public function test_tasks_are_isolated_between_organizations(): void
    {
        [$ownerA, $organizationA, $iso22000] = $this->memberWithModule(MembershipRole::Owner);
        [$ownerB, $organizationB] = $this->memberWithModule(MembershipRole::Owner);
        $task = $this->createTask($ownerA, $organizationA, $iso22000, ['title' => 'Org A task']);

        $this->actingAs($ownerB)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
            ->get('/tasks')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('tasks', 0));

        $this->actingAs($ownerB)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
            ->get(route('tasks.show', $task))
            ->assertNotFound();

        $this->actingAs($ownerB)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
            ->put(route('tasks.update', $task), $this->payload($ownerB, $iso22000, [
                'status' => TaskStatus::InProgress->value,
            ]))
            ->assertNotFound();

        $notification = AppNotification::query()->where('task_id', $task->id)->firstOrFail();

        $this->actingAs($ownerB)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
            ->post(route('notifications.read', $notification))
            ->assertNotFound();
    }

    public function test_tasks_can_be_filtered_by_standard_status_user_and_date(): void
    {
        [$owner, $organization, $iso22000] = $this->memberWithModule(MembershipRole::Owner);
        $iso27001 = Standard::query()->where('code', 'ISO_IEC_27001')->firstOrFail();
        $organization->activateStandard($iso27001);
        $member = User::factory()->create();
        $this->membership($member, $organization, MembershipRole::Member);

        $matching = $this->createTask($owner, $organization, $iso22000, [
            'title' => 'Filtered task',
            'responsible_user_id' => $member->id,
            'due_date' => now()->addDays(4)->toDateString(),
        ]);
        $this->createTask($owner, $organization, $iso27001, [
            'title' => 'Other standard task',
            'due_date' => now()->addDays(10)->toDateString(),
        ]);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/tasks?standard_id='.$iso22000->id.'&status=pending&responsible_user_id='.$member->id.'&due_from='.now()->toDateString().'&due_to='.now()->addDays(5)->toDateString())
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('tasks', 1)
                ->where('tasks.0.id', $matching->id)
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

    /**
     * @return array{0: User, 1: Organization, 2: Standard}
     */
    private function memberWithModule(MembershipRole $role): array
    {
        [$user, $organization] = $this->member($role);
        $iso22000 = Standard::query()->where('code', 'ISO_22000')->firstOrFail();
        $organization->activateStandard($iso22000);

        return [$user, $organization, $iso22000];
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
    private function payload(User $user, Standard $standard, array $overrides = []): array
    {
        return array_merge([
            'title' => 'Controlled task',
            'description' => 'Follow the documented procedure.',
            'standard_id' => $standard->id,
            'responsible_user_id' => $user->id,
            'priority' => TaskPriority::Medium->value,
            'start_date' => now()->toDateString(),
            'due_date' => now()->addDays(5)->toDateString(),
            'is_recurring' => false,
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createTask(User $user, Organization $organization, Standard $standard, array $overrides = []): Task
    {
        $this->actingAs($user)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/tasks', $this->payload($user, $standard, $overrides))
            ->assertRedirect();

        return Task::query()->where('title', $overrides['title'] ?? 'Controlled task')->latest('id')->firstOrFail();
    }
}
