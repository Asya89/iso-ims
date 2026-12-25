<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['iso22000_register_template_id', 'version_number', 'schema', 'published_at'])]
class Iso22000RegisterTemplateVersion extends Model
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
        return $this->belongsTo(Iso22000RegisterTemplate::class, 'iso22000_register_template_id');
    }

    public function records(): HasMany
    {
        return $this->hasMany(Iso22000RegisterRecord::class, 'iso22000_register_template_version_id');
    }
}
