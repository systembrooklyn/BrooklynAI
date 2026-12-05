<?php

namespace App\Modules\Automation\Core\Exceptions;

use RuntimeException;

/**
 * A Picker attach failed validation (422). The error code is the
 * machine-readable reason returned to the editor; the message is for
 * logs only.
 *
 * - unsupported_resource: the node's integration/action does not take
 *   a Picker-selected Google resource (e.g. a Gmail step).
 * - wrong_resource_type: the ticket's resource is not the kind the
 *   node needs (e.g. a file for a spreadsheet step). The ticket is
 *   NOT consumed in this case — the user can pick again.
 * - file_not_accessible: the resource could not be verified through
 *   the user's authenticated Google connection. The ticket is NOT
 *   consumed in this case either.
 */
final class PickerAttachException extends RuntimeException
{
    public function __construct(
        private readonly string $errorCode,
        string $message,
    ) {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }

    public static function unsupportedResource(string $integrationKey, string $key): self
    {
        return new self(
            'unsupported_resource',
            sprintf('Integration %s (%s) does not accept a Picker resource.', $integrationKey, $key),
        );
    }

    public static function wrongResourceType(string $expected, ?string $mimeType): self
    {
        return new self(
            'wrong_resource_type',
            sprintf('Expected a %s resource, got MIME type %s.', $expected, $mimeType ?? 'unknown'),
        );
    }

    public static function fileNotAccessible(string $fileId): self
    {
        return new self(
            'file_not_accessible',
            sprintf('Google resource %s could not be verified through the user connection.', $fileId),
        );
    }
}
