<?php

namespace App\Support;

use App\Enums\Iso22000\DocumentApprovalDecision;
use App\Enums\Iso22000\DocumentApprovalRole;
use App\Enums\Iso22000\DocumentStatus;
use App\Models\Iso22000Document;
use App\Models\Iso22000DocumentApprovalStep;
use App\Models\Iso22000DocumentVersion;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Iso22000DocumentService
{
    public function __construct(private Iso22000DocumentStorage $storage) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(Organization $organization, User $user, array $payload, UploadedFile $file): Iso22000Document
    {
        return DB::transaction(function () use ($organization, $user, $payload, $file) {
            $document = $organization->iso22000Documents()->create([
                'title' => $payload['title'],
                'code' => $payload['code'],
                'description' => $payload['description'] ?? null,
                'category' => $payload['category'],
                'status' => DocumentStatus::Draft,
                'responsible_user_id' => $payload['responsible_user_id'],
                'current_revision' => 1,
                'created_by' => $user->id,
            ]);

            $version = $this->storage->storeVersion($document, $file, $user, DocumentStatus::Draft->value, 'Initial version');
            $this->syncApprovalSteps($document, $version, $payload);
            $document->update(['current_version_id' => $version->id]);
            $this->writeRevision($document->fresh(['currentVersion', 'approvalSteps']), $user, 'ISO 22000 document created');

            return $document->fresh(['responsibleUser', 'currentVersion', 'versions', 'approvalSteps', 'revisions']);
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(Iso22000Document $document, User $user, array $payload): Iso22000Document
    {
        $this->assertEditable($document);

        return DB::transaction(function () use ($document, $user, $payload) {
            $document->update([
                'title' => $payload['title'],
                'code' => $payload['code'],
                'description' => $payload['description'] ?? null,
                'category' => $payload['category'],
                'responsible_user_id' => $payload['responsible_user_id'],
                'current_revision' => $document->current_revision + 1,
            ]);

            if ($document->currentVersion) {
                $this->syncApprovalSteps($document, $document->currentVersion, $payload);
            }

            $this->writeRevision($document->fresh(['currentVersion', 'approvalSteps']), $user, 'ISO 22000 document updated');

            return $document->fresh(['responsibleUser', 'currentVersion', 'versions', 'approvalSteps', 'revisions']);
        });
    }

    public function storeVersion(Iso22000Document $document, User $user, UploadedFile $file, ?string $changeSummary = null): Iso22000Document
    {
        if ($document->isObsolete()) {
            throw ValidationException::withMessages([
                'file' => __('iso22000.messages.obsolete_no_version'),
            ]);
        }

        if ($document->status === DocumentStatus::Pending) {
            throw ValidationException::withMessages([
                'file' => __('iso22000.messages.pending_no_version'),
            ]);
        }

        return DB::transaction(function () use ($document, $user, $file, $changeSummary) {
            $previousSteps = $document->currentVersion
                ? $document->currentVersion->approvalSteps()->get()
                : collect();

            $version = $this->storage->storeVersion(
                $document,
                $file,
                $user,
                DocumentStatus::Draft->value,
                $changeSummary ?: __('iso22000.messages.new_version_summary'),
            );

            $sequence = 1;
            foreach ($previousSteps as $step) {
                $version->approvalSteps()->create([
                    'iso22000_document_id' => $document->id,
                    'role' => $step->role,
                    'sequence' => $sequence++,
                    'user_id' => $step->user_id,
                    'decision' => DocumentApprovalDecision::Pending,
                ]);
            }

            $document->update([
                'status' => DocumentStatus::Draft,
                'current_version_id' => $version->id,
                'current_revision' => $document->current_revision + 1,
            ]);

            $this->writeRevision($document->fresh(['currentVersion', 'approvalSteps']), $user, __('iso22000.messages.version_created'));

            return $document->fresh(['responsibleUser', 'currentVersion', 'versions', 'approvalSteps', 'revisions']);
        });
    }

    public function submit(Iso22000Document $document, User $user): Iso22000Document
    {
        if (! in_array($document->status, [DocumentStatus::Draft, DocumentStatus::Rejected], true)) {
            throw ValidationException::withMessages([
                'status' => __('iso22000.messages.submit_draft_only'),
            ]);
        }

        $version = $document->currentVersion;
        if (! $version) {
            throw ValidationException::withMessages([
                'file' => __('iso22000.messages.version_required'),
            ]);
        }

        $steps = $version->approvalSteps()->orderBy('sequence')->get();
        if ($steps->where('role', DocumentApprovalRole::Approver)->isEmpty()) {
            throw ValidationException::withMessages([
                'approver_ids' => __('iso22000.messages.approver_required'),
            ]);
        }

        return DB::transaction(function () use ($document, $user, $version) {
            $version->approvalSteps()->update([
                'decision' => DocumentApprovalDecision::Pending,
                'comments' => null,
                'decided_at' => null,
            ]);

            $version->update([
                'status' => DocumentStatus::Pending,
                'locked' => true,
            ]);

            $document->update([
                'status' => DocumentStatus::Pending,
                'current_revision' => $document->current_revision + 1,
            ]);

            $this->writeRevision($document->fresh(['currentVersion', 'approvalSteps']), $user, 'ISO 22000 document submitted for sequential approval');

            return $document->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function decide(Iso22000Document $document, User $user, array $payload): Iso22000Document
    {
        if ($document->status !== DocumentStatus::Pending || ! $document->currentVersion) {
            throw ValidationException::withMessages([
                'status' => __('iso22000.messages.pending_decision_only'),
            ]);
        }

        $currentStep = $this->currentPendingStep($document->currentVersion);
        if (! $currentStep || $currentStep->user_id !== $user->id) {
            throw ValidationException::withMessages([
                'decision' => __('iso22000.messages.sequential_actor'),
            ]);
        }

        $decision = DocumentApprovalDecision::from($payload['decision']);

        return DB::transaction(function () use ($document, $user, $payload, $currentStep, $decision) {
            $currentStep->update([
                'decision' => $decision,
                'comments' => $payload['comments'] ?? null,
                'decided_at' => now(),
            ]);

            $version = $document->currentVersion;

            if ($decision === DocumentApprovalDecision::Rejected) {
                $version->update([
                    'status' => DocumentStatus::Rejected,
                    'locked' => false,
                ]);
                $document->update([
                    'status' => DocumentStatus::Rejected,
                    'current_revision' => $document->current_revision + 1,
                ]);
                $this->writeRevision($document->fresh(['currentVersion', 'approvalSteps']), $user, 'ISO 22000 document approval rejected');

                return $document->fresh();
            }

            $remaining = $version->approvalSteps()
                ->where('decision', DocumentApprovalDecision::Pending->value)
                ->exists();

            if (! $remaining) {
                $version->update([
                    'status' => DocumentStatus::Approved,
                    'locked' => true,
                ]);
                $document->update([
                    'status' => DocumentStatus::Approved,
                    'current_revision' => $document->current_revision + 1,
                ]);
                $this->writeRevision($document->fresh(['currentVersion', 'approvalSteps']), $user, 'ISO 22000 document approved');
            } else {
                $document->update(['current_revision' => $document->current_revision + 1]);
                $this->writeRevision($document->fresh(['currentVersion', 'approvalSteps']), $user, 'ISO 22000 document approval step recorded');
            }

            return $document->fresh();
        });
    }

    public function markObsolete(Iso22000Document $document, User $user): Iso22000Document
    {
        if ($document->isObsolete()) {
            throw ValidationException::withMessages([
                'status' => __('iso22000.messages.already_obsolete'),
            ]);
        }

        return DB::transaction(function () use ($document, $user) {
            $document->versions()->update([
                'status' => DocumentStatus::Obsolete,
                'locked' => true,
            ]);

            $document->update([
                'status' => DocumentStatus::Obsolete,
                'current_revision' => $document->current_revision + 1,
            ]);

            $this->writeRevision($document->fresh(['currentVersion', 'approvalSteps']), $user, 'ISO 22000 document marked obsolete');

            return $document->fresh();
        });
    }

    public function currentPendingStep(Iso22000DocumentVersion $version): ?Iso22000DocumentApprovalStep
    {
        return $version->approvalSteps()
            ->where('decision', DocumentApprovalDecision::Pending->value)
            ->orderBy('sequence')
            ->first();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function syncApprovalSteps(Iso22000Document $document, Iso22000DocumentVersion $version, array $payload): void
    {
        $version->approvalSteps()->delete();

        $sequence = 1;
        foreach ($payload['reviewer_ids'] ?? [] as $reviewerId) {
            $version->approvalSteps()->create([
                'iso22000_document_id' => $document->id,
                'role' => DocumentApprovalRole::Reviewer,
                'sequence' => $sequence++,
                'user_id' => $reviewerId,
                'decision' => DocumentApprovalDecision::Pending,
            ]);
        }

        foreach ($payload['approver_ids'] ?? [] as $approverId) {
            $version->approvalSteps()->create([
                'iso22000_document_id' => $document->id,
                'role' => DocumentApprovalRole::Approver,
                'sequence' => $sequence++,
                'user_id' => $approverId,
                'decision' => DocumentApprovalDecision::Pending,
            ]);
        }
    }

    private function assertEditable(Iso22000Document $document): void
    {
        if ($document->isLocked() || $document->currentVersion?->locked) {
            throw ValidationException::withMessages([
                'status' => __('iso22000.messages.version_locked'),
            ]);
        }
    }

    private function writeRevision(Iso22000Document $document, User $user, string $summary): void
    {
        $document->revisions()->create([
            'revision_number' => $document->current_revision,
            'status' => $document->status,
            'snapshot' => [
                'title' => $document->title,
                'code' => $document->code,
                'description' => $document->description,
                'category' => $document->category->value,
                'status' => $document->status->value,
                'responsible_user_id' => $document->responsible_user_id,
                'current_version_id' => $document->current_version_id,
                'legacy_document_id' => $document->legacy_document_id,
                'approval_steps' => $document->approvalSteps()
                    ->where('iso22000_document_version_id', $document->current_version_id)
                    ->orderBy('sequence')
                    ->get()
                    ->map(fn (Iso22000DocumentApprovalStep $step) => [
                        'role' => $step->role->value,
                        'sequence' => $step->sequence,
                        'user_id' => $step->user_id,
                        'decision' => $step->decision->value,
                        'comments' => $step->comments,
                        'decided_at' => $step->decided_at?->toIso8601String(),
                    ])
                    ->all(),
            ],
            'changed_by' => $user->id,
            'change_summary' => $summary,
        ]);
    }
}
