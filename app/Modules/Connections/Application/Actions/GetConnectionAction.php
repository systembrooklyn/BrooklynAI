<?php

namespace App\Modules\Connections\Application\Actions;

use App\Modules\Connections\Application\DTOs\ConnectionData;
use App\Modules\Connections\Core\Exceptions\ConnectionNotFoundException;
use App\Modules\Connections\Core\Repositories\ConnectionRepository;
use App\Modules\Integrations\Application\Services\CapabilityScopeMap;

final class GetConnectionAction
{
    public function __construct(
        private readonly ConnectionRepository $connections,
        private readonly CapabilityScopeMap $capabilities,
    ) {}

    /**
     * @throws ConnectionNotFoundException
     */
    public function execute(int $userId, int $connectionId): ConnectionData
    {
        $connection = $this->connections->findForUser($userId, $connectionId);

        if ($connection === null) {
            throw ConnectionNotFoundException::forUser($userId, $connectionId);
        }

        return ConnectionData::fromEntity(
            $connection,
            $this->capabilities->capabilitiesForScopes($connection->scopes),
        );
    }
}
