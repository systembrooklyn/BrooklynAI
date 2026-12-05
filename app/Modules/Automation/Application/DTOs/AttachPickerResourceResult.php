<?php

namespace App\Modules\Automation\Application\DTOs;

final class AttachPickerResourceResult
{
    /**
     * @param array{id: string, name: ?string, mime_type: ?string, web_view_link: ?string, resource_type: string} $resource
     */
    public function __construct(
        public readonly int $workflowId,
        public readonly string $nodeType,
        public readonly int $nodeId,
        public readonly string $configKey,
        public readonly array $resource,
    ) {}

    /**
     * @return array{status: string, workflow_id: int, node_type: string, node_id: int, resource: array{id: string, name: ?string, mime_type: ?string, web_view_link: ?string, resource_type: string}, config_key: string}
     */
    public function toArray(): array
    {
        return [
            'status' => 'ok',
            'workflow_id' => $this->workflowId,
            'node_type' => $this->nodeType,
            'node_id' => $this->nodeId,
            'resource' => $this->resource,
            'config_key' => $this->configKey,
        ];
    }
}
