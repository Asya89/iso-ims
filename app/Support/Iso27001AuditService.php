<?php

namespace App\Support;

use App\Enums\Iso27001\AuditChecklistResult;
use App\Enums\Iso27001\AuditFindingStatus;
use App\Enums\Iso27001\AuditProgramStatus;
use App\Enums\Iso27001\AuditStatus;
use App\Models\Iso27001Audit;
use App\Models\Iso27001AuditChecklistItem;
use App\Models\Iso27001AuditFinding;
use App\Models\Iso27001AuditProgram;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Iso27001AuditService
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function createProgram(Organization $organization, User $user, array $payload): Iso27001AuditProgram
    {
        return $organization->iso27001AuditPrograms()->create([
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
    public function create(Organization $organization, User $user, array $payload): Iso27001Audit
    {
        return DB::transaction(function () use ($organization, $user, $payload) {
            $audit = $organization->iso27001Audits()->create([
                'iso27001_audit_program_id' => $payload['iso27001_audit_program_id'] ?? null,
                'title' => $payload['title'],
                'scope' => $payload['scope'],
                'criteria' => $payload['criteria'],
                'annex_a_references' => $payload['annex_a_references'] ?? null,
                'soa_reference' => $payload['soa_reference'] ?? null,
                'planned_start' => $payload['planned_start'] ?? null,
                'planned_end' => $payload['planned_end'] ?? null,
                'auditor_user_id' => $payload['auditor_user_id'],
                'responsible_user_id' => $payload['responsible_user_id'],
                'status' => $payload['status'] ?? AuditStatus::Draft->value,
                'created_by' => $user->id,
            ]);

            foreach (Iso27001AuditChecklistCatalog::questions() as $index => $question) {
                $audit->checklistItems()->create([
                    'clause_reference' => $question['clause_reference'],
                    'annex_a_reference' => $question['annex_a_reference'],
                    'soa_reference' => $question['soa_reference'],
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
    public function update(Iso27001Audit $audit, array $payload): Iso27001Audit
    {
        $audit->update([
            'iso27001_audit_program_id' => $payload['iso27001_audit_program_id'] ?? null,
            'title' => $payload['title'],
            'scope' => $payload['scope'],
            'criteria' => $payload['criteria'],
            'annex_a_references' => $payload['annex_a_references'] ?? null,
            'soa_reference' => $payload['soa_reference'] ?? null,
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
    public function updateChecklistItem(Iso27001AuditChecklistItem $item, array $payload): Iso27001AuditChecklistItem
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
    public function addFinding(Iso27001Audit $audit, User $user, array $payload): Iso27001AuditFinding
    {
        return $audit->findings()->create([
            'iso27001_audit_checklist_item_id' => $payload['iso27001_audit_checklist_item_id'] ?? null,
            'classification' => $payload['classification'],
            'description' => $payload['description'],
            'evidence' => $payload['evidence'] ?? null,
            'annex_a_reference' => $payload['annex_a_reference'] ?? null,
            'soa_reference' => $payload['soa_reference'] ?? null,
            'responsible_user_id' => $payload['responsible_user_id'] ?? null,
            'follow_up' => $payload['follow_up'] ?? null,
            'status' => $payload['status'] ?? AuditFindingStatus::Open->value,
            'created_by' => $user->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function updateFinding(Iso27001AuditFinding $finding, array $payload): Iso27001AuditFinding
    {
        $finding->update([
            'classification' => $payload['classification'],
            'description' => $payload['description'],
            'evidence' => $payload['evidence'] ?? null,
            'annex_a_reference' => $payload['annex_a_reference'] ?? null,
            'soa_reference' => $payload['soa_reference'] ?? null,
            'responsible_user_id' => $payload['responsible_user_id'] ?? null,
            'follow_up' => $payload['follow_up'] ?? null,
            'status' => $payload['status'] ?? $finding->status,
        ]);

        return $finding->fresh();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function report(Iso27001Audit $audit, array $payload): Iso27001Audit
    {
        if (blank($payload['report_summary'] ?? null)) {
            throw ValidationException::withMessages([
                'report_summary' => __('iso27001.messages.report_summary_required'),
            ]);
        }

        $audit->update([
            'report_summary' => $payload['report_summary'],
            'follow_up' => $payload['follow_up'] ?? $audit->follow_up,
            'status' => AuditStatus::Reported,
        ]);

        return $audit->fresh();
    }

    public function close(Iso27001Audit $audit): Iso27001Audit
    {
        if (blank($audit->report_summary)) {
            throw ValidationException::withMessages([
                'report_summary' => __('iso27001.messages.report_before_close'),
            ]);
        }

        $audit->update(['status' => AuditStatus::Closed]);

        return $audit->fresh();
    }
}
