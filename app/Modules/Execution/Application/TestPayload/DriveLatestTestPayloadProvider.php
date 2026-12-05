<?php

namespace App\Modules\Execution\Application\TestPayload;

use App\Modules\Automation\Core\Entities\WorkflowTrigger;
use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Execution\Application\Contracts\TestPayloadProvider;
use App\Modules\Execution\Application\DTOs\TestPayload;
use App\Modules\Execution\Application\Services\DriveTriggerPayloadBuilder;
use App\Modules\Execution\Core\Exceptions\TestDataUnavailableException;
use App\Modules\Execution\Core\Exceptions\TestRunNotPossibleException;
use App\Modules\Integrations\Infrastructure\Google\Drive\GoogleDriveClient;

/**
 * Most recently modified file in the trigger folder as a test
 * payload. Read-only: the Changes page token is never touched.
 */
final class DriveLatestTestPayloadProvider implements TestPayloadProvider
{
    public function __construct(
        private readonly GoogleCredentialsResolver $credentials,
        private readonly GoogleDriveClient $driveClient,
        private readonly DriveTriggerPayloadBuilder $builder,
    ) {}

    public function supports(WorkflowTrigger $trigger): bool
    {
        return $trigger->integrationKey === 'google.drive'
            && in_array($trigger->triggerKey, ['file_created', 'file_updated', 'new_or_updated_file_in_folder'], true);
    }

    public function latest(int $userId, WorkflowTrigger $trigger): TestPayload
    {
        $folderId = $trigger->config['folder_id'] ?? null;

        if (! is_string($folderId) || trim($folderId) === '') {
            throw TestRunNotPossibleException::triggerIncomplete('folder');
        }

        $folderId = trim($folderId);
        $credentials = $this->credentials->resolve($userId, $trigger->connectionId);

        // listFiles orders by modifiedTime desc.
        $result = $this->driveClient->listFiles($credentials, [
            "'".$folderId."' in parents",
            'trashed = false',
        ], 1);

        $files = is_array($result['files'] ?? null) ? $result['files'] : [];

        if ($files === []) {
            throw TestDataUnavailableException::noData(
                $trigger->integrationKey,
                $trigger->triggerKey,
                'This folder has no files yet. Add a file, or run the test with sample data.',
            );
        }

        $file = $files[0];

        return new TestPayload(
            payload: $this->builder->fromFile(is_array($file) ? $file : [], $trigger->triggerKey),
            source: 'latest',
            sourceDetail: 'Most recently modified file in the folder: '.((string) ($file['name'] ?? 'unnamed')),
        );
    }
}
