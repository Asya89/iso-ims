<?php

namespace App\Models;

use App\Enums\Iso27001\RegisterTemplateStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code',
    'name',
    'name_hy',
    'description',
    'description_hy',
    'status',
    'is_mandatory',
    'current_version',
])]
class Iso27001RegisterTemplate extends Model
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

    public function versions(): HasMany
    {
        return $this->hasMany(Iso27001RegisterTemplateVersion::class)->orderByDesc('version_number');
    }

    public function records(): HasMany
    {
        return $this->hasMany(Iso27001RegisterRecord::class);
    }

    public function organizationConfigs(): HasMany
    {
        return $this->hasMany(Iso27001OrganizationRegisterTemplate::class);
    }

    public function currentVersion(): ?Iso27001RegisterTemplateVersion
    {
        return $this->versions()->where('version_number', $this->current_version)->first();
    }
}
