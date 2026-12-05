<?php

namespace App\Modules\Execution\Application\TestPayload;

use App\Modules\Automation\Application\Services\WorkflowVariableDiscovery;
use App\Modules\Automation\Core\Entities\WorkflowTrigger;
use App\Modules\Connections\Core\Repositories\ConnectionRepository;
use App\Modules\Execution\Application\DTOs\TestPayload;
use DateTimeImmutable;

/**
 * Builds a sample trigger payload from the trigger's verified
 * output shape (the same shapes variable discovery exposes), so a
 * test can run before any real data exists. Email-shaped fields
 * sample to the connected account's own address when known, so a
 * test email lands in the user's inbox instead of a stranger's.
 */
final class SampleTestPayloadProvider
{
    public function __construct(
        private readonly WorkflowVariableDiscovery $discovery,
        private readonly ConnectionRepository $connections,
    ) {}

    public function sample(int $userId, int $workflowId, WorkflowTrigger $trigger): TestPayload
    {
        $discovered = $this->discovery->discover($userId, $workflowId, 1);
        $sampleEmail = $this->sampleEmail($userId, $trigger);

        $payload = [];

        foreach ($discovered['variables'] as $variable) {
            $path = (string) ($variable['path'] ?? '');

            if ($path === 'trigger' || ! str_starts_with($path, 'trigger.')) {
                continue;
            }

            $segments = explode('.', substr($path, strlen('trigger.')));
            $value = $this->sampleValue($segments, (string) ($variable['type'] ?? 'string'), $sampleEmail, $trigger);
            $this->setNested($payload, $segments, $value);
        }

        return new TestPayload(
            payload: $payload,
            source: 'sample',
            sourceDetail: 'Sample data generated from the trigger output shape',
        );
    }

    private function sampleEmail(int $userId, WorkflowTrigger $trigger): string
    {
        if ($trigger->connectionId !== null) {
            $connection = $this->connections->findForUser($userId, $trigger->connectionId);

            if ($connection !== null && is_string($connection->email) && $connection->email !== '') {
                return $connection->email;
            }
        }

        return 'test@example.com';
    }

    /**
     * @param  array<int, string>  $segments
     */
    private function sampleValue(array $segments, string $type, string $sampleEmail, WorkflowTrigger $trigger): mixed
    {
        $leaf = strtolower((string) end($segments));

        if ($type === 'object') {
            return [];
        }

        if ($type === 'array') {
            return [];
        }

        if ($type === 'boolean') {
            return true;
        }

        if ($type === 'integer' || $type === 'number') {
            return 1;
        }

        if (str_contains($leaf, 'email')) {
            return $sampleEmail;
        }

        if ($leaf === 'name' || str_ends_with($leaf, '_name') || str_contains($leaf, 'full_name')) {
            return 'Test User';
        }

        if (str_contains($leaf, 'phone') || str_contains($leaf, 'mobile')) {
            return '+201000000000';
        }

        if (str_contains($leaf, 'time') || str_contains($leaf, '_at')) {
            return (new DateTimeImmutable)->format('Y-m-d\TH:i:s\Z');
        }

        if ($leaf === 'form_id') {
            return (string) ($trigger->config['form_id'] ?? 'test-form-id');
        }

        if ($leaf === 'spreadsheet_id') {
            return (string) ($trigger->config['spreadsheet_id'] ?? 'test-spreadsheet-id');
        }

        if ($leaf === 'file_id') {
            return 'test-file-id';
        }

        if (str_ends_with($leaf, '_id') || $leaf === 'id') {
            return 'test-'.$leaf;
        }

        if (str_contains($leaf, 'mime')) {
            return 'application/pdf';
        }

        if (str_contains($leaf, 'change_type')) {
            return $trigger->triggerKey === 'file_updated' ? 'file_updated' : 'file_created';
        }

        return 'Test value';
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<int, string>  $segments
     */
    private function setNested(array &$payload, array $segments, mixed $value): void
    {
        $cursor = &$payload;

        foreach ($segments as $i => $segment) {
            if ($i === array_key_last($segments)) {
                $cursor[$segment] = $value;
                break;
            }

            if (! isset($cursor[$segment]) || ! is_array($cursor[$segment])) {
                $cursor[$segment] = [];
            }

            $cursor = &$cursor[$segment];
        }
    }
}
