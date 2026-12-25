<?php

namespace Tests\Feature;

use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Enums\RegisterRecordStatus;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\RegisterRecord;
use App\Models\RegisterTemplate;
use App\Models\RegisterTemplateVersion;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use App\Support\RegisterStorage;
use Database\Seeders\RegisterTemplateSeeder;
use Database\Seeders\StandardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegisterManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StandardSeeder::class);
        $this->seed(RegisterTemplateSeeder::class);
        Storage::fake(RegisterStorage::DISK);
    }

    public function test_catalog_contains_iso_22000_and_iso_27001_templates_without_records(): void
    {
        $this->assertSame(9, RegisterTemplate::query()->whereHas('standard', fn ($query) => $query->where('code', 'ISO_22000'))->count());
        $this->assertSame(7, RegisterTemplate::query()->whereHas('standard', fn ($query) => $query->where('code', 'ISO_IEC_27001'))->count());
        $this->assertDatabaseCount('register_records', 0);
        $this->assertTrue(RegisterTemplate::query()->where('code', 'PRP-03-01')->exists());
        $this->assertTrue(RegisterTemplate::query()->where('code', 'CCP-THERMAL')->exists());
        $this->assertTrue(RegisterTemplate::query()->where('code', 'ISMS-ASSET')->exists());
        $this->assertFalse(RegisterTemplate::query()->where('is_mandatory', true)->exists());

        $ccp = RegisterTemplate::query()->where('code', 'CCP-THERMAL')->firstOrFail();
        $schema = $ccp->currentVersion()?->schema ?? [];
        $criticalLimits = collect($schema['fields'] ?? [])->firstWhere('key', 'critical_limits');
        $this->assertIsArray($criticalLimits);
        $this->assertArrayNotHasKey('default', $criticalLimits);
        $this->assertSame('Կրիտիկական սահմաններ', $criticalLimits['label_hy']);
        $this->assertStringNotContainsString('85°C', json_encode($schema, JSON_UNESCAPED_UNICODE) ?: '');
    }

    public function test_templates_are_hidden_when_the_iso_module_is_inactive(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);
        $iso27001 = Standard::query()->where('code', 'ISO_IEC_27001')->firstOrFail();
        $template = RegisterTemplate::query()->where('code', 'ISMS-ASSET')->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/registers/templates')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('templates', 0));

        $organization->activateStandard($iso27001);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/registers/templates')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('templates', 7));

        $organization->deactivateStandard($iso27001);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get(route('registers.templates.show', $template))
            ->assertForbidden();
    }

    public function test_member_can_create_a_draft_pest_control_record(): void
    {
        [$member, $organization] = $this->activateIso22000(MembershipRole::Member);
        $template = RegisterTemplate::query()->where('code', 'PRP-03-01')->firstOrFail();

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/registers', $this->pestPayload($member, $template, [
                'status' => 'draft',
                'fields' => [
                    'trap_id' => 'T-12',
                ],
            ]))
            ->assertRedirect();

        $record = RegisterRecord::query()->firstOrFail();
        $this->assertSame($organization->id, $record->organization_id);
        $this->assertSame(RegisterRecordStatus::Draft, $record->status);
        $this->assertSame(1, $record->current_revision);
        $this->assertSame(1, $record->revisions()->count());
        $this->assertSame($template->currentVersion()?->id, $record->register_template_version_id);
    }

    public function test_submitted_records_require_dynamic_field_validation(): void
    {
        [$manager, $organization] = $this->activateIso22000(MembershipRole::Manager);
        $template = RegisterTemplate::query()->where('code', 'PRP-03-01')->firstOrFail();

        $this->actingAs($manager)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/registers', $this->pestPayload($manager, $template, [
                'status' => 'submitted',
                'fields' => [
                    'trap_id' => 'T-12',
                ],
            ]))
            ->assertSessionHasErrors();

        $this->assertDatabaseCount('register_records', 0);
    }

    public function test_ccp_critical_limits_are_required_and_not_prefilled(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);
        $template = RegisterTemplate::query()->where('code', 'CCP-THERMAL')->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/registers/create?template_id='.$template->id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Registers/Create')
                ->where('template.code', 'CCP-THERMAL')
                ->where('template.schema.fields.3.key', 'critical_limits')
            );

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/registers', [
                'register_template_id' => $template->id,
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

    public function test_iso_27001_asset_record_can_be_created_when_module_is_active(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);
        $iso27001 = Standard::query()->where('code', 'ISO_IEC_27001')->firstOrFail();
        $organization->activateStandard($iso27001);
        $template = RegisterTemplate::query()->where('code', 'ISMS-ASSET')->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/registers', [
                'register_template_id' => $template->id,
                'record_date' => '2026-12-25',
                'responsible_user_id' => $owner->id,
                'status' => 'submitted',
                'fields' => [
                    'record_date' => '2026-12-25',
                    'asset_id' => 'A-100',
                    'asset_name' => 'Customer database',
                    'asset_type' => 'information',
                    'asset_owner' => 'IT Manager',
                    'classification' => 'confidential',
                    'confidentiality_impact' => 'high',
                    'integrity_impact' => 'high',
                    'availability_impact' => 'medium',
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('register_records', [
            'organization_id' => $organization->id,
            'register_template_id' => $template->id,
            'status' => 'submitted',
        ]);
    }

    public function test_record_keeps_original_template_version_after_catalog_changes(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);
        $template = RegisterTemplate::query()->where('code', 'PRP-03-01')->firstOrFail();
        $record = $this->createSubmittedPestRecord($owner, $organization, $template);
        $originalVersionId = $record->register_template_version_id;
        $originalLabel = $record->schema_snapshot['fields'][0]['label_hy'];

        RegisterTemplateVersion::query()->create([
            'register_template_id' => $template->id,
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
        $this->assertSame($originalVersionId, $record->register_template_version_id);
        $this->assertSame($originalLabel, $record->schema_snapshot['fields'][0]['label_hy']);
        $this->assertNotSame('Նոր ամսաթիվ', $record->schema_snapshot['fields'][0]['label_hy']);
    }

    public function test_updates_create_revisions_without_overwriting_history(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);
        $template = RegisterTemplate::query()->where('code', 'PRP-03-01')->firstOrFail();
        $record = $this->createDraftPestRecord($owner, $organization, $template);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->put(route('registers.update', $record), $this->pestPayload($owner, $template, [
                'fields' => array_merge($this->completePestFields(), ['trap_id' => 'T-99']),
            ]))
            ->assertRedirect(route('registers.show', $record));

        $record->refresh();
        $this->assertSame(2, $record->current_revision);
        $this->assertSame('T-99', $record->data['trap_id']);
        $this->assertSame('T-12', $record->revisions()->where('revision_number', 1)->firstOrFail()->data['trap_id']);
        $this->assertCount(2, $record->revisions);
    }

    public function test_attachments_are_stored_privately_and_downloaded_only_when_authorized(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);
        $template = RegisterTemplate::query()->where('code', 'PRP-03-01')->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/registers', array_merge($this->pestPayload($owner, $template, [
                'status' => 'submitted',
                'fields' => $this->completePestFields(),
            ]), [
                'files' => [
                    'evidence_file' => UploadedFile::fake()->create('trap-check.pdf', 40, 'application/pdf'),
                ],
            ]))
            ->assertRedirect();

        $record = RegisterRecord::query()->firstOrFail();
        $attachment = $record->attachments()->firstOrFail();
        Storage::disk(RegisterStorage::DISK)->assertExists($attachment->stored_path);
        $this->assertStringStartsNotWith('public/', $attachment->stored_path);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get(route('registers.attachments.download', [$record, $attachment]))
            ->assertOk();

        $this->post('/logout');

        $this->get(route('registers.attachments.download', [$record, $attachment]))
            ->assertRedirect(route('login'));
    }

    public function test_auditors_can_review_but_members_cannot_edit_submitted_records(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);
        $member = User::factory()->create();
        $auditor = User::factory()->create();
        $this->membership($member, $organization, MembershipRole::Member);
        $this->membership($auditor, $organization, MembershipRole::Auditor);
        $template = RegisterTemplate::query()->where('code', 'PRP-03-01')->firstOrFail();
        $record = $this->createSubmittedPestRecord($owner, $organization, $template);

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get(route('registers.show', $record))
            ->assertOk();

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->put(route('registers.update', $record), $this->pestPayload($member, $template, [
                'fields' => $this->completePestFields(),
            ]))
            ->assertForbidden();

        $this->actingAs($auditor)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post(route('registers.review', $record))
            ->assertRedirect(route('registers.show', $record));

        $this->assertSame(RegisterRecordStatus::Reviewed, $record->fresh()->status);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get(route('registers.edit', $record))
            ->assertForbidden();
    }

    public function test_records_are_isolated_between_organizations(): void
    {
        [$ownerA, $organizationA] = $this->activateIso22000(MembershipRole::Owner);
        [$ownerB, $organizationB] = $this->activateIso22000(MembershipRole::Owner);
        $template = RegisterTemplate::query()->where('code', 'PRP-03-01')->firstOrFail();
        $record = $this->createSubmittedPestRecord($ownerA, $organizationA, $template);

        $this->actingAs($ownerB)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
            ->get('/registers')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('records', 0));

        $this->actingAs($ownerB)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
            ->get(route('registers.show', $record))
            ->assertNotFound();

        $this->actingAs($ownerB)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
            ->get(route('registers.records.export', [$record, 'pdf']))
            ->assertNotFound();
    }

    public function test_records_can_be_searched_configured_exported_and_archived(): void
    {
        [$owner, $organization] = $this->activateIso22000(MembershipRole::Owner);
        $template = RegisterTemplate::query()->where('code', 'PRP-03-01')->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->put(route('registers.templates.update', $template), [
                'enabled' => true,
                'retention_days' => 365,
                'field_overrides' => [
                    'service_provider' => ['required' => false, 'unit' => null, 'order' => 10],
                ],
            ])
            ->assertRedirect(route('registers.templates.show', $template));

        $record = $this->createSubmittedPestRecord($owner, $organization, $template);
        $this->assertNotNull($record->fresh()->retain_until);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/registers?status=submitted&template_id='.$template->id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('records', 1)
                ->where('records.0.status', 'submitted')
            );

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get(route('registers.records.export', [$record, 'xlsx']))
            ->assertOk();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get(route('registers.records.export', [$record, 'pdf']))
            ->assertOk();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post(route('registers.archive', $record))
            ->assertRedirect(route('registers.show', $record));

        $this->assertSame(RegisterRecordStatus::Archived, $record->fresh()->status);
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
    private function pestPayload(User $user, RegisterTemplate $template, array $overrides = []): array
    {
        return array_merge([
            'register_template_id' => $template->id,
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

    private function createDraftPestRecord(User $user, Organization $organization, RegisterTemplate $template): RegisterRecord
    {
        $this->actingAs($user)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/registers', $this->pestPayload($user, $template, [
                'fields' => $this->completePestFields(),
            ]))
            ->assertRedirect();

        return RegisterRecord::query()->latest('id')->firstOrFail();
    }

    private function createSubmittedPestRecord(User $user, Organization $organization, RegisterTemplate $template): RegisterRecord
    {
        $this->actingAs($user)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/registers', $this->pestPayload($user, $template, [
                'status' => 'submitted',
                'fields' => $this->completePestFields(),
            ]))
            ->assertRedirect();

        return RegisterRecord::query()->latest('id')->firstOrFail();
    }
}
