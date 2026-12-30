<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Database\Connection;
use App\Models\FerryConnection;
use PDO;
use RuntimeException;

final class FerryConnectionRepository
{
    public function __construct(private readonly Connection $connection)
    {
    }

    /**
     * The departures shown on the public connections page: the first $limit
     * crossings on or after $fromDate (no upper bound, so a date months or
     * years ahead still returns results) that have seating for at least
     * $minPassengers, in chronological order.
     *
     * @return list<FerryConnection>
     */
    public function findUpcoming(
        string $fromDate,
        int $minPassengers,
        int $limit = 25,
    ): array {
        $statement = $this->connection->pdo()->prepare(
            'SELECT k.id, k.ferry_id, k.departure_port, k.arrival_port,
                    k.departure_date, k.departure_time, k.arrival_time,
                    k.price, k.created_at,
                    f.name                          AS ferry_name,
                    u.name                          AS operator_name,
                    COALESCE(SUM(c.places), 0)::int AS seats
             FROM connections k
             JOIN ferries f ON f.id = k.ferry_id
             JOIN users u ON u.id = f.operator_id
             LEFT JOIN cabins c ON c.ferry_id = f.id
             WHERE k.departure_date >= :from_date
             GROUP BY k.id, f.name, u.name
             HAVING COALESCE(SUM(c.places), 0)::int >= :min_passengers
             ORDER BY k.departure_date, k.departure_time
             LIMIT :limit',
        );
        $statement->bindValue('from_date', $fromDate);
        $statement->bindValue('min_passengers', $minPassengers, PDO::PARAM_INT);
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->execute();
        $rows = $statement->fetchAll();

        return array_map(
            static fn (array $row): FerryConnection => FerryConnection::fromRow($row),
            $rows,
        );
    }

    /**
     * Crossings of the ferries owned by the given operator.
     *
     * @return list<FerryConnection>
     */
    public function findAllByOperator(int $operatorId): array
    {
        $statement = $this->connection->pdo()->prepare(
            'SELECT k.id, k.ferry_id, k.departure_port, k.arrival_port,
                    k.departure_date, k.departure_time, k.arrival_time,
                    k.price, k.created_at,
                    f.name                          AS ferry_name,
                    u.name                          AS operator_name,
                    COALESCE(SUM(c.places), 0)::int AS seats
             FROM connections k
             JOIN ferries f ON f.id = k.ferry_id
             JOIN users u ON u.id = f.operator_id
             LEFT JOIN cabins c ON c.ferry_id = f.id
             WHERE f.operator_id = :operator_id
             GROUP BY k.id, f.name, u.name
             ORDER BY k.departure_date, k.departure_time',
        );
        $statement->execute(['operator_id' => $operatorId]);
        $rows = $statement->fetchAll();

        return array_map(
            static fn (array $row): FerryConnection => FerryConnection::fromRow($row),
            $rows,
        );
    }

    /**
     * @throws RuntimeException when the insert does not return a row
     */
    public function create(
        int $ferryId,
        string $departurePort,
        string $arrivalPort,
        string $departureDate,
        string $departureTime,
        string $arrivalTime,
        float $price,
    ): FerryConnection {
        $statement = $this->connection->pdo()->prepare(
            'INSERT INTO connections
                 (ferry_id, departure_port, arrival_port,
                  departure_date, departure_time, arrival_time, price)
             VALUES
                 (:ferry_id, :departure_port, :arrival_port,
                  :departure_date, :departure_time, :arrival_time, :price)
             RETURNING id, ferry_id, departure_port, arrival_port,
                       departure_date, departure_time, arrival_time,
                       price, created_at',
        );
        $statement->execute([
            'ferry_id' => $ferryId,
            'departure_port' => $departurePort,
            'arrival_port' => $arrivalPort,
            'departure_date' => $departureDate,
            'departure_time' => $departureTime,
            'arrival_time' => $arrivalTime,
            'price' => $price,
        ]);
        $row = $statement->fetch();

        if ($row === false) {
            throw new RuntimeException('Connection insert did not return a row.');
        }

        return FerryConnection::fromRow($row);
    }

    /**
     * Deletes a crossing only when it belongs to a ferry of the given
     * operator, so an operator can never remove another operator's schedule.
     *
     * @return bool false when no connection matched
     */
    public function deleteById(int $id, int $operatorId): bool
    {
        $statement = $this->connection->pdo()->prepare(
            'DELETE FROM connections k
             USING ferries f
             WHERE k.id = :id
               AND k.ferry_id = f.id
               AND f.operator_id = :operator_id',
        );
        $statement->execute([
            'id' => $id,
            'operator_id' => $operatorId,
        ]);

        return $statement->rowCount() > 0;
    }
}
