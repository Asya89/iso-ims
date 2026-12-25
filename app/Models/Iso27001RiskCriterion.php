<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'organization_id',
    'methodology_name',
    'methodology_description',
    'likelihood_scale',
    'consequence_scale',
    'cia_scale',
    'acceptance_criteria',
    'updated_by',
])]
class Iso27001RiskCriterion extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'likelihood_scale' => 'array',
            'consequence_scale' => 'array',
            'cia_scale' => 'array',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
