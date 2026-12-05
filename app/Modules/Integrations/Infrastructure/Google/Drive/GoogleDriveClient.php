<?php

namespace App\Modules\Integrations\Infrastructure\Google\Drive;

use App\Modules\Connections\Core\ValueObjects\ResolvedGoogleCredentials;
use Google\Client as GoogleClient;
use Google\Service\Drive as GoogleDriveService;
use Google\Service\Drive\DriveFile as GoogleDriveFile;
use Google\Service\Drive\Permission as GoogleDrivePermission;
use Google\Service\Exception as GoogleServiceException;

/**
 * Phase 3: Google Drive API v3 client using only drive.file scope.
 *
 * Access is limited to files created by BrooklynAI or selected via Picker.
 * No method in this class may call APIs that assume Drive-wide access.
 */
class GoogleDriveClient
{
    private const SCOPE = 'https://www.googleapis.com/auth/drive.file';

    public function getFile(ResolvedGoogleCredentials $credentials, string $fileId, array $fields = []): array
    {
        $service = $this->createService($credentials);
        $params = $fields === [] ? [] : ['fields' => implode(',', $fields)];
        $file = $service->files->get($fileId, $params);

        return $this->mapFile($file);
    }

    public function createFile(ResolvedGoogleCredentials $credentials, string $filename, string $mimeType, string $content, ?string $folderId = null): array
    {
        $service = $this->createService($credentials);
        // Google API models are built with setters, not the array
        // constructor: Google\Model::__construct() declares zero
        // parameters (it reads one array via func_get_args), so passing
        // an array is flagged by IDEs as "too many arguments" even
        // though it works at runtime. Setters keep this IDE-clean.
        $metadata = new GoogleDriveFile();
        $metadata->setName($filename);
        $metadata->setMimeType($mimeType);
        if ($folderId !== null && $folderId !== '') {
            $metadata->setParents([$folderId]);
        }

        $created = $service->files->create($metadata, [
            'data' => $content,
            'mimeType' => $mimeType,
            'uploadType' => 'multipart',
            'fields' => 'id,name,mimeType,size,webViewLink,createdTime,modifiedTime',
        ]);

        return $this->mapFile($created);
    }

    public function createFolder(ResolvedGoogleCredentials $credentials, string $name, ?string $parentId = null): array
    {
        $metadata = new GoogleDriveFile();
        $metadata->setName($name);
        $metadata->setMimeType('application/vnd.google-apps.folder');
        if ($parentId !== null && $parentId !== '') {
            $metadata->setParents([$parentId]);
        }

        $service = $this->createService($credentials);
        $created = $service->files->create($metadata, [
            'fields' => 'id,name,mimeType,createdTime,webViewLink',
        ]);

        return $this->mapFile($created);
    }

    public function updateMetadata(ResolvedGoogleCredentials $credentials, string $fileId, array $updates): array
    {
        $service = $this->createService($credentials);
        // Apply the known metadata keys via setters instead of the
        // array constructor (see the note in createFile()). Keys the
        // DriveFile model does not expose as setters are ignored.
        $metadata = new GoogleDriveFile();
        if (isset($updates['name'])) {
            $metadata->setName((string) $updates['name']);
        }
        if (isset($updates['description'])) {
            $metadata->setDescription((string) $updates['description']);
        }
        if (isset($updates['mimeType'])) {
            $metadata->setMimeType((string) $updates['mimeType']);
        }
        if (isset($updates['properties']) && is_array($updates['properties'])) {
            $metadata->setProperties($updates['properties']);
        }
        if (isset($updates['starred'])) {
            $metadata->setStarred((bool) $updates['starred']);
        }
        if (isset($updates['trashed'])) {
            $metadata->setTrashed((bool) $updates['trashed']);
        }
        $updated = $service->files->update($fileId, $metadata, [
            'fields' => 'id,name,description,properties,modifiedTime',
        ]);

        return $this->mapFile($updated);
    }

