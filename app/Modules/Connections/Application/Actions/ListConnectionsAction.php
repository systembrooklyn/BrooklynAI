<?php

namespace App\Modules\Connections\Application\Actions;

use App\Modules\Connections\Application\DTOs\ConnectionData;
use App\Modules\Connections\Core\Repositories\ConnectionRepository;
use App\Modules\Integrations\Application\Services\CapabilityScopeMap;

final class ListConnectionsAction
{
    public function __construct(
        private readonly ConnectionRepository $connections,
        private readonly CapabilityScopeMap $capabilities,
    ) {}

    /**
     * @return array<int, ConnectionData>
     */
    public function execute(int $userId): array
    {
        return array_map(
            fn ($c) => ConnectionData::fromEntity(
                $c,
                $this->capabilities->capabilitiesForScopes($c->scopes),
            ),
            $this->connections->listForUser($userId),
        );
    }
}
