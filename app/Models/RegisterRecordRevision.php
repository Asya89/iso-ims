<?php

namespace App\Models;

use App\Enums\RegisterRecordStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'register_record_id',
    'revision_number',
    'status',
    'record_date',
    'responsible_user_id',
    'data',
    'changed_by',
    'change_summary',
])]
class RegisterRecordRevision extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RegisterRecordStatus::class,
            'data' => 'array',
            'record_date' => 'date',
            'revision_number' => 'integer',
        ];
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(RegisterRecord::class, 'register_record_id');
    }

    public function responsibleUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
