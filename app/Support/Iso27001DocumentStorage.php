<?php

namespace App\Support;

use App\Models\Iso27001Document;
use App\Models\Iso27001DocumentVersion;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Iso27001DocumentStorage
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

    public function storeVersion(
        Iso27001Document $document,
        UploadedFile $file,
        User $uploader,
        string $status,
        ?string $changeSummary = null,
    ): Iso27001DocumentVersion {
        $nextVersion = ((int) $document->versions()->max('version_number')) + 1;
        $extension = strtolower($file->getClientOriginalExtension());
        $filename = 'v'.$nextVersion.'_'.Str::uuid().'.'.$extension;
        $directory = 'organizations/'.$document->organization_id.'/iso27001/documents/'.$document->id;
        $storedPath = $file->storeAs($directory, $filename, self::DISK);

        return $document->versions()->create([
            'version_number' => $nextVersion,
            'original_filename' => $file->getClientOriginalName(),
            'stored_path' => $storedPath,
            'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
            'file_size' => $file->getSize() ?: 0,
            'status' => $status,
            'locked' => false,
            'change_summary' => $changeSummary,
            'uploaded_by' => $uploader->id,
            'uploaded_at' => now(),
        ]);
    }

    public function copyLegacyFile(Iso27001Document $document, string $legacyPath, string $originalFilename, int $versionNumber): string
    {
        $extension = pathinfo($originalFilename, PATHINFO_EXTENSION) ?: pathinfo($legacyPath, PATHINFO_EXTENSION);
        $filename = 'v'.$versionNumber.'_'.Str::uuid().($extension !== '' ? '.'.$extension : '');
        $directory = 'organizations/'.$document->organization_id.'/iso27001/documents/'.$document->id;
        $storedPath = $directory.'/'.$filename;

        if (! Storage::disk(self::DISK)->exists($legacyPath)) {
            throw new \RuntimeException('Legacy ISO/IEC 27001 document file is missing: '.$legacyPath);
        }

        Storage::disk(self::DISK)->copy($legacyPath, $storedPath);

        return $storedPath;
    }

    public function download(Iso27001DocumentVersion $version): StreamedResponse
    {
        abort_unless(Storage::disk(self::DISK)->exists($version->stored_path), 404);

        return Storage::disk(self::DISK)->download(
            $version->stored_path,
            $version->original_filename,
        );
    }
}
