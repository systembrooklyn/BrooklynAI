<?php

namespace App\Modules\Integrations\Application\Actions;

use App\Modules\Integrations\Application\DTOs\CreatePickerSessionResult;
use App\Modules\Integrations\Core\Entities\PickerSession;
use App\Modules\Integrations\Core\Exceptions\PickerException;
use App\Modules\Integrations\Core\Repositories\PickerSessionRepository;
use App\Modules\Integrations\Core\ValueObjects\PickerResourceType;
use DateTimeImmutable;

/**
 * Creates a one-time picker session and returns the URL the caller should
 * open in a browser.
 *
 * Ordering invariant: platform validation, nonce generation, and picker URL
 * construction all complete BEFORE the session is persisted. This keeps the
 * action free of orphan rows if configuration is missing or URL building
 * fails. Session creation is a single INSERT; the raw nonce is returned only
 * inside the picker URL — the database stores its SHA-256 hash (per
 * PickerSession::generate()).
 *
 * Web platform: returns an internal Blade URL carrying the nonce as the
 * "state" query parameter.
 *
 * Mobile platform: returns a Google OAuth authorization URL using the
 * Desktop/Mobile Picker flow with trigger_onepick=true and prompt=consent
 * (per the approved design, D-6). The mobile OAuth client credentials are
 * read from config; if they are missing the action fails loudly before any
 * row is written.
 */
final class CreatePickerSessionAction
{
    private const GOOGLE_AUTHORIZE_ENDPOINT = 'https://accounts.google.com/o/oauth2/v2/auth';

    private const MOBILE_PICKER_SCOPE = 'https://www.googleapis.com/auth/drive.file';

    public function __construct(
        private readonly PickerSessionRepository $sessions,
    ) {}

    public function execute(
        int $userId,
        string $platform,
        DateTimeImmutable $now,
        string $resourceType = PickerResourceType::DEFAULT,
    ): CreatePickerSessionResult {
        if (! in_array($platform, [PickerSession::PLATFORM_WEB, PickerSession::PLATFORM_MOBILE, PickerSession::PLATFORM_SPA], true)) {
            throw PickerException::invalidPlatform($platform);
        }

        if (! PickerResourceType::isValid($resourceType)) {
            throw PickerException::invalidResourceType($resourceType);
        }

        $rawNonce = PickerSession::newRawNonce();

        // Build the URL (and validate mobile config) BEFORE persisting, so a
        // configuration or URL-construction failure does not leave an orphan
        // picker_sessions row.
        $pickerUrl = $platform === PickerSession::PLATFORM_MOBILE
            ? $this->buildMobileAuthorizeUrl($rawNonce)
            : $this->buildWebPickerUrl($rawNonce);

        $session = PickerSession::generate($userId, $platform, $rawNonce, $now, $resourceType);
        $saved = $this->sessions->save($session);

        return new CreatePickerSessionResult(
            pickerUrl: $pickerUrl,
            expiresAt: $saved->expiresAt,
            resourceType: $saved->resourceType,
        );
    }

    private function buildWebPickerUrl(string $rawNonce): string
    {
        return url('/picker/hosted?state=' . rawurlencode($rawNonce));
    }

    private function buildMobileAuthorizeUrl(string $rawNonce): string
    {
        $clientId = (string) config('services.google.picker_mobile_client_id');

        if ($clientId === '') {
            throw new \RuntimeException(
                'services.google.picker_mobile_client_id is not configured; cannot build mobile picker URL.'
            );
        }

        $redirectUri = url('/api/picker/mobile/callback');

        $params = [
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => self::MOBILE_PICKER_SCOPE,
            'trigger_onepick' => 'true',
            'prompt' => 'consent',
            'access_type' => 'online',
            'state' => $rawNonce,
        ];

        return self::GOOGLE_AUTHORIZE_ENDPOINT
            . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }
}
