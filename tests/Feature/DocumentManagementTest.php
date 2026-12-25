<?php

namespace Tests\Feature;

use App\Enums\DocumentCategory;
use App\Enums\DocumentStatus;
use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use App\Support\DocumentStorage;
use Database\Seeders\StandardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StandardSeeder::class);
        Storage::fake(DocumentStorage::DISK);
    }

    public function test_manager_can_create_a_document_with_a_private_first_version(): void
    {
        [$manager, $organization] = $this->member(MembershipRole::Manager);
        $iso22000 = Standard::query()->where('code', 'ISO_22000')->firstOrFail();
        $file = UploadedFile::fake()->create('policy.pdf', 120, 'application/pdf');

        $this->actingAs($manager)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/documents', [
                'title' => 'Food Safety Policy',
                'code' => 'FS-POL-001',
                'description' => 'Organization food safety policy.',
                'category' => DocumentCategory::Policy->value,
                'responsible_user_id' => $manager->id,
                'standard_ids' => [$iso22000->id],
                'file' => $file,
            ])
            ->assertRedirect();

        $document = Document::query()->firstOrFail();
        $version = DocumentVersion::query()->firstOrFail();

        $this->assertSame($organization->id, $document->organization_id);
        $this->assertSame('FS-POL-001', $document->code);
        $this->assertTrue($document->standards->contains($iso22000));
        $this->assertSame(1, $version->version_number);
        $this->assertSame($manager->id, $version->uploaded_by);
        $this->assertNotNull($version->uploaded_at);
        Storage::disk(DocumentStorage::DISK)->assertExists($version->stored_path);
        $this->assertStringStartsNotWith('public/', $version->stored_path);
    }

    public function test_new_uploads_create_versions_without_overwriting_previous_files(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);
        $document = $this->createDocument($owner, $organization, 'QA-001');
        $firstVersion = $document->versions()->firstOrFail();
        $firstPath = $firstVersion->stored_path;

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post(route('documents.versions.store', $document), [
                'file' => UploadedFile::fake()->create('policy-v2.pdf', 140, 'application/pdf'),
            ])
            ->assertRedirect(route('documents.show', $document));

        $document->refresh();

        $this->assertCount(2, $document->versions);
        $this->assertSame(2, $document->versions()->max('version_number'));
        Storage::disk(DocumentStorage::DISK)->assertExists($firstPath);
        Storage::disk(DocumentStorage::DISK)->assertExists($document->versions()->where('version_number', 2)->firstOrFail()->stored_path);
        $this->assertNotSame($firstPath, $document->versions()->where('version_number', 2)->value('stored_path'));
    }

    public function test_invalid_file_types_and_sizes_are_rejected(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/documents', $this->payload($owner, [
                'file' => UploadedFile::fake()->create('notes.txt', 20, 'text/plain'),
            ]))
            ->assertSessionHasErrors('file');

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/documents', $this->payload($owner, [
                'code' => 'DOC-OVERSIZE',
                'file' => UploadedFile::fake()->create('large.pdf', DocumentStorage::MAX_KILOBYTES + 1, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('documents', 0);
    }

    public function test_members_and_auditors_can_view_and_download_but_cannot_change_documents(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);
        $member = User::factory()->create();
        $auditor = User::factory()->create();
        $this->membership($member, $organization, MembershipRole::Member);
        $this->membership($auditor, $organization, MembershipRole::Auditor);
        $document = $this->createDocument($owner, $organization, 'FS-001');
        $version = $document->versions()->firstOrFail();

        foreach ([$member, $auditor] as $user) {
            $this->actingAs($user)
                ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
                ->get('/documents')
                ->assertOk()
                ->assertInertia(fn ($page) => $page
                    ->component('Documents/Index')
                    ->where('can.create', false)
                    ->has('documents', 1)
                );

            $this->actingAs($user)
                ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
                ->get(route('documents.show', $document))
                ->assertOk();

            $this->actingAs($user)
                ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
                ->get(route('documents.versions.download', [$document, $version]))
                ->assertOk();

            $this->actingAs($user)
                ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
                ->get(route('documents.create'))
                ->assertForbidden();

            $this->actingAs($user)
                ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
                ->post(route('documents.versions.store', $document), [
                    'file' => UploadedFile::fake()->create('blocked.pdf', 20, 'application/pdf'),
                ])
                ->assertForbidden();
        }
    }

    public function test_documents_are_isolated_between_organizations(): void
    {
        [$ownerA, $organizationA] = $this->member(MembershipRole::Owner);
        [$ownerB, $organizationB] = $this->member(MembershipRole::Owner);
        $document = $this->createDocument($ownerA, $organizationA, 'ORG-A-001');
        $version = $document->versions()->firstOrFail();

        $this->actingAs($ownerB)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
            ->get('/documents')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('documents', 0));

        $this->actingAs($ownerB)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
            ->get(route('documents.show', $document))
            ->assertNotFound();

        $this->actingAs($ownerB)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
            ->get(route('documents.versions.download', [$document, $version]))
            ->assertNotFound();
    }

    public function test_documents_can_be_searched_filtered_edited_and_archived(): void
    {
        [$admin, $organization] = $this->member(MembershipRole::Admin);
        $iso27001 = Standard::query()->where('code', 'ISO_IEC_27001')->firstOrFail();
        $document = $this->createDocument($admin, $organization, 'IS-001', 'Access Control Policy');
        $this->createDocument($admin, $organization, 'FS-002', 'Hygiene Procedure', DocumentCategory::Procedure);

        $this->actingAs($admin)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/documents?q=Access&category=policy')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('documents', 1)
                ->where('documents.0.code', 'IS-001')
            );

        $this->actingAs($admin)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->put(route('documents.update', $document), [
                'title' => 'Access Control Policy',
                'code' => 'IS-001',
                'description' => 'Updated description.',
                'category' => DocumentCategory::Policy->value,
                'responsible_user_id' => $admin->id,
                'standard_ids' => [$iso27001->id],
            ])
            ->assertRedirect(route('documents.show', $document));

        $this->assertTrue($document->fresh()->standards->contains($iso27001));

        $this->actingAs($admin)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post(route('documents.archive', $document))
            ->assertRedirect(route('documents.show', $document));

        $this->assertSame(DocumentStatus::Archived, $document->fresh()->status);

        $this->actingAs($admin)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/documents?status=archived')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('documents', 1)
                ->where('documents.0.status', 'archived')
            );
    }

    public function test_guest_cannot_download_a_document(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);
        $document = $this->createDocument($owner, $organization, 'FS-003');
        $version = $document->versions()->firstOrFail();

        $this->post('/logout');

        $this->get(route('documents.versions.download', [$document, $version]))
            ->assertRedirect(route('login'));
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
    private function payload(User $user, array $overrides = []): array
    {
        return array_merge([
            'title' => 'Food Safety Policy',
            'code' => 'FS-POL-001',
            'description' => 'Policy text.',
            'category' => DocumentCategory::Policy->value,
            'responsible_user_id' => $user->id,
            'file' => UploadedFile::fake()->create('policy.pdf', 80, 'application/pdf'),
        ], $overrides);
    }

    private function createDocument(
        User $user,
        Organization $organization,
        string $code,
        string $title = 'Controlled Document',
        DocumentCategory $category = DocumentCategory::Policy,
    ): Document {
        $this->actingAs($user)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/documents', $this->payload($user, [
                'title' => $title,
                'code' => $code,
                'category' => $category->value,
            ]))
            ->assertRedirect();

        return Document::query()->where('code', $code)->firstOrFail();
    }
}
