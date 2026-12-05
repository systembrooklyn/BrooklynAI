<?php

namespace App\Modules\Automation\Application\Services;

use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Short-lived cache for Google Picker resource *display metadata*
 * (file id, name, MIME type, web view link) shown by the workflow
 * editor.
 *
 * Security rules (deliberate):
 * - The cache key always contains the user id AND the connection id,
 *   so one user's cached metadata can never be served to another
 *   user or through another Google connection.
 * - Only display metadata is cached. No access tokens, refresh
 *   tokens, file contents, or credentials ever enter this cache.
 * - Only successful Drive lookups are cached. A failed lookup
 *   (deleted file, revoked access) is never cached, so a resource
 *   that becomes accessible again shows up on the next request.
 * - The TTL is short (5 minutes): a rename or an access revocation
 *   is reflected within minutes, and execution paths never read
 *   this cache — triggers and actions always talk to Google live
 *   through the user's connection.
 * - Cache failures are swallowed: if the cache store is down, the
 *   caller falls back to a live Drive lookup instead of failing.
 */
final class PickerResourceMetadataCache
{
    public const TTL_SECONDS = 300;

    /**
     * @return array{id: string, name: ?string, mime_type: ?string, web_view_link: ?string, resource_type: string}|null
     */
    public function get(int $userId, ?int $connectionId, string $fileId): ?array
    {
        try {
            $cached = Cache::get($this->key($userId, $connectionId, $fileId));

            return is_array($cached) && isset($cached['id']) ? $cached : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array{id: string, name: ?string, mime_type: ?string, web_view_link: ?string, resource_type: string}  $metadata
     */
    public function put(int $userId, ?int $connectionId, string $fileId, array $metadata): void
    {
        try {
            Cache::put($this->key($userId, $connectionId, $fileId), $metadata, self::TTL_SECONDS);
        } catch (Throwable) {
            // Display-only cache: a failed write must never fail the request.
        }
    }

    public function forget(int $userId, ?int $connectionId, string $fileId): void
    {
        try {
            Cache::forget($this->key($userId, $connectionId, $fileId));
        } catch (Throwable) {
            // Same reasoning as put(): never fail the request over the cache.
        }
    }

    private function key(int $userId, ?int $connectionId, string $fileId): string
    {
        return 'picker-resource:'.$userId.':'.($connectionId ?? 0).':'.$fileId;
    }
}
