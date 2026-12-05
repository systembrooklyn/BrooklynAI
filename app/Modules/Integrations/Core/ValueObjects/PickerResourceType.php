<?php

namespace App\Modules\Integrations\Core\ValueObjects;

/**
 * The kind of Google Drive resource a Picker session is restricted to.
 *
 * Backward compatible: 'drive_file' is the default and accepts any MIME
 * type, preserving the pre-existing behaviour. The other types restrict
 * the selection to a single Drive MIME type, enforced server-side in
 * PickerApiController::complete() and PickerMobileCallbackController
 * after GoogleDriveClient::getFile() verifies the file through the
 * user's own Google connection.
 *
 * Limitation: Google Picker has no native Forms view. A 'form' session
 * filters the DocsView to the Forms MIME type below, but the form is
 * still selected as a Drive file — there is no dedicated Forms picker.
 * No new OAuth scope is needed for any of these types (drive.file).
 */
final class PickerResourceType
{
    public const DRIVE_FILE = 'drive_file';

    public const SPREADSHEET = 'spreadsheet';

    public const FORM = 'form';

    public const FOLDER = 'folder';

    public const DEFAULT = self::DRIVE_FILE;

    /**
     * @return array<int, string>
     */
    public static function all(): array
    {
        return [
            self::DRIVE_FILE,
            self::SPREADSHEET,
            self::FORM,
            self::FOLDER,
        ];
    }

    public static function isValid(string $value): bool
    {
        return in_array($value, self::all(), true);
    }

    /**
     * The Drive MIME type a resource of this type must have, or null
     * when any MIME type is accepted (drive_file).
     */
    public static function mimeFor(string $value): ?string
    {
        return match ($value) {
            self::SPREADSHEET => 'application/vnd.google-apps.spreadsheet',
            self::FORM => 'application/vnd.google-apps.form',
            self::FOLDER => 'application/vnd.google-apps.folder',
            default => null,
        };
    }

    /**
     * Server-side check: does the verified Drive file's MIME type
     * satisfy this resource type? A missing MIME type never matches a
     * restricted type, and always matches drive_file.
     */
    public static function matches(string $value, ?string $mimeType): bool
    {
        $expected = self::mimeFor($value);

        if ($expected === null) {
            return true;
        }

        return $mimeType !== null && $mimeType === $expected;
    }

    /**
     * The resource type a Drive MIME type corresponds to, for display
     * enrichment (see ListWorkflowPickerResourcesAction). Unknown MIME
     * types are plain Drive files.
     */
    public static function fromMime(?string $mimeType): string
    {
        return match ($mimeType) {
            'application/vnd.google-apps.spreadsheet' => self::SPREADSHEET,
            'application/vnd.google-apps.form' => self::FORM,
            'application/vnd.google-apps.folder' => self::FOLDER,
            default => self::DRIVE_FILE,
        };
    }

    public static function title(string $value): string
    {
        return match ($value) {
            self::SPREADSHEET => 'Select a Spreadsheet',
            self::FORM => 'Select a Google Form',
            self::FOLDER => 'Select a Folder',
            default => 'Select a File from Google Drive',
        };
    }
}
