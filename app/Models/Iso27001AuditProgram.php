<?php

namespace App\Models;

use App\Enums\Iso27001\AuditProgramStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['organization_id', 'year', 'title', 'objectives', 'status', 'created_by'])]
class Iso27001AuditProgram extends Model
{
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'status' => AuditProgramStatus::class,
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function audits(): HasMany
    {
        return $this->hasMany(Iso27001Audit::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
