<?php

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskRecurrenceFrequency;
use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'organization_id',
    'standard_id',
    'title',
    'description',
    'responsible_user_id',
    'created_by',
    'priority',
    'start_date',
    'due_date',
    'status',
    'completed_at',
    'is_recurring',
    'recurrence_frequency',
    'recurrence_interval',
    'recurrence_ends_on',
    'parent_task_id',
    'document_id',
    'register_record_id',
    'iso22000_register_record_id',
    'iso27001_register_record_id',
])]
class Task extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => TaskPriority::class,
            'status' => TaskStatus::class,
            'start_date' => 'date',
            'due_date' => 'date',
            'completed_at' => 'datetime',
            'is_recurring' => 'boolean',
            'recurrence_frequency' => TaskRecurrenceFrequency::class,
            'recurrence_interval' => 'integer',
            'recurrence_ends_on' => 'date',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function standard(): BelongsTo
    {
        return $this->belongsTo(Standard::class);
    }

    public function responsibleUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_task_id');
    }

    public function occurrences(): HasMany
    {
        return $this->hasMany(self::class, 'parent_task_id');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function registerRecord(): BelongsTo
    {
        return $this->belongsTo(RegisterRecord::class);
    }

    public function iso22000RegisterRecord(): BelongsTo
    {
        return $this->belongsTo(Iso22000RegisterRecord::class);
    }

    public function iso27001RegisterRecord(): BelongsTo
    {
        return $this->belongsTo(Iso27001RegisterRecord::class);
    }

    /**
     * @return array{id: int, label: string, href: string}|null
     */
    public function linkedRegisterRecord(): ?array
    {
        if ($this->iso22000RegisterRecord) {
            return [
                'id' => $this->iso22000RegisterRecord->id,
                'label' => ($this->iso22000RegisterRecord->template?->code ?? 'Record').' · '.$this->iso22000RegisterRecord->record_date?->toDateString(),
                'href' => '/iso-22000/registers/'.$this->iso22000RegisterRecord->id,
            ];
        }

        if ($this->iso27001RegisterRecord) {
            return [
                'id' => $this->iso27001RegisterRecord->id,
                'label' => ($this->iso27001RegisterRecord->template?->code ?? 'Record').' · '.$this->iso27001RegisterRecord->record_date?->toDateString(),
                'href' => '/iso-27001/registers/'.$this->iso27001RegisterRecord->id,
            ];
        }

        return null;
    }

    public function linkedRegisterRecordId(): ?int
    {
        return $this->iso22000_register_record_id ?? $this->iso27001_register_record_id;
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(AppNotification::class);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, [TaskStatus::Pending, TaskStatus::InProgress], true);
    }

    public function isOverdue(): bool
    {
        return $this->isOpen() && $this->due_date !== null && $this->due_date->lt(now()->startOfDay());
    }

    public function effectiveStatus(): TaskStatus
    {
        return $this->isOverdue() ? TaskStatus::Overdue : $this->status;
    }
}
