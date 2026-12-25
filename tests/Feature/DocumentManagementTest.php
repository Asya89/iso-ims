<?php

namespace Tests\Feature;

use App\Enums\DocumentCategory;
use App\Enums\DocumentStatus;
use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Models\Document;
use App\Models\Organization;
use App\Models\OrganizationMembership;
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

    public function test_documents_hub_lists_active_iso_modules(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);
        $organization->activateStandard(\App\Models\Standard::query()->where('code', 'ISO_22000')->firstOrFail());

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/documents')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Documents/Index')
                ->has('modules', 1)
                ->where('modules.0.code', 'ISO_22000')
            );
    }

    public function test_legacy_document_writes_are_closed(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);
        $document = $this->createLegacyDocument($owner, $organization, 'FS-POL-001');

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/documents/create')
            ->assertNotFound();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/documents', [
                'title' => 'Food Safety Policy',
                'code' => 'FS-NEW-001',
                'category' => DocumentCategory::Policy->value,
                'responsible_user_id' => $owner->id,
                'file' => UploadedFile::fake()->create('policy.pdf', 80, 'application/pdf'),
            ])
            ->assertStatus(405);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->put(route('documents.show', $document), [
                'title' => 'Updated',
            ])
            ->assertStatus(405);

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/documents/'.$document->id.'/archive')
            ->assertNotFound();

        $this->assertDatabaseCount('documents', 1);
        $this->assertSame(DocumentStatus::Active, $document->fresh()->status);
    }

    public function test_members_can_view_and_download_preserved_legacy_documents(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);
        $member = User::factory()->create();
        $this->membership($member, $organization, MembershipRole::Member);
        $document = $this->createLegacyDocument($owner, $organization, 'FS-001');
        $version = $document->versions()->firstOrFail();

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get(route('documents.show', $document))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Documents/Show')
                ->where('document.code', 'FS-001')
                ->where('can.download', true)
            );

        $this->actingAs($member)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get(route('documents.versions.download', [$document, $version]))
            ->assertOk();
    }

    public function test_legacy_documents_are_isolated_between_organizations(): void
    {
        [$ownerA, $organizationA] = $this->member(MembershipRole::Owner);
        [$ownerB, $organizationB] = $this->member(MembershipRole::Owner);
        $document = $this->createLegacyDocument($ownerA, $organizationA, 'ORG-A-001');
        $version = $document->versions()->firstOrFail();

        $this->actingAs($ownerB)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
            ->get(route('documents.show', $document))
            ->assertNotFound();

        $this->actingAs($ownerB)
            ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
            ->get(route('documents.versions.download', [$document, $version]))
            ->assertNotFound();
    }

    public function test_guest_cannot_download_a_legacy_document(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);
        $document = $this->createLegacyDocument($owner, $organization, 'FS-003');
        $version = $document->versions()->firstOrFail();

        $this->post('/logout');

        $this->get(route('documents.versions.download', [$document, $version]))
            ->assertRedirect(route('login'));
    }

    public function test_private_files_are_not_served_without_authorization(): void
    {
        [$owner, $organization] = $this->member(MembershipRole::Owner);
        $document = $this->createLegacyDocument($owner, $organization, 'FS-PRIV-001');
        $path = $document->versions()->firstOrFail()->stored_path;

        $this->get('/storage/'.$path)->assertNotFound();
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

    private function createLegacyDocument(User $user, Organization $organization, string $code): Document
    {
        $document = $organization->documents()->create([
            'title' => 'Controlled Document',
            'code' => $code,
            'description' => 'Preserved legacy document.',
            'category' => DocumentCategory::Policy,
            'status' => DocumentStatus::Active,
            'responsible_user_id' => $user->id,
            'created_by' => $user->id,
        ]);

        app(DocumentStorage::class)->storeVersion(
            $document,
            UploadedFile::fake()->create('policy.pdf', 80, 'application/pdf'),
            $user,
        );

        return $document->fresh('versions');
    }
}
