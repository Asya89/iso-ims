<?php

namespace App\Models;

use Database\Factories\StandardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'title', 'description'])]
class Standard extends Model
{
    /** @use HasFactory<StandardFactory> */
    use HasFactory;

    public function organizationStandards(): HasMany
    {
        return $this->hasMany(OrganizationStandard::class);
    }

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'organization_standards')
            ->withPivot(['status', 'activated_at'])
            ->withTimestamps();
    }

    public function documents(): BelongsToMany
    {
        return $this->belongsToMany(Document::class, 'document_standard')->withTimestamps();
    }

    public function registerTemplates(): HasMany
    {
        return $this->hasMany(RegisterTemplate::class);
    }
}
