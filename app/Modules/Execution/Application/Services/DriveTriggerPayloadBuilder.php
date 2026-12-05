<?php

namespace App\Modules\Execution\Application\Services;

/**
 * Builds Google Drive trigger payloads. Shared by the poll strategy
 * and test-run payload providers so test and production payloads
 * stay identical.
 */
final class DriveTriggerPayloadBuilder
{
    public const TRIGGER_FILE_CREATED = 'file_created';
    public const TRIGGER_FILE_UPDATED = 'file_updated';

    /**
     * @param  array<string, mixed>  $change  Drive changes.list entry
     * @return array<string, mixed>
     */
    public function fromChange(array $change, string $triggerKey): array
    {
        $file = is_array($change['file'] ?? null) ? $change['file'] : [];

        $changeType = match ($triggerKey) {
            self::TRIGGER_FILE_CREATED => 'file_created',
            self::TRIGGER_FILE_UPDATED => 'file_updated',
            // Legacy trigger keeps the raw Drive change type ('file').
            default => (string) ($change['change_type'] ?? 'file'),
        };

        return [
            'file_id' => $change['file_id'] ?? null,
            'file_name' => $file['name'] ?? null,
            'mime_type' => $file['mime_type'] ?? null,
            'change_type' => $changeType,
            'created_time' => $file['created_time'] ?? null,
            'modified_time' => $file['modified_time'] ?? null,
            'removed' => (bool) ($change['removed'] ?? false),
            'parents' => $file['parents'] ?? [],
        ];
    }

    /**
     * @param  array<string, mixed>  $file  GoogleDriveClient::mapFile() shape
     * @return array<string, mixed>
     */
    public function fromFile(array $file, string $triggerKey): array
    {
        return $this->fromChange([
            'file_id' => $file['id'] ?? null,
            'change_type' => 'file',
            'removed' => false,
            'file' => [
                'name' => $file['name'] ?? null,
                'mime_type' => $file['mime_type'] ?? null,
                'created_time' => $file['created_time'] ?? null,
                'modified_time' => $file['modified_time'] ?? null,
                'parents' => $file['parents'] ?? [],
            ],
        ], $triggerKey);
    }
}
