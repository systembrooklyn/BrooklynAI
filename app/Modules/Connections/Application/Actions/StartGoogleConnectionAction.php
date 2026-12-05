<?php

namespace App\Modules\Connections\Application\Actions;

use App\Modules\Connections\Core\Contracts\OAuthGateway;
use App\Modules\Connections\Core\Entities\OAuthState;
use App\Modules\Connections\Core\Repositories\ConnectionRepository;
use App\Modules\Connections\Core\Repositories\OAuthStateRepository;
use App\Modules\Integrations\Application\Services\CapabilityScopeMap;
use DateTimeImmutable;

final class StartGoogleConnectionAction
{
    public const PROVIDER = 'google';

    public const SCOPES = ['openid', 'email', 'profile'];

    public function __construct(
        private readonly OAuthStateRepository $states,
        private readonly OAuthGateway $google,
        private readonly CapabilityScopeMap $capabilities,
        private readonly ConnectionRepository $connections,
    ) {}

    public function execute(
        int $userId,
        ?string $capability = null,
        string $platform = OAuthState::PLATFORM_WEB,
    ): string {
        $existingConnections = $this->connections->listForUser($userId);
        $allowedApiScopes = $this->capabilities->allowedApiScopes();

        $scopes = self::SCOPES;

        if ($capability !== null) {
            $scopes = array_merge(
                $scopes,
                $this->capabilities->resolve($capability),
            );
        }

        // Incremental authorization: a Google connection row holds ONE
        // token set for the account, so adding a capability must
        // re-request the API scopes the account already granted us.
        // Requesting only the new capability's scope made Google issue
        // a token for that scope alone, and the callback then saved
        // those granted scopes over the row — connecting Gmail erased
        // drive.file (and vice versa). Only allowlisted scopes are
        // carried over, never a stray previously-granted scope.
        foreach ($existingConnections as $connection) {
            if ($connection->provider !== self::PROVIDER) {
                continue;
            }

            $scopes = array_merge(
                $scopes,
                array_intersect($connection->scopes, $allowedApiScopes),
            );
        }

        $scopes = array_values(array_unique($scopes));

        $state = OAuthState::generate(
            userId: $userId,
            provider: self::PROVIDER,
            scopes: $scopes,
            now: new DateTimeImmutable,
            platform: $platform,
        );

        $this->states->save($state);

        // Force the consent screen when a fresh refresh token covering
        // the full requested scope set is needed: first Google
        // connection, a connection missing its refresh token, or a
        // requested API scope no existing connection covers yet (a
        // capability being added). Otherwise keep the smooth
        // account-picker-only flow.
        $apiScopes = array_values(array_diff($scopes, self::SCOPES));
        $hasGoogleConnection = false;
        $covered = false;
        $prompt = 'select_account';

        foreach ($existingConnections as $connection) {
            if ($connection->provider !== self::PROVIDER) {
                continue;
            }

            $hasGoogleConnection = true;

            if ($connection->credentials->refreshToken === null) {
                $prompt = 'consent select_account';
            }

            if (empty(array_diff($apiScopes, $connection->scopes))) {
                $covered = true;
            }
        }

        if (! $hasGoogleConnection || ! $covered) {
            $prompt = 'consent select_account';
        }

        return $this->google->buildAuthorizationUrl($state->state, $scopes, $prompt);
    }
}
