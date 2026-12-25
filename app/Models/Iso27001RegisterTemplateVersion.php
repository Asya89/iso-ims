<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['iso27001_register_template_id', 'version_number', 'schema', 'published_at'])]
class Iso27001RegisterTemplateVersion extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'schema' => 'array',
            'published_at' => 'datetime',
            'version_number' => 'integer',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(Iso27001RegisterTemplate::class, 'iso27001_register_template_id');
    }

    public function records(): HasMany
    {
        return $this->hasMany(Iso27001RegisterRecord::class, 'iso27001_register_template_version_id');
    }
}
