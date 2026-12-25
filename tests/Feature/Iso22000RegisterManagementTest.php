<?php

namespace Tests\Feature;

use App\Enums\Iso22000\RegisterRecordStatus;
use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Models\Iso22000RegisterRecord;
use App\Models\Iso22000RegisterTemplate;
use App\Models\Iso22000RegisterTemplateVersion;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use App\Support\Iso22000RegisterStorage;
use Database\Seeders\Iso22000RegisterTemplateSeeder;
use Database\Seeders\RegisterTemplateSeeder;
use Database\Seeders\StandardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Iso22000RegisterManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StandardSeeder::class);
        $this->seed(RegisterTemplateSeeder::class);
        $this->seed(Iso22000RegisterTemplateSeeder::class);
        Storage::fake(Iso22000RegisterStorage::DISK);
    }

    public function test_iso_22000_catalog_is_independent_and_has_armenian_labels(): void
    {
        $this->assertSame(9, Iso22000RegisterTemplate::query()->count());
        $this->assertDatabaseCount('iso22000_register_records', 0);
        $this->assertTrue(Iso22000RegisterTemplate::query()->where('code', 'PRP-03-01')->exists());
        $this->assertTrue(Iso22000RegisterTemplate::query()->where('code', 'CCP-THERMAL')->exists());
        $this->assertFalse(Iso22000RegisterTemplate::query()->where('code', 'ISMS-ASSET')->exists());

        $ccp = Iso22000RegisterTemplate::query()->where('code', 'CCP-THERMAL')->firstOrFail();
        $schema = $ccp->currentVersion()?->schema ?? [];
        $criticalLimits = collect($schema['fields'] ?? [])->firstWhere('key', 'critical_limits');
        $this->assertIsArray($criticalLimits);
        $this->assertArrayNotHasKey('default', $criticalLimits);
        $this->assertSame('Կրիտիկական սահմաններ', $criticalLimits['label_hy']);
        $this->assertStringNotContainsString('85°C', json_encode($schema, JSON_UNESCAPED_UNICODE) ?: '');
    }

    public function test_iso_22000_routes_require_the_active_module_and_do_not_use_shared_tables(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/registers')
            ->assertForbidden();

        $organization->activateStandard(Standard::query()->where('code', 'ISO_22000')->firstOrFail());

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/registers/templates')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Iso22000/Registers/Templates')
                ->has('templates', 9)
            );

        $this->assertDatabaseCount('register_records', 0);
        $this->assertDatabaseCount('iso22000_register_records', 0);
    }

    public function test_member_can_create_a_draft_and_revisions_are_kept(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);
        $template = Iso22000RegisterTemplate::query()->where('code', 'PRP-03-01')->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/registers', $this->pestPayload($owner, $template, [
                'fields' => $this->completePestFields(),
            ]))
            ->assertRedirect();

        $record = Iso22000RegisterRecord::query()->firstOrFail();
        $this->assertSame($organization->id, $record->organization_id);
        $this->assertSame(RegisterRecordStatus::Draft, $record->status);
        $this->assertSame(1, $record->revisions()->count());
        $this->assertDatabaseCount('register_records', 0);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->put(route('iso22000.registers.update', $record), $this->pestPayload($owner, $template, [
                'fields' => array_merge($this->completePestFields(), ['trap_id' => 'T-99']),
            ]))
            ->assertRedirect(route('iso22000.registers.show', $record));

        $record->refresh();
        $this->assertSame(2, $record->current_revision);
        $this->assertSame('T-99', $record->data['trap_id']);
        $this->assertSame('T-12', $record->revisions()->where('revision_number', 1)->firstOrFail()->data['trap_id']);
    }

    public function test_submitted_records_require_validation_and_ccp_limits_are_not_prefilled(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);
        $pest = Iso22000RegisterTemplate::query()->where('code', 'PRP-03-01')->firstOrFail();
        $ccp = Iso22000RegisterTemplate::query()->where('code', 'CCP-THERMAL')->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/registers', $this->pestPayload($owner, $pest, [
                'status' => 'submitted',
                'fields' => ['trap_id' => 'T-12'],
            ]))
            ->assertSessionHasErrors();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/registers/create?template_id='.$ccp->id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Iso22000/Registers/Create')
                ->where('template.code', 'CCP-THERMAL')
                ->where('template.schema.fields.3.key', 'critical_limits')
            );

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/registers', [
                'iso22000_register_template_id' => $ccp->id,
                'record_date' => '2026-12-25',
                'responsible_user_id' => $owner->id,
                'status' => 'submitted',
                'fields' => [
                    'monitored_at' => '2026-12-25 08:00:00',
                    'ccp_number_name' => 'CCP-1 Cooking',
                    'controlled_hazard' => 'Survival of pathogens',
                    'actual_result' => 'Within validated limit',
                    'temperature' => ['value' => 91, 'unit' => '°C'],
                    'holding_duration' => ['value' => 20, 'unit' => 's'],
                    'deviation_detected' => 'no',
                    'review_verification' => 'Checked',
                ],
            ])
            ->assertSessionHasErrors('fields.critical_limits');
    }

    public function test_attachments_are_private_and_records_are_isolated(): void
    {
        [$ownerA, $organizationA] = $this->activateIso22000(MembershipRole::Owner);
        [$ownerB, $organizationB] = $this->activateIso22000(MembershipRole::Owner);
        $template = Iso22000RegisterTemplate::query()->where('code', 'PRP-03-01')->firstOrFail();

        $this->actingAs($ownerA)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationA->id])
            ->post('/iso-22000/registers', array_merge($this->pestPayload($ownerA, $template, [
                'status' => 'submitted',
                'fields' => $this->completePestFields(),
            ]), [
                'files' => [
                    'evidence_file' => UploadedFile::fake()->create('trap-check.pdf', 40, 'application/pdf'),
                ],
            ]))
            ->assertRedirect();

        $record = Iso22000RegisterRecord::query()->firstOrFail();
        $attachment = $record->attachments()->firstOrFail();
        Storage::disk(Iso22000RegisterStorage::DISK)->assertExists($attachment->stored_path);
        $this->assertStringContainsString('/iso22000/registers/', $attachment->stored_path);
        $this->assertStringStartsNotWith('public/', $attachment->stored_path);

        $this->actingAs($ownerB)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
            ->get('/iso-22000/registers')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('records', 0));

        $this->actingAs($ownerB)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
            ->get(route('iso22000.registers.show', $record))
            ->assertNotFound();

        $this->actingAs($ownerB)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
            ->get(route('iso22000.registers.attachments.download', [$record, $attachment]))
            ->assertNotFound();
    }

    public function test_permissions_match_the_existing_register_roles(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);
        $member = User::factory()->create();
        $auditor = User::factory()->create();
        $this->membership($member, $organization, MembershipRole::Member);
        $this->membership($auditor, $organization, MembershipRole::Auditor);
        $template = Iso22000RegisterTemplate::query()->where('code', 'PRP-03-01')->firstOrFail();
        $record = $this->createSubmittedPestRecord($owner, $organization, $template);

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->put(route('iso22000.registers.update', $record), $this->pestPayload($member, $template, [
                'fields' => $this->completePestFields(),
            ]))
            ->assertForbidden();

        $this->actingAs($auditor)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post(route('iso22000.registers.review', $record))
            ->assertRedirect(route('iso22000.registers.show', $record));

        $this->assertSame(RegisterRecordStatus::Reviewed, $record->fresh()->status);
    }

    public function test_legacy_shared_register_routes_are_retired_and_tables_remain(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);
        $organization->activateStandard(Standard::query()->where('code', 'ISO_IEC_27001')->firstOrFail());

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/registers')
            ->assertNotFound();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/registers/templates')
            ->assertNotFound();

        $this->assertTrue(Schema::hasTable('register_records'));
        $this->assertTrue(Schema::hasTable('register_templates'));
        $this->assertDatabaseCount('register_records', 0);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/registers')
            ->assertForbidden();
    }

    public function test_template_version_history_stays_on_the_iso_22000_record(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);
        $template = Iso22000RegisterTemplate::query()->where('code', 'PRP-03-01')->firstOrFail();
        $record = $this->createSubmittedPestRecord($owner, $organization, $template);
        $originalVersionId = $record->iso22000_register_template_version_id;
        $originalLabel = $record->schema_snapshot['fields'][0]['label_hy'];

        Iso22000RegisterTemplateVersion::query()->create([
            'iso22000_register_template_id' => $template->id,
            'version_number' => 2,
            'schema' => [
                'fields' => [
                    [
                        'key' => 'record_date',
                        'label_hy' => 'Նոր ամսաթիվ',
                        'type' => 'date',
                        'required' => true,
                        'order' => 1,
                    ],
                ],
            ],
            'published_at' => now(),
        ]);
        $template->update(['current_version' => 2]);

        $record->refresh();
        $this->assertSame($originalVersionId, $record->iso22000_register_template_version_id);
        $this->assertSame($originalLabel, $record->schema_snapshot['fields'][0]['label_hy']);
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
    private function pestPayload(User $user, Iso22000RegisterTemplate $template, array $overrides = []): array
    {
        return array_merge([
            'iso22000_register_template_id' => $template->id,
            'record_date' => '2026-12-25',
            'responsible_user_id' => $user->id,
            'status' => 'draft',
            'fields' => [
                'trap_id' => 'T-12',
            ],
        ], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function completePestFields(): array
    {
        return [
            'record_date' => '2026-12-25',
            'shift_number' => '1',
            'trap_id' => 'T-12',
            'trap_type' => 'indoor_trap',
            'location' => 'Packing',
            'pest_activity' => 'None detected',
            'trap_bait_condition' => 'Intact',
            'action_taken' => 'cleaning',
            'confirmation' => 'yes',
        ];
    }

    private function createSubmittedPestRecord(User $user, Organization $organization, Iso22000RegisterTemplate $template): Iso22000RegisterRecord
    {
        $this->actingAs($user)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/registers', $this->pestPayload($user, $template, [
                'status' => 'submitted',
                'fields' => $this->completePestFields(),
            ]))
            ->assertRedirect();

        return Iso22000RegisterRecord::query()->latest('id')->firstOrFail();
    }
}