    public function moveFile(ResolvedGoogleCredentials $credentials, string $fileId, string $newParentId): array
    {
        $service = $this->createService($credentials);
        $file = $service->files->get($fileId, ['fields' => 'parents']);
        $oldParents = implode(',', $file->getParents() ?? []);

        $updated = $service->files->update($fileId, new GoogleDriveFile, [
            'addParents' => $newParentId,
            'removeParents' => $oldParents,
            'fields' => 'id,name,parents',
        ]);

        return $this->mapFile($updated);
    }

    public function copyFile(ResolvedGoogleCredentials $credentials, string $fileId, string $newName, ?string $folderId = null): array
    {
        $service = $this->createService($credentials);
        $metadata = new GoogleDriveFile();
        $metadata->setName($newName);
        if ($folderId !== null && $folderId !== '') {
            $metadata->setParents([$folderId]);
        }

        $copied = $service->files->copy($fileId, $metadata, [
            'fields' => 'id,name,mimeType,size,webViewLink',
        ]);

        return $this->mapFile($copied);
    }

    public function deleteFile(ResolvedGoogleCredentials $credentials, string $fileId): void
    {
        $service = $this->createService($credentials);
        $service->files->delete($fileId);
    }

    public function listFiles(ResolvedGoogleCredentials $credentials, array $query, int $pageSize = 100, ?string $pageToken = null): array
    {
        $service = $this->createService($credentials);
        $params = [
            'q' => implode(' and ', $query),
            'fields' => 'files(id,name,mimeType,size,webViewLink,modifiedTime,parents),nextPageToken',
            'pageSize' => min($pageSize, 1000),
            'orderBy' => 'modifiedTime desc',
        ];
        if ($pageToken !== null && $pageToken !== '') {
            $params['pageToken'] = $pageToken;
        }

        $result = $service->files->listFiles($params);

        return [
            'files' => array_map(fn($f) => $this->mapFile($f), $result->getFiles() ?? []),
            'next_page_token' => $result->getNextPageToken(),
        ];
    }

    public function downloadFile(ResolvedGoogleCredentials $credentials, string $fileId): string
    {
        $service = $this->createService($credentials);
        $response = $service->files->get($fileId, ['alt' => 'media']);

        if ($response instanceof \Psr\Http\Message\ResponseInterface) {
            return (string) $response->getBody();
        }

        if ($response instanceof GoogleDriveFile) {
            $mime = $response->getMimeType();

            if (is_string($mime) && str_starts_with($mime, 'application/vnd.google-apps.')) {
                throw new \RuntimeException(
                    'Drive file is a Google Workspace document (' . $mime . ') '
                        . 'and cannot be downloaded as binary. Use the '
                        . '"Export Google Workspace Files" action instead.'
                );
            }
        }

        throw new \RuntimeException(
            'Drive download did not return binary content. '
                . 'Verify the file exists, is accessible under drive.file scope, '
                . 'and is not a Google Workspace document.'
        );
    }

    public function createPermission(
        ResolvedGoogleCredentials $credentials,
        string $fileId,
        string $type,
        string $role,
        ?string $emailAddress = null,
        ?string $domain = null,
    ): array {
        if ($type === 'anyone') {
            throw new \InvalidArgumentException(
                'Sharing with type:anyone is not permitted in Phase 3. Use user, group, or domain.'
            );
        }

        $permission = new GoogleDrivePermission();
        $permission->setType($type);
        $permission->setRole($role);
        if ($emailAddress !== null) {
            $permission->setEmailAddress($emailAddress);
        }
        if ($domain !== null) {
            $permission->setDomain($domain);
        }

        $service = $this->createService($credentials);
        $created = $service->permissions->create($fileId, $permission, [
            'fields' => 'id,type,role,emailAddress,domain',
        ]);

        return [
            'permission_id' => $created->getId(),
            'type' => $created->getType(),
            'role' => $created->getRole(),
            'email_address' => $created->getEmailAddress(),
            'domain' => $created->getDomain(),
        ];
    }

    public function getStartPageToken(ResolvedGoogleCredentials $credentials): string
    {
        $service = $this->createService($credentials);
        $response = $service->changes->getStartPageToken();

        return (string) $response->getStartPageToken();
    }

