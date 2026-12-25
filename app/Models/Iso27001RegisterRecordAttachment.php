<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'iso27001_register_record_id',
    'revision_number',
    'field_key',
    'original_filename',
    'stored_path',
    'mime_type',
    'file_size',
    'uploaded_by',
    'uploaded_at',
])]
class Iso27001RegisterRecordAttachment extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
            'file_size' => 'integer',
            'revision_number' => 'integer',
        ];
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(Iso27001RegisterRecord::class, 'iso27001_register_record_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
