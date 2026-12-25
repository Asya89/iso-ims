<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'organization_id',
    'iso27001_register_template_id',
    'enabled',
    'retention_days',
    'field_overrides',
])]
class Iso27001OrganizationRegisterTemplate extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'retention_days' => 'integer',
            'field_overrides' => 'array',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(Iso27001RegisterTemplate::class, 'iso27001_register_template_id');
    }
}
