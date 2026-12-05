<?php

namespace App\Modules\Automation\Application\DTOs;

/**
 * Attach a Picker-selected Google resource to a workflow node.
 *
 * node_type 'trigger': node_id is the workflow trigger's row id
 * (one trigger per workflow). node_type 'action': node_id is the step
 * POSITION — steps are addressed by position everywhere in this
 * codebase (see UpdateWorkflowStepAction), not by row id.
 */
final class AttachPickerResourceInput
{
    public function __construct(
        public readonly int $userId,
        public readonly int $workflowId,
        public readonly string $nodeType,
        public readonly int $nodeId,
        public readonly string $rawTicket,
    ) {}
}
