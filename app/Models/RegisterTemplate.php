<?php

namespace App\Models;

use App\Enums\RegisterTemplateStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'standard_id',
    'code',
    'name',
    'name_hy',
    'description',
    'description_hy',
    'status',
    'is_mandatory',
    'current_version',
])]
class RegisterTemplate extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RegisterTemplateStatus::class,
            'is_mandatory' => 'boolean',
            'current_version' => 'integer',
        ];
    }

    public function standard(): BelongsTo
    {
        return $this->belongsTo(Standard::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(RegisterTemplateVersion::class)->orderByDesc('version_number');
    }

    public function records(): HasMany
    {
        return $this->hasMany(RegisterRecord::class);
    }

    public function organizationConfigs(): HasMany
    {
        return $this->hasMany(OrganizationRegisterTemplate::class);
    }

    public function currentVersion(): ?RegisterTemplateVersion
    {
        return $this->versions()->where('version_number', $this->current_version)->first();
    }
}
