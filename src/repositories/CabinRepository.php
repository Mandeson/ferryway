<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Database\Connection;
use App\Models\Cabin;
use RuntimeException;

final class CabinRepository
{
    public function __construct(private readonly Connection $connection)
    {
    }

    /**
     * All cabins of the given ferry, cheapest first.
     *
     * @return list<Cabin>
     */
    public function findAllByFerry(int $ferryId): array
    {
        $statement = $this->connection->pdo()->prepare(
            'SELECT id, ferry_id, name, places, price, created_at
             FROM cabins
             WHERE ferry_id = :ferry_id
             ORDER BY price, LOWER(name)',
        );
        $statement->execute(['ferry_id' => $ferryId]);
        $rows = $statement->fetchAll();

        return array_map(
            static fn (array $row): Cabin => Cabin::fromRow($row),
            $rows,
        );
    }

    /**
     * Cabins of every ferry owned by the given operator, grouped by ferry.
     *
     * @return array<int, list<Cabin>> keyed by ferry id
     */
    public function findAllByOperator(int $operatorId): array
    {
        $statement = $this->connection->pdo()->prepare(
            'SELECT c.id, c.ferry_id, c.name, c.places, c.price, c.created_at
             FROM cabins c
             JOIN ferries f ON f.id = c.ferry_id
             WHERE f.operator_id = :operator_id
             ORDER BY c.price, LOWER(c.name)',
        );
        $statement->execute(['operator_id' => $operatorId]);
        $rows = $statement->fetchAll();

        $grouped = [];

        foreach ($rows as $row) {
            $cabin = Cabin::fromRow($row);
            $grouped[$cabin->ferryId][] = $cabin;
        }

        return $grouped;
    }

    /**
     * @throws RuntimeException when the insert does not return a row
     */
    public function create(int $ferryId, string $name, int $places, float $price): Cabin
    {
        $statement = $this->connection->pdo()->prepare(
            'INSERT INTO cabins (ferry_id, name, places, price)
             VALUES (:ferry_id, :name, :places, :price)
             RETURNING id, ferry_id, name, places, price, created_at',
        );
        $statement->execute([
            'ferry_id' => $ferryId,
            'name' => $name,
            'places' => $places,
            'price' => $price,
        ]);
        $row = $statement->fetch();

        if ($row === false) {
            throw new RuntimeException('Cabin insert did not return a row.');
        }

        return Cabin::fromRow($row);
    }

    /**
     * Deletes a cabin only when it belongs to a ferry of the given operator,
     * so an operator can never remove another operator's capacity.
     *
     * @return bool false when no cabin matched
     */
    public function deleteById(int $id, int $operatorId): bool
    {
        $statement = $this->connection->pdo()->prepare(
            'DELETE FROM cabins c
             USING ferries f
             WHERE c.id = :id
               AND c.ferry_id = f.id
               AND f.operator_id = :operator_id',
        );
        $statement->execute([
            'id' => $id,
            'operator_id' => $operatorId,
        ]);

        return $statement->rowCount() > 0;
    }
}
