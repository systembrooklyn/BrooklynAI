<?php

namespace App\Modules\Execution\Infrastructure\Invokers\Handlers\Drive;

use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Execution\Core\Contracts\ActionHandler;
use App\Modules\Execution\Core\Exceptions\ActionInvocationFailed;
use App\Modules\Integrations\Infrastructure\Google\Drive\GoogleDriveFileUploader;
use Illuminate\Support\Facades\Storage;

final class DriveUploadFileHandler implements ActionHandler
{
    public function __construct(
        private readonly GoogleCredentialsResolver $credentials,
        private readonly GoogleDriveFileUploader $uploader,
    ) {}

    public function handle(int $userId, ?int $connectionId, array $resolvedConfig): array
    {
        $storagePath = $resolvedConfig['storage_path'] ?? null;
        $filename = $resolvedConfig['filename'] ?? null;
        $mimeType = $resolvedConfig['mime_type'] ?? null;
        $folderId = $resolvedConfig['folder_id'] ?? null;

        if (! is_string($storagePath) || $storagePath === '') {
            throw ActionInvocationFailed::forInvalidConfig('storage_path');
        }
        // Defence in depth: cheap syntactic rejections before touching the filesystem.
        if (str_contains($storagePath, '..') || str_starts_with($storagePath, '/') || str_contains($storagePath, '://')) {
            throw ActionInvocationFailed::forInvalidConfig('storage_path');
        }
        if (! is_string($filename) || $filename === '') {
            throw ActionInvocationFailed::forInvalidConfig('filename');
        }
        if (! is_string($mimeType) || $mimeType === '') {
            throw ActionInvocationFailed::forInvalidConfig('mime_type');
        }

        $disk = Storage::disk('local');

        // Canonicalise both the base directory and the requested target.
        // realpath() resolves ./, ../, symlinks, and normalises separators and
        // case (on case-insensitive filesystems) to the on-disk canonical form.
        $basePath = realpath($disk->path(''));
        $targetPath = realpath($disk->path($storagePath));

        if ($basePath === false || $targetPath === false) {
            // Storage root missing, target missing, or broken symlink.
            throw new ActionInvocationFailed('File not found in storage: ' . $storagePath);
        }

        if (! is_file($targetPath)) {
            // Target resolved to a directory, device node, or FIFO. Not a file.
            throw ActionInvocationFailed::forInvalidConfig('storage_path');
        }

        $basePrefix = rtrim($basePath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        if (! str_starts_with($targetPath, $basePrefix)) {
            // Target resolved outside the storage root — reject.
            throw ActionInvocationFailed::forInvalidConfig('storage_path');
        }

        $relativePath = substr($targetPath, strlen($basePrefix));

        if (! $this->isUnderUserSubtree($relativePath, $userId)) {
            // Target is inside storage but not under this user's subtree — reject.
            throw ActionInvocationFailed::forInvalidConfig('storage_path');
        }

        // Read from the validated canonical path — do NOT call Storage::get($storagePath)
        // again, which would re-resolve the original user-controlled string.
        $bytes = (string) file_get_contents($targetPath);

        $creds = $this->credentials->resolve($userId, $connectionId);

        // If a folder is specified, use the full client (uploader targets root Drive).
        if (is_string($folderId) && $folderId !== '') {
            $drive = app(\App\Modules\Integrations\Infrastructure\Google\Drive\GoogleDriveClient::class);
            $result = $drive->createFile($creds, $filename, $mimeType, $bytes, $folderId);

            return [
                'file_id' => $result['id'],
                'web_view_link' => $result['web_view_link'],
                'filename' => $filename,
                'size' => strlen($bytes),
            ];
        }

        $result = $this->uploader->uploadWithMetadata($creds, $bytes, $filename, $mimeType);

        return [
            'file_id' => $result['id'],
            'web_view_link' => $result['web_view_link'],
            'filename' => $filename,
            'size' => strlen($bytes),
        ];
    }

    /**
     * The relative path (after realpath) is compared against the user's
     * allowed subtrees. On Windows, comparison is case-insensitive because
     * NTFS is case-insensitive; realpath returns the on-disk canonical case,
     * which for files written by DriveDownloadFileHandler and
     * DriveExportWorkspaceFileHandler is lowercase. The case-insensitive
     * comparison prevents a case-mismatch false negative without weakening
     * the check (any path that does not start with the correct user prefix
     * is rejected regardless of case).
     */
    private function isUnderUserSubtree(string $relativePath, int $userId): bool
    {
        $prefixes = [
            'drive-downloads' . DIRECTORY_SEPARATOR . $userId . DIRECTORY_SEPARATOR,
            'drive-exports' . DIRECTORY_SEPARATOR . $userId . DIRECTORY_SEPARATOR,
        ];

        $isWindows = PHP_OS_FAMILY === 'Windows';

        foreach ($prefixes as $prefix) {
            if ($isWindows) {
                if (str_starts_with(strtolower($relativePath), strtolower($prefix))) {
                    return true;
                }
            } else {
                if (str_starts_with($relativePath, $prefix)) {
                    return true;
                }
            }
        }

        return false;
    }
}
