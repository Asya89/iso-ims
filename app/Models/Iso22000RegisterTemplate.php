<?php

namespace App\Models;

use App\Enums\Iso22000\RegisterTemplateStatus;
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
class Iso22000RegisterTemplate extends Model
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
        return $this->hasMany(Iso22000RegisterTemplateVersion::class)->orderByDesc('version_number');
    }

    public function records(): HasMany
    {
        return $this->hasMany(Iso22000RegisterRecord::class);
    }

    public function organizationConfigs(): HasMany
    {
        return $this->hasMany(Iso22000OrganizationRegisterTemplate::class);
    }

    public function currentVersion(): ?Iso22000RegisterTemplateVersion
    {
        return $this->versions()->where('version_number', $this->current_version)->first();
    }
}
