<?php

namespace Tests\Feature;

use App\Enums\DocumentCategory as LegacyDocumentCategory;
use App\Enums\DocumentStatus as LegacyDocumentStatus;
use App\Enums\Iso27001\DocumentApprovalDecision;
use App\Enums\Iso27001\DocumentStatus;
use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Models\Document;
use App\Models\Iso22000Document;
use App\Models\Iso27001Document;
use App\Models\Iso27001DocumentVersion;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use App\Support\DocumentStorage;
use App\Support\Iso27001DocumentMigrator;
use App\Support\Iso27001DocumentStorage;
use Database\Seeders\StandardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Iso27001DocumentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StandardSeeder::class);
        Storage::fake(Iso27001DocumentStorage::DISK);
    }

    public function test_document_tables_are_independent_of_iso_22000(): void
    {
        $this->assertTrue(Schema::hasTable('iso27001_documents'));
        $this->assertTrue(Schema::hasTable('iso27001_document_versions'));
        $this->assertTrue(Schema::hasTable('iso27001_document_approval_steps'));
        $this->assertTrue(Schema::hasTable('iso27001_document_revisions'));
        $this->assertTrue(Schema::hasTable('iso22000_documents'));
        $this->assertTrue(Schema::hasTable('documents'));
        $this->assertDatabaseCount('iso27001_documents', 0);
        $this->assertDatabaseCount('iso22000_documents', 0);
    }

    public function test_document_routes_require_the_active_iso_27001_module(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/documents')
            ->assertForbidden();

        $organization->activateStandard(Standard::query()->where('code', 'ISO_22000')->firstOrFail());

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/documents')
            ->assertForbidden();

        $organization->activateStandard(Standard::query()->where('code', 'ISO_IEC_27001')->firstOrFail());

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/documents')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Iso27001/Documents/Index'));
    }

    public function test_manager_can_create_a_draft_document_with_private_version_and_approval_steps(): void
    {
        [$manager, $organization] = $this->activateIso27001(MembershipRole::Manager);
        $reviewer = $this->extraMember($organization, MembershipRole::Auditor);
        $approver = $this->extraMember($organization, MembershipRole::Admin);

        $this->actingAs($manager)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/documents', $this->payload($manager, [
                'reviewer_ids' => [$reviewer->id],
                'approver_ids' => [$approver->id],
            ]))
            ->assertRedirect();

        $document = Iso27001Document::query()->firstOrFail();
        $version = Iso27001DocumentVersion::query()->firstOrFail();

        $this->assertSame(DocumentStatus::Draft, $document->status);
        $this->assertSame(1, $version->version_number);
        $this->assertFalse($version->locked);
        $this->assertNull($version->external_signature_provider);
        $this->assertSame(2, $document->approvalSteps()->count());
        $this->assertSame(1, $document->revisions()->count());
        Storage::disk(Iso27001DocumentStorage::DISK)->assertExists($version->stored_path);
        $this->assertStringContainsString('/iso27001/documents/', $version->stored_path);
        $this->assertDatabaseCount('iso22000_documents', 0);
        $this->assertDatabaseCount('documents', 0);
    }

    public function test_sequential_approval_locks_the_approved_version(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);
        $reviewer = $this->extraMember($organization, MembershipRole::Auditor);
        $approver = $this->extraMember($organization, MembershipRole::Admin);
        $document = $this->createDocument($owner, $organization, [
            'reviewer_ids' => [$reviewer->id],
            'approver_ids' => [$approver->id],
        ]);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-27001/documents/{$document->id}/submit")
            ->assertRedirect();

        $document->refresh();
        $this->assertSame(DocumentStatus::Pending, $document->status);
        $this->assertTrue($document->currentVersion->locked);

        $this->actingAs($approver)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-27001/documents/{$document->id}/decide", [
                'decision' => 'approved',
                'comments' => 'Approver cannot skip the reviewer.',
            ])
            ->assertForbidden();

        $this->actingAs($reviewer)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-27001/documents/{$document->id}/decide", [
                'decision' => 'approved',
                'comments' => 'Reviewed for information security control.',
            ])
            ->assertRedirect();

        $this->actingAs($approver)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-27001/documents/{$document->id}/decide", [
                'decision' => 'approved',
                'comments' => 'Approved for use.',
            ])
            ->assertRedirect();

        $document->refresh();
        $this->assertSame(DocumentStatus::Approved, $document->status);
        $this->assertTrue($document->currentVersion->locked);
        $this->assertSame(DocumentApprovalDecision::Approved, $document->approvalSteps()->where('user_id', $approver->id)->firstOrFail()->decision);
        $this->assertNotNull($document->approvalSteps()->where('user_id', $reviewer->id)->firstOrFail()->decided_at);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->put("/iso-27001/documents/{$document->id}", $this->payload($owner, [
                'title' => 'Changed after approval',
                'approver_ids' => [$approver->id],
            ]))
            ->assertForbidden();
    }

    public function test_rejection_unlocks_the_document_and_a_new_version_restarts_approval(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);
        $approver = $this->extraMember($organization, MembershipRole::Admin);
        $document = $this->createDocument($owner, $organization, [
            'approver_ids' => [$approver->id],
        ]);
        $firstPath = $document->currentVersion->stored_path;

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-27001/documents/{$document->id}/submit")
            ->assertRedirect();

        $this->actingAs($approver)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-27001/documents/{$document->id}/decide", [
                'decision' => 'rejected',
                'comments' => 'Missing access control reference.',
            ])
            ->assertRedirect();

        $document->refresh();
        $this->assertSame(DocumentStatus::Rejected, $document->status);
        $this->assertFalse($document->currentVersion->locked);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post("/iso-27001/documents/{$document->id}/versions", [
                'file' => UploadedFile::fake()->create('policy-v2.pdf', 90, 'application/pdf'),
                'change_summary' => 'Added access control reference',
            ])
            ->assertRedirect();

        $document->refresh();
        $this->assertSame(DocumentStatus::Draft, $document->status);
        $this->assertSame(2, $document->currentVersion->version_number);
        $this->assertCount(2, $document->versions);
        Storage::disk(Iso27001DocumentStorage::DISK)->assertExists($firstPath);
        $this->assertTrue($document->currentVersion->approvalSteps()->where('decision', DocumentApprovalDecision::Pending->value)->exists());
        $this->assertFalse($document->currentVersion->approvalSteps()->where('decision', DocumentApprovalDecision::Rejected->value)->exists());
    }

    public function test_members_can_view_and_download_but_cannot_change_documents(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);
        $member = $this->extraMember($organization, MembershipRole::Member);
        $document = $this->createDocument($owner, $organization);
        $version = $document->currentVersion;

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/documents')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Iso27001/Documents/Index')
                ->where('can.create', false)
                ->has('documents', 1)
            );

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get("/iso-27001/documents/{$document->id}")
            ->assertOk();

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get("/iso-27001/documents/{$document->id}/versions/{$version->id}/download")
            ->assertOk();

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/documents/create')
            ->assertForbidden();

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/documents', $this->payload($member))
            ->assertForbidden();
    }

    public function test_documents_are_isolated_between_organizations(): void
    {
        [$ownerA, $organizationA] = $this->activateIso27001(MembershipRole::Owner);
        [$ownerB, $organizationB] = $this->activateIso27001(MembershipRole::Owner);
        $document = $this->createDocument($ownerA, $organizationA, ['code' => 'IS-ORG-A']);
        $version = $document->currentVersion;

        $this->actingAs($ownerB)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
            ->get('/iso-27001/documents')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('documents', 0));

        $this->actingAs($ownerB)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
            ->get("/iso-27001/documents/{$document->id}")
            ->assertNotFound();

        $this->actingAs($ownerB)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
            ->get("/iso-27001/documents/{$document->id}/versions/{$version->id}/download")
            ->assertNotFound();
    }

    public function test_legacy_iso_27001_documents_are_copied_without_deleting_legacy_data(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);
        $iso27001 = Standard::query()->where('code', 'ISO_IEC_27001')->firstOrFail();

        $legacy = $this->createLegacyDocument($owner, $organization, $iso27001->id, [
            'title' => 'Access Control Policy',
            'code' => 'IS-POL-001',
            'description' => 'Legacy information security policy.',
            'filename' => 'access-control.pdf',
        ]);
        app(DocumentStorage::class)->storeVersion(
            $legacy,
            UploadedFile::fake()->create('access-control-v2.pdf', 22, 'application/pdf'),
            $owner,
        );
        $legacy->update(['status' => LegacyDocumentStatus::Archived]);
        $legacyPath = $legacy->versions()->orderBy('version_number')->firstOrFail()->stored_path;

        $migrated = app(Iso27001DocumentMigrator::class)->migrate();
        $this->assertSame(1, $migrated);

        $copy = Iso27001Document::query()->where('legacy_document_id', $legacy->id)->firstOrFail();
        $this->assertSame(DocumentStatus::Obsolete, $copy->status);
        $this->assertSame(2, $copy->versions()->count());
        $this->assertTrue($copy->currentVersion->locked);
        $this->assertDatabaseCount('documents', 1);
        $this->assertDatabaseCount('document_versions', 2);
        $this->assertSame(LegacyDocumentStatus::Archived, $legacy->fresh()->status);
        Storage::disk(DocumentStorage::DISK)->assertExists($legacyPath);
        Storage::disk(Iso27001DocumentStorage::DISK)->assertExists($copy->versions()->orderBy('version_number')->firstOrFail()->stored_path);
        $this->assertDatabaseCount('iso22000_documents', 0);

        $this->assertSame(0, app(Iso27001DocumentMigrator::class)->migrate());
        $this->assertDatabaseCount('iso27001_documents', 1);
    }

    public function test_active_legacy_documents_migrate_as_draft_without_fake_approval(): void
    {
        [$owner, $organization] = $this->activateIso27001(MembershipRole::Owner);
        $iso27001 = Standard::query()->where('code', 'ISO_IEC_27001')->firstOrFail();

        $this->createLegacyDocument($owner, $organization, $iso27001->id, [
            'title' => 'Active legacy procedure',
            'code' => 'IS-PRO-010',
            'category' => LegacyDocumentCategory::Procedure,
            'filename' => 'procedure.pdf',
        ]);

        app(Iso27001DocumentMigrator::class)->migrate();

        $copy = Iso27001Document::query()->where('code', 'IS-PRO-010')->firstOrFail();
        $this->assertSame(DocumentStatus::Draft, $copy->status);
        $this->assertFalse($copy->currentVersion->locked);
        $this->assertSame(0, $copy->approvalSteps()->count());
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
     * @return array{0: User, 1: Organization}
     */
    private function activateIso27001(MembershipRole $role): array
    {
        [$user, $organization] = $this->member($role);
        $organization->activateStandard(Standard::query()->where('code', 'ISO_IEC_27001')->firstOrFail());

        return [$user, $organization];
    }

    private function extraMember(Organization $organization, MembershipRole $role): User
    {
        $user = User::factory()->create();
        $this->membership($user, $organization, $role);

        return $user;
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
    private function payload(User $user, array $overrides = []): array
    {
        return array_merge([
            'title' => 'Access Control Policy',
            'code' => 'IS-POL-001',
            'description' => 'Organization information security policy.',
            'category' => 'policy',
            'responsible_user_id' => $user->id,
            'reviewer_ids' => [],
            'approver_ids' => [$user->id],
            'file' => UploadedFile::fake()->create('policy.pdf', 80, 'application/pdf'),
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createLegacyDocument(User $user, Organization $organization, int $standardId, array $overrides = []): Document
    {
        $document = $organization->documents()->create([
            'title' => $overrides['title'] ?? 'Legacy document',
            'code' => $overrides['code'] ?? 'LEGACY-001',
            'description' => $overrides['description'] ?? null,
            'category' => $overrides['category'] ?? LegacyDocumentCategory::Policy,
            'status' => LegacyDocumentStatus::Active,
            'responsible_user_id' => $user->id,
            'created_by' => $user->id,
        ]);
        $document->standards()->sync([$standardId]);
        app(DocumentStorage::class)->storeVersion(
            $document,
            UploadedFile::fake()->create($overrides['filename'] ?? 'legacy.pdf', 20, 'application/pdf'),
            $user,
        );

        return $document->fresh(['versions', 'standards']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createDocument(User $user, Organization $organization, array $overrides = []): Iso27001Document
    {
        $this->actingAs($user)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-27001/documents', $this->payload($user, $overrides))
            ->assertRedirect();

        return Iso27001Document::query()
            ->where('organization_id', $organization->id)
            ->where('code', $overrides['code'] ?? 'IS-POL-001')
            ->firstOrFail();
    }
}
