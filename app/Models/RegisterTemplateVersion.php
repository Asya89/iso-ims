<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['register_template_id', 'version_number', 'schema', 'published_at'])]
class RegisterTemplateVersion extends Model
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
        return $this->belongsTo(RegisterTemplate::class, 'register_template_id');
    }

    public function records(): HasMany
    {
        return $this->hasMany(RegisterRecord::class);
    }
}
