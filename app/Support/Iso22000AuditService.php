<?php

namespace App\Support;

use App\Enums\Iso22000\AuditChecklistResult;
use App\Enums\Iso22000\AuditFindingStatus;
use App\Enums\Iso22000\AuditProgramStatus;
use App\Enums\Iso22000\AuditStatus;
use App\Models\Iso22000Audit;
use App\Models\Iso22000AuditChecklistItem;
use App\Models\Iso22000AuditFinding;
use App\Models\Iso22000AuditProgram;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Iso22000AuditService
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function createProgram(Organization $organization, User $user, array $payload): Iso22000AuditProgram
    {
        return $organization->iso22000AuditPrograms()->create([
            'year' => $payload['year'],
            'title' => $payload['title'],
            'objectives' => $payload['objectives'] ?? null,
            'status' => $payload['status'] ?? AuditProgramStatus::Draft->value,
            'created_by' => $user->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(Organization $organization, User $user, array $payload): Iso22000Audit
    {
        return DB::transaction(function () use ($organization, $user, $payload) {
            $audit = $organization->iso22000Audits()->create([
                'iso22000_audit_program_id' => $payload['iso22000_audit_program_id'] ?? null,
                'title' => $payload['title'],
                'scope' => $payload['scope'],
                'criteria' => $payload['criteria'],
                'planned_start' => $payload['planned_start'] ?? null,
                'planned_end' => $payload['planned_end'] ?? null,
                'auditor_user_id' => $payload['auditor_user_id'],
                'responsible_user_id' => $payload['responsible_user_id'],
                'status' => $payload['status'] ?? AuditStatus::Draft->value,
                'created_by' => $user->id,
            ]);

            foreach (Iso22000AuditChecklistCatalog::questions() as $index => $question) {
                $audit->checklistItems()->create([
                    'area' => $question['area'],
                    'process_name' => $question['process_name'],
                    'question' => $question['question'],
                    'result' => AuditChecklistResult::Pending,
                    'sort_order' => $index + 1,
                ]);
            }

            return $audit->fresh(['checklistItems', 'auditor', 'responsibleUser']);
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(Iso22000Audit $audit, array $payload): Iso22000Audit
    {
        $audit->update([
            'iso22000_audit_program_id' => $payload['iso22000_audit_program_id'] ?? null,
            'title' => $payload['title'],
            'scope' => $payload['scope'],
            'criteria' => $payload['criteria'],
            'planned_start' => $payload['planned_start'] ?? null,
            'planned_end' => $payload['planned_end'] ?? null,
            'auditor_user_id' => $payload['auditor_user_id'],
            'responsible_user_id' => $payload['responsible_user_id'],
            'report_summary' => $payload['report_summary'] ?? $audit->report_summary,
            'follow_up' => $payload['follow_up'] ?? $audit->follow_up,
        ]);

        return $audit->fresh();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function updateChecklistItem(Iso22000AuditChecklistItem $item, array $payload): Iso22000AuditChecklistItem
    {
        $item->update([
            'result' => $payload['result'],
            'evidence' => $payload['evidence'] ?? null,
            'notes' => $payload['notes'] ?? null,
        ]);

        if ($item->audit->status === AuditStatus::Draft || $item->audit->status === AuditStatus::Planned) {
            $item->audit->update(['status' => AuditStatus::InProgress]);
        }

        return $item->fresh();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function addFinding(Iso22000Audit $audit, User $user, array $payload): Iso22000AuditFinding
    {
        return $audit->findings()->create([
            'iso22000_audit_checklist_item_id' => $payload['iso22000_audit_checklist_item_id'] ?? null,
            'classification' => $payload['classification'],
            'description' => $payload['description'],
            'evidence' => $payload['evidence'] ?? null,
            'responsible_user_id' => $payload['responsible_user_id'] ?? null,
            'follow_up' => $payload['follow_up'] ?? null,
            'status' => $payload['status'] ?? AuditFindingStatus::Open->value,
            'created_by' => $user->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function updateFinding(Iso22000AuditFinding $finding, array $payload): Iso22000AuditFinding
    {
        $finding->update([
            'classification' => $payload['classification'],
            'description' => $payload['description'],
            'evidence' => $payload['evidence'] ?? null,
            'responsible_user_id' => $payload['responsible_user_id'] ?? null,
            'follow_up' => $payload['follow_up'] ?? null,
            'status' => $payload['status'] ?? $finding->status,
        ]);

        return $finding->fresh();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function report(Iso22000Audit $audit, array $payload): Iso22000Audit
    {
        if (blank($payload['report_summary'] ?? null)) {
            throw ValidationException::withMessages([
                'report_summary' => __('iso22000.messages.report_summary_required'),
            ]);
        }

        $audit->update([
            'report_summary' => $payload['report_summary'],
            'follow_up' => $payload['follow_up'] ?? $audit->follow_up,
            'status' => AuditStatus::Reported,
        ]);

        return $audit->fresh();
    }

    public function close(Iso22000Audit $audit): Iso22000Audit
    {
        if (blank($audit->report_summary)) {
            throw ValidationException::withMessages([
                'report_summary' => __('iso22000.messages.report_before_close'),
            ]);
        }

        $audit->update(['status' => AuditStatus::Closed]);

        return $audit->fresh();
    }
}
