<?php

namespace App\Modules\Automation\Core\Exceptions;

use RuntimeException;

/**
 * The workflow exists but belongs to a different user.
 *
 * Distinct from WorkflowNotFoundException on purpose: the existing
 * upsert endpoints deliberately return 404 for both cases, but the
 * Picker attach flow must tell the editor "not yours" (403) apart
 * from "does not exist" (404), so a user cannot probe another user's
 * workflow IDs through attach attempts.
 */
final class WorkflowNotOwnedException extends RuntimeException
{
    public static function forUser(int $userId, int $workflowId): self
    {
        return new self(sprintf('Workflow %d does not belong to user %d.', $workflowId, $userId));
    }
}
