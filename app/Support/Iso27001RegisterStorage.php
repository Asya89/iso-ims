<?php

namespace App\Support;

use App\Models\Iso27001RegisterRecord;
use App\Models\Iso27001RegisterRecordAttachment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Iso27001RegisterStorage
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

    public function store(
        Iso27001RegisterRecord $record,
        string $fieldKey,
        UploadedFile $file,
        User $uploader,
        int $revisionNumber,
    ): Iso27001RegisterRecordAttachment {
        $extension = strtolower($file->getClientOriginalExtension());
        $filename = $fieldKey.'_r'.$revisionNumber.'_'.Str::uuid().'.'.$extension;
        $directory = 'organizations/'.$record->organization_id.'/iso27001/registers/'.$record->id;

        $storedPath = $file->storeAs($directory, $filename, self::DISK);

        return $record->attachments()->create([
            'revision_number' => $revisionNumber,
            'field_key' => $fieldKey,
            'original_filename' => $file->getClientOriginalName(),
            'stored_path' => $storedPath,
            'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
            'file_size' => $file->getSize() ?: 0,
            'uploaded_by' => $uploader->id,
            'uploaded_at' => now(),
        ]);
    }

    public function download(Iso27001RegisterRecordAttachment $attachment): StreamedResponse
    {
        abort_unless(Storage::disk(self::DISK)->exists($attachment->stored_path), 404);

        return Storage::disk(self::DISK)->download(
            $attachment->stored_path,
            $attachment->original_filename,
        );
    }
}