    /**
     * @return array{changes: array<int, array<string, mixed>>, new_start_page_token: ?string, next_page_token: ?string}
     */
    public function listChanges(ResolvedGoogleCredentials $credentials, string $pageToken, int $pageSize = 100): array
    {
        $service = $this->createService($credentials);

        $response = $service->changes->listChanges($pageToken, [
            'pageSize' => min($pageSize, 1000),
            'fields' => 'changes(changeType,fileId,removed,time,file(id,name,mimeType,size,parents,modifiedTime,createdTime,webViewLink)),nextPageToken,newStartPageToken',
            'includeRemoved' => true,
        ]);

        $changes = [];
        foreach ($response->getChanges() ?? [] as $change) {
            $file = $change->getFile();
            $changes[] = [
                'file_id' => $change->getFileId(),
                'removed' => (bool) $change->getRemoved(),
                'file' => $file !== null ? $this->mapFile($file) : null,
                'change_type' => $change->getChangeType(),
                'change_time' => $change->getTime(),
            ];
        }

        return [
            'changes' => $changes,
            'new_start_page_token' => $response->getNewStartPageToken(),
            'next_page_token' => $response->getNextPageToken(),
        ];
    }

    private function mapFile(GoogleDriveFile $file): array
    {
        return [
            'id' => $file->getId(),
            'name' => $file->getName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'web_view_link' => $file->getWebViewLink(),
            'parents' => $file->getParents() ?? [],
            'description' => $file->getDescription(),
            'properties' => $file->getProperties() ?? [],
            'created_time' => $file->getCreatedTime(),
            'modified_time' => $file->getModifiedTime(),
        ];
    }

    protected function createService(ResolvedGoogleCredentials $credentials): GoogleDriveService
    {
        $client = new GoogleClient;
        $client->setClientId((string) config('services.google.client_id'));
        $client->setClientSecret((string) config('services.google.client_secret'));
        $client->setAccessType('offline');
        $client->addScope(self::SCOPE);

        $expiresIn = 3600;
        if ($credentials->expiresAt !== null) {
            $expiresIn = max(0, $credentials->expiresAt->getTimestamp() - time());
        }

        $client->setAccessToken([
            'access_token' => $credentials->accessToken,
            'refresh_token' => $credentials->refreshToken,
            'expires_in' => $expiresIn,
        ]);

        return new GoogleDriveService($client);
    }

    public function exportFile(ResolvedGoogleCredentials $credentials, string $fileId, string $mimeType): string
    {
        $service = $this->createService($credentials);
        $response = $service->files->export($fileId, $mimeType, ['alt' => 'media']);

        if ($response instanceof \Psr\Http\Message\ResponseInterface) {
            return (string) $response->getBody();
        }

        throw new \RuntimeException(
            'Drive export did not return binary content. '
                . 'The file may not be a Google Workspace file, or the target mimeType '
                . '(' . $mimeType . ') is not a valid export format for it.'
        );
    }

    private function translate(GoogleServiceException $e): \App\Modules\Integrations\Core\Exceptions\DriveProviderException
    {
        $code = (int) $e->getCode();

        if ($code === 429 || $code >= 500) {
            return \App\Modules\Integrations\Core\Exceptions\DriveProviderException::transient($code, $e->getMessage());
        }

        if ($code === 403 && $this->isTransientGoogle403Reason($e)) {
            return \App\Modules\Integrations\Core\Exceptions\DriveProviderException::transient($code, $e->getMessage());
        }

        return \App\Modules\Integrations\Core\Exceptions\DriveProviderException::permanent($code, $e->getMessage());
    }

    private function isTransientGoogle403Reason(GoogleServiceException $e): bool
    {
        $transientReasons = ['rateLimitExceeded', 'userRateLimitExceeded'];

        $errors = $e->getErrors();

        if (! is_array($errors) || $errors === []) {
            return false;
        }

        foreach ($errors as $error) {
            $reason = is_array($error) ? ($error['reason'] ?? null) : null;

            if (is_string($reason) && in_array($reason, $transientReasons, true)) {
                return true;
            }
        }

        return false;
    }
}
