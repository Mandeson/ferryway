<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database\Connection;
use App\Models\FerryConnection;
use App\Repositories\FerryConnectionRepository;

final class ConnectionsController extends AppController
{
    public function index(): void
    {
        $connections = $this->connectionRepository()->findAllForPublic();

        // Departure ports for the filter, collected from the actual data.
        $ports = array_map(
            static fn (FerryConnection $connection): string => $connection->departurePort,
            $connections,
        );
        $ports = array_values(array_unique($ports));
        natcasesort($ports);
        $ports = array_values($ports);

        $this->render('connections', [
            'pageTitle' => 'Connections',
            'connections' => $connections,
            'departurePorts' => $ports,
        ]);
    }

    private function connectionRepository(): FerryConnectionRepository
    {
        return new FerryConnectionRepository(Connection::fromEnvironment());
    }
}
