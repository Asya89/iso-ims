<?php

namespace App\Support;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentStorage
{
    public const DISK = 'local';

    public const MAX_KILOBYTES = 2048;

    /**
     * @return list<string>
     */
    public static function allowedExtensions(): array
    {
        return ['pdf', 'docx', 'xlsx'];
    }

    public function storeVersion(Document $document, UploadedFile $file, User $uploader): DocumentVersion
    {
        $nextVersion = ((int) $document->versions()->max('version_number')) + 1;
        $extension = strtolower($file->getClientOriginalExtension());
        $filename = 'v'.$nextVersion.'_'.Str::uuid().'.'.$extension;
        $directory = 'organizations/'.$document->organization_id.'/documents/'.$document->id;

        $storedPath = $file->storeAs($directory, $filename, self::DISK);

        return $document->versions()->create([
            'version_number' => $nextVersion,
            'original_filename' => $file->getClientOriginalName(),
            'stored_path' => $storedPath,
            'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
            'file_size' => $file->getSize() ?: 0,
            'uploaded_by' => $uploader->id,
            'uploaded_at' => now(),
        ]);
    }

    public function download(DocumentVersion $version)
    {
        abort_unless(Storage::disk(self::DISK)->exists($version->stored_path), 404);

        return Storage::disk(self::DISK)->download(
            $version->stored_path,
            $version->original_filename,
        );
    }
}
