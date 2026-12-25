<?php

namespace App\Support;

use App\Enums\DocumentStatus as LegacyDocumentStatus;
use App\Enums\Iso27001\DocumentStatus;
use App\Models\Document;
use App\Models\Iso27001Document;
use App\Models\Standard;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class Iso27001DocumentMigrator
{
    public function __construct(private Iso27001DocumentStorage $storage) {}

    public function migrate(): int
    {
        $standard = Standard::query()->where('code', 'ISO_IEC_27001')->first();
        if (! $standard) {
            return 0;
        }

        $migrated = 0;

        Document::query()
            ->with(['versions', 'standards', 'organization'])
            ->orderBy('id')
            ->each(function (Document $legacy) use ($standard, &$migrated) {
                if (! $this->shouldMigrate($legacy, $standard)) {
                    return;
                }

                if (Iso27001Document::query()
                    ->where('organization_id', $legacy->organization_id)
                    ->where('legacy_document_id', $legacy->id)
                    ->exists()) {
                    return;
                }

                $this->copy($legacy);
                $migrated++;
            });

        return $migrated;
    }

    private function shouldMigrate(Document $legacy, Standard $standard): bool
    {
        if ($legacy->standards->contains('id', $standard->id)) {
            return true;
        }

        if ($legacy->standards->isNotEmpty()) {
            return false;
        }

        return $legacy->organization?->hasActiveStandard($standard) ?? false;
    }

    private function copy(Document $legacy): void
    {
        DB::transaction(function () use ($legacy) {
            $status = $legacy->status === LegacyDocumentStatus::Archived
                ? DocumentStatus::Obsolete
                : DocumentStatus::Draft;

            $document = Iso27001Document::query()->create([
                'organization_id' => $legacy->organization_id,
                'title' => $legacy->title,
                'code' => $legacy->code,
                'description' => $legacy->description,
                'category' => $legacy->category->value,
                'status' => $status,
                'responsible_user_id' => $legacy->responsible_user_id,
                'current_revision' => 1,
                'legacy_document_id' => $legacy->id,
                'created_by' => $legacy->created_by,
            ]);

            $currentVersionId = null;
            foreach ($legacy->versions()->orderBy('version_number')->get() as $legacyVersion) {
                $storedPath = $this->storage->copyLegacyFile(
                    $document,
                    $legacyVersion->stored_path,
                    $legacyVersion->original_filename,
                    $legacyVersion->version_number,
                );

                $version = $document->versions()->create([
                    'version_number' => $legacyVersion->version_number,
                    'original_filename' => $legacyVersion->original_filename,
                    'stored_path' => $storedPath,
                    'mime_type' => $legacyVersion->mime_type,
                    'file_size' => $legacyVersion->file_size,
                    'status' => $status,
                    'locked' => $status === DocumentStatus::Obsolete,
                    'change_summary' => 'Migrated from legacy document version '.$legacyVersion->version_number,
                    'uploaded_by' => $legacyVersion->uploaded_by,
                    'uploaded_at' => $legacyVersion->uploaded_at,
                ]);

                $currentVersionId = $version->id;
            }

            $document->update(['current_version_id' => $currentVersionId]);

            $actor = User::query()->find($legacy->created_by);
            if ($actor) {
                $document->revisions()->create([
                    'revision_number' => 1,
                    'status' => $status,
                    'snapshot' => [
                        'title' => $document->title,
                        'code' => $document->code,
                        'legacy_document_id' => $legacy->id,
                        'status' => $status->value,
                    ],
                    'changed_by' => $actor->id,
                    'change_summary' => 'Migrated from legacy document '.$legacy->code,
                ]);
            }
        });
    }
}
