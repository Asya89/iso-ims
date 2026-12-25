<?php

namespace App\Support;

use App\Enums\Iso27001\RegisterFieldType;
use App\Enums\Iso27001\RegisterRecordStatus;
use App\Models\Iso27001RegisterRecord;
use App\Models\Iso27001RegisterTemplate;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class Iso27001RegisterRecordService
{
    public function __construct(
        private Iso27001RegisterSchema $schema,
        private Iso27001RegisterFieldValidator $validator,
        private Iso27001RegisterStorage $storage,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, UploadedFile|null>  $files
     */
    public function create(Organization $organization, Iso27001RegisterTemplate $template, User $user, array $payload, array $files): Iso27001RegisterRecord
    {
        $config = $this->schema->configFor($organization, $template);
        abort_unless($config->enabled, 403);

        $version = $template->currentVersion();
        abort_unless($version !== null, 404);

        $effectiveSchema = $this->schema->effectiveSchema($template, $organization, $version);
        $requireRequired = ($payload['status'] ?? 'draft') !== RegisterRecordStatus::Draft->value;
        $data = $this->validator->validate($effectiveSchema, $payload['fields'] ?? [], $files, $requireRequired);

        return DB::transaction(function () use ($organization, $template, $user, $payload, $files, $version, $effectiveSchema, $data, $config) {
            $recordDate = $payload['record_date'];
            $status = RegisterRecordStatus::from($payload['status'] ?? RegisterRecordStatus::Draft->value);

            $record = Iso27001RegisterRecord::query()->create([
                'organization_id' => $organization->id,
                'iso27001_register_template_id' => $template->id,
                'iso27001_register_template_version_id' => $version->id,
                'record_date' => $recordDate,
                'responsible_user_id' => $payload['responsible_user_id'],
                'created_by' => $user->id,
                'status' => $status,
                'schema_snapshot' => $effectiveSchema,
                'data' => $data,
                'current_revision' => 1,
                'retain_until' => $this->retainUntil($recordDate, $config->retention_days),
            ]);

            $data = $this->storeFiles($record, $effectiveSchema, $data, $files, $user, 1);
            $record->update(['data' => $data]);
            $this->applyConfirmation($record, $effectiveSchema, $data, $user);
            $this->writeRevision($record->fresh(), $user, 'Record created');

            return $record->fresh(['template', 'responsibleUser', 'attachments']);
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, UploadedFile|null>  $files
     */
    public function update(Iso27001RegisterRecord $record, User $user, array $payload, array $files): Iso27001RegisterRecord
    {
        $schema = $record->schema_snapshot;
        $requireRequired = $record->status !== RegisterRecordStatus::Draft;
        $data = $this->validator->validate($schema, $payload['fields'] ?? [], $files, $requireRequired);
        $data = $this->preserveExistingFiles($record, $schema, $data);

        return DB::transaction(function () use ($record, $user, $payload, $files, $schema, $data) {
            $revision = $record->current_revision + 1;
            $data = $this->storeFiles($record, $schema, $data, $files, $user, $revision);

            $record->update([
                'record_date' => $payload['record_date'],
                'responsible_user_id' => $payload['responsible_user_id'],
                'data' => $data,
                'current_revision' => $revision,
            ]);

            $this->applyConfirmation($record->fresh(), $schema, $data, $user);
            $this->writeRevision($record->fresh(), $user, 'Record updated');

            return $record->fresh(['template', 'responsibleUser', 'attachments']);
        });
    }

    public function transition(Iso27001RegisterRecord $record, User $user, RegisterRecordStatus $status, string $summary): Iso27001RegisterRecord
    {
        if ($status === RegisterRecordStatus::Submitted) {
            $this->validator->validate($record->schema_snapshot, $record->data ?? [], [], true);
        }

        return DB::transaction(function () use ($record, $user, $status, $summary) {
            $record->update([
                'status' => $status,
                'current_revision' => $record->current_revision + 1,
            ]);

            $this->writeRevision($record->fresh(), $user, $summary);

            return $record->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $schema
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|null>  $files
     * @return array<string, mixed>
     */
    private function storeFiles(Iso27001RegisterRecord $record, array $schema, array $data, array $files, User $user, int $revision): array
    {
        foreach ($this->schema->fields($schema) as $field) {
            if (($field['type'] ?? null) !== RegisterFieldType::File->value) {
                continue;
            }

            $file = $files[$field['key']] ?? null;

            if (! $file instanceof UploadedFile) {
                continue;
            }

            $attachment = $this->storage->store($record, $field['key'], $file, $user, $revision);
            $data[$field['key']] = [
                'attachment_id' => $attachment->id,
                'original_filename' => $attachment->original_filename,
            ];
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $schema
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function preserveExistingFiles(Iso27001RegisterRecord $record, array $schema, array $data): array
    {
        foreach ($this->schema->fields($schema) as $field) {
            if (($field['type'] ?? null) !== RegisterFieldType::File->value) {
                continue;
            }

            if (empty($data[$field['key']]) && ! empty($record->data[$field['key']])) {
                $data[$field['key']] = $record->data[$field['key']];
            }
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $schema
     * @param  array<string, mixed>  $data
     */
    private function applyConfirmation(Iso27001RegisterRecord $record, array $schema, array $data, User $user): void
    {
        $hasConfirmation = collect($this->schema->fields($schema))
            ->contains(fn (array $field) => $field['key'] === 'confirmation' && ($data['confirmation'] ?? null) === 'yes');

        if (! $hasConfirmation) {
            return;
        }

        $record->update([
            'confirmed_by' => $user->id,
            'confirmed_at' => now(),
        ]);
    }

    private function writeRevision(Iso27001RegisterRecord $record, User $user, string $summary): void
    {
        $record->revisions()->create([
            'revision_number' => $record->current_revision,
            'status' => $record->status,
            'record_date' => $record->record_date,
            'responsible_user_id' => $record->responsible_user_id,
            'data' => $record->data,
            'changed_by' => $user->id,
            'change_summary' => $summary,
        ]);
    }

    private function retainUntil(string $recordDate, ?int $retentionDays): ?string
    {
        if (! $retentionDays) {
            return null;
        }

        return now()->parse($recordDate)->addDays($retentionDays)->toDateString();
    }
}
