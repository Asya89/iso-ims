<?php

namespace Tests\Feature;

use App\Enums\Iso27001\RegisterRecordStatus;
use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Models\Iso22000RegisterRecord;
use App\Models\Iso22000RegisterTemplate;
use App\Models\Iso27001RegisterRecord;
use App\Models\Iso27001RegisterTemplate;
use App\Models\Iso27001RegisterTemplateVersion;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use App\Support\Iso27001RegisterStorage;
use Database\Seeders\Iso22000RegisterTemplateSeeder;
use Database\Seeders\Iso27001RegisterTemplateSeeder;
use Database\Seeders\RegisterTemplateSeeder;
use Database\Seeders\StandardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Iso27001RegisterManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StandardSeeder::class);
        $this->seed(RegisterTemplateSeeder::class);
        $this->seed(Iso22000RegisterTemplateSeeder::class);
        $this->seed(Iso27001RegisterTemplateSeeder::class);
        Storage::fake(Iso27001RegisterStorage::DISK);
    }

    public function test_iso_27001_catalog_covers_assets_cia_risks_access_incidents_backups_and_soa(): void
    {
        $this->assertSame(7, Iso27001RegisterTemplate::query()->count());
        $this->assertDatabaseCount('iso27001_register_records', 0);
        $this->assertFalse(Iso27001RegisterTemplate::query()->where('code', 'PRP-03-01')->exists());

        foreach (['ISMS-ASSET', 'ISMS-RISK', 'ISMS-ACCESS', 'ISMS-INCIDENT', 'ISMS-BACKUP', 'ISMS-SUPPLIER', 'ISMS-AWARE'] as $code) {
            $this->assertTrue(Iso27001RegisterTemplate::query()->where('code', $code)->exists());
        }

        $asset = Iso27001RegisterTemplate::query()->where('code', 'ISMS-ASSET')->firstOrFail();
        $assetFields = collect($asset->currentVersion()?->schema['fields'] ?? []);
        $this->assertSame('Գաղտնիության ազդեցություն', $assetFields->firstWhere('key', 'confidentiality_impact')['label_hy']);
        $this->assertSame('Ամբողջականության ազդեցություն', $assetFields->firstWhere('key', 'integrity_impact')['label_hy']);
        $this->assertSame('Հասանելիության ազդեցություն', $assetFields->firstWhere('key', 'availability_impact')['label_hy']);
        $this->assertSame('Դասակարգում', $assetFields->firstWhere('key', 'classification')['label_hy']);

        $risk = Iso27001RegisterTemplate::query()->where('code', 'ISMS-RISK')->firstOrFail();
        $riskFields = collect($risk->currentVersion()?->schema['fields'] ?? []);
        $this->assertSame('Կիրառելիության հայտարարության վերահսկիչ միջոցներ', $riskFields->firstWhere('key', 'soa_control_refs')['label_hy']);
        $this->assertTrue(Iso27001RegisterTemplate::query()->where('is_mandatory', true)->doesntExist());
    }

    public function test_iso_27001_routes_require_the_active_module_and_do_not_use_shared_or_iso_22000_tables(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/registers')
            ->assertForbidden();

        $organization->activateStandard(Standard::query()->where('code', 'ISO_IEC_27001')->firstOrFail());

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/registers/templates')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Iso27001/Registers/Templates')
                ->has('templates', 7)
            );

        $this->assertDatabaseCount('register_records', 0);
        $this->assertDatabaseCount('iso22000_register_records', 0);
        $this->assertDatabaseCount('iso27001_register_records', 0);
    }

    public function test_member_can_create_an_asset_draft_and_revisions_are_kept(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);
        $template = Iso27001RegisterTemplate::query()->where('code', 'ISMS-ASSET')->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/registers', $this->assetPayload($owner, $template, [
                'fields' => $this->completeAssetFields(),
            ]))
            ->assertRedirect();

        $record = Iso27001RegisterRecord::query()->firstOrFail();
        $this->assertSame($organization->id, $record->organization_id);
        $this->assertSame(RegisterRecordStatus::Draft, $record->status);
        $this->assertSame(1, $record->revisions()->count());
        $this->assertDatabaseCount('register_records', 0);
        $this->assertDatabaseCount('iso22000_register_records', 0);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->put(route('iso27001.registers.update', $record), $this->assetPayload($owner, $template, [
                'fields' => array_merge($this->completeAssetFields(), ['asset_id' => 'A-200']),
            ]))
            ->assertRedirect(route('iso27001.registers.show', $record));

        $record->refresh();
        $this->assertSame(2, $record->current_revision);
        $this->assertSame('A-200', $record->data['asset_id']);
        $this->assertSame('A-100', $record->revisions()->where('revision_number', 1)->firstOrFail()->data['asset_id']);
    }

    public function test_submitted_records_require_cia_fields_and_risk_records_can_store_soa_references(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);
        $asset = Iso27001RegisterTemplate::query()->where('code', 'ISMS-ASSET')->firstOrFail();
        $risk = Iso27001RegisterTemplate::query()->where('code', 'ISMS-RISK')->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/registers', $this->assetPayload($owner, $asset, [
                'status' => 'submitted',
                'fields' => ['asset_id' => 'A-100'],
            ]))
            ->assertSessionHasErrors();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/registers/create?template_id='.$asset->id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Iso27001/Registers/Create')
                ->where('template.code', 'ISMS-ASSET')
                ->where('template.schema.fields.6.key', 'confidentiality_impact')
            );

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/registers', [
                'iso27001_register_template_id' => $risk->id,
                'record_date' => '2026-12-25',
                'responsible_user_id' => $owner->id,
                'status' => 'submitted',
                'fields' => $this->completeRiskFields(),
            ])
            ->assertRedirect();

        $record = Iso27001RegisterRecord::query()->firstOrFail();
        $this->assertSame('A.8.2', $record->data['soa_control_refs']);
        $this->assertSame('high', $record->data['confidentiality_impact']);
    }

    public function test_access_incident_and_backup_templates_can_be_opened(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);

        foreach (['ISMS-ACCESS', 'ISMS-INCIDENT', 'ISMS-BACKUP'] as $code) {
            $template = Iso27001RegisterTemplate::query()->where('code', $code)->firstOrFail();

            $this->actingAs($owner)
                ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
                ->get('/iso-27001/registers/create?template_id='.$template->id)
                ->assertOk()
                ->assertInertia(fn ($page) => $page
                    ->component('Iso27001/Registers/Create')
                    ->where('template.code', $code)
                );
        }
    }

    public function test_attachments_are_private_and_records_are_isolated(): void
    {
        [$ownerA, $organizationA] = $this->activateIso27001(MembershipRole::Owner);
        [$ownerB, $organizationB] = $this->activateIso27001(MembershipRole::Owner);
        $template = Iso27001RegisterTemplate::query()->where('code', 'ISMS-ASSET')->firstOrFail();

        $this->actingAs($ownerA)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationA->id])
            ->post('/iso-27001/registers', array_merge($this->assetPayload($ownerA, $template, [
                'status' => 'submitted',
                'fields' => $this->completeAssetFields(),
            ]), [
                'files' => [
                    'evidence_file' => UploadedFile::fake()->create('asset-evidence.pdf', 40, 'application/pdf'),
                ],
            ]))
            ->assertRedirect();

        $record = Iso27001RegisterRecord::query()->firstOrFail();
        $attachment = $record->attachments()->firstOrFail();
        Storage::disk(Iso27001RegisterStorage::DISK)->assertExists($attachment->stored_path);
        $this->assertStringContainsString('/iso27001/registers/', $attachment->stored_path);
        $this->assertStringStartsNotWith('public/', $attachment->stored_path);

        $this->actingAs($ownerB)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
            ->get('/iso-27001/registers')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('records', 0));

        $this->actingAs($ownerB)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
            ->get(route('iso27001.registers.show', $record))
            ->assertNotFound();

        $this->actingAs($ownerB)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
            ->get(route('iso27001.registers.attachments.download', [$record, $attachment]))
            ->assertNotFound();
    }

    public function test_permissions_match_the_existing_register_roles(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);
        $member = User::factory()->create();
        $auditor = User::factory()->create();
        $this->membership($member, $organization, MembershipRole::Member);
        $this->membership($auditor, $organization, MembershipRole::Auditor);
        $template = Iso27001RegisterTemplate::query()->where('code', 'ISMS-ASSET')->firstOrFail();
        $record = $this->createSubmittedAssetRecord($owner, $organization, $template);

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->put(route('iso27001.registers.update', $record), $this->assetPayload($member, $template, [
                'fields' => $this->completeAssetFields(),
            ]))
            ->assertForbidden();

        $this->actingAs($auditor)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post(route('iso27001.registers.review', $record))
            ->assertRedirect(route('iso27001.registers.show', $record));

        $this->assertSame(RegisterRecordStatus::Reviewed, $record->fresh()->status);
    }

    public function test_iso_22000_module_still_works_and_legacy_shared_routes_are_retired(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);
        $organization->activateStandard(Standard::query()->where('code', 'ISO_22000')->firstOrFail());
        $iso22000Template = Iso22000RegisterTemplate::query()->where('code', 'PRP-03-01')->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/registers/templates')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('templates', 9));

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/registers', [
                'iso22000_register_template_id' => $iso22000Template->id,
                'record_date' => '2026-12-25',
                'responsible_user_id' => $owner->id,
                'status' => 'draft',
                'fields' => ['trap_id' => 'T-12'],
            ])
            ->assertRedirect();

        $this->assertSame(1, Iso22000RegisterRecord::query()->count());
        $this->assertDatabaseCount('iso27001_register_records', 0);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/registers')
            ->assertForbidden();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/registers')
            ->assertNotFound();

        $this->assertTrue(Schema::hasTable('register_records'));
        $this->assertDatabaseCount('register_records', 0);
        $this->assertSame(1, Iso22000RegisterRecord::query()->count());
    }

    public function test_template_version_history_stays_on_the_iso_27001_record(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);
        $template = Iso27001RegisterTemplate::query()->where('code', 'ISMS-ASSET')->firstOrFail();
        $record = $this->createSubmittedAssetRecord($owner, $organization, $template);
        $originalVersionId = $record->iso27001_register_template_version_id;
        $originalLabel = $record->schema_snapshot['fields'][0]['label_hy'];

        Iso27001RegisterTemplateVersion::query()->create([
            'iso27001_register_template_id' => $template->id,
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
        $this->assertSame($originalVersionId, $record->iso27001_register_template_version_id);
        $this->assertSame($originalLabel, $record->schema_snapshot['fields'][0]['label_hy']);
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
    private function assetPayload(User $user, Iso27001RegisterTemplate $template, array $overrides = []): array
    {
        return array_merge([
            'iso27001_register_template_id' => $template->id,
            'record_date' => '2026-12-25',
            'responsible_user_id' => $user->id,
            'status' => 'draft',
            'fields' => [
                'asset_id' => 'A-100',
            ],
        ], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function completeAssetFields(): array
    {
        return [
            'record_date' => '2026-12-25',
            'asset_id' => 'A-100',
            'asset_name' => 'Customer database',
            'asset_type' => 'information',
            'asset_owner' => 'IT Manager',
            'classification' => 'confidential',
            'confidentiality_impact' => 'high',
            'integrity_impact' => 'high',
            'availability_impact' => 'medium',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function completeRiskFields(): array
    {
        return [
            'record_date' => '2026-12-25',
            'risk_id' => 'R-10',
            'asset_reference' => 'A-100',
            'threat' => 'Unauthorized access',
            'vulnerability' => 'Shared credentials',
            'confidentiality_impact' => 'high',
            'integrity_impact' => 'medium',
            'availability_impact' => 'low',
            'likelihood' => 'medium',
            'risk_level' => 'Organization-defined',
            'risk_owner' => 'IS Manager',
            'treatment_option' => 'modify',
            'soa_control_refs' => 'A.8.2',
        ];
    }

    private function createSubmittedAssetRecord(User $user, Organization $organization, Iso27001RegisterTemplate $template): Iso27001RegisterRecord
    {
        $this->actingAs($user)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/registers', $this->assetPayload($user, $template, [
                'status' => 'submitted',
                'fields' => $this->completeAssetFields(),
            ]))
            ->assertRedirect();

        return Iso27001RegisterRecord::query()->latest('id')->firstOrFail();
    }
}
