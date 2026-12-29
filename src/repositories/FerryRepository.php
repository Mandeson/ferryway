<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Database\Connection;
use App\Models\Ferry;
use RuntimeException;

final class FerryRepository
{
    public function __construct(private readonly Connection $connection)
    {
    }

    /**
     * All ferries of the given operator, with cabin count and total seats.
     *
     * @return list<Ferry>
     */
    public function findAllByOperator(int $operatorId): array
    {
        $statement = $this->connection->pdo()->prepare(
            'SELECT f.id, f.operator_id, f.name, f.created_at,
                    COALESCE(SUM(c.places), 0)::int AS seats,
                    COUNT(c.id)::int                AS cabin_count
             FROM ferries f
             LEFT JOIN cabins c ON c.ferry_id = f.id
             WHERE f.operator_id = :operator_id
             GROUP BY f.id
             ORDER BY LOWER(f.name)',
        );
        $statement->execute(['operator_id' => $operatorId]);
        $rows = $statement->fetchAll();

        return array_map(
            static fn (array $row): Ferry => Ferry::fromRow($row),
            $rows,
        );
    }

    /**
     * Ferries with at least one cabin — only these can carry a connection.
     *
     * @return list<Ferry>
     */
    public function findAllWithCabins(): array
    {
        $rows = $this->connection->pdo()->query(
            'SELECT f.id, f.operator_id, f.name, f.created_at,
                    COALESCE(SUM(c.places), 0)::int AS seats,
                    COUNT(c.id)::int                AS cabin_count
             FROM ferries f
             JOIN cabins c ON c.ferry_id = f.id
             GROUP BY f.id
             ORDER BY LOWER(f.name)',
        )->fetchAll();

        return array_map(
            static fn (array $row): Ferry => Ferry::fromRow($row),
            $rows,
        );
    }

    public function findByIdForOperator(int $id, int $operatorId): ?Ferry
    {
        $statement = $this->connection->pdo()->prepare(
            'SELECT id, operator_id, name, created_at
             FROM ferries
             WHERE id = :id AND operator_id = :operator_id',
        );
        $statement->execute(['id' => $id, 'operator_id' => $operatorId]);
        $row = $statement->fetch();

        return $row === false ? null : Ferry::fromRow($row);
    }

    /**
     * @throws RuntimeException when the insert does not return a row
     */
    public function create(int $operatorId, string $name): Ferry
    {
        $statement = $this->connection->pdo()->prepare(
            'INSERT INTO ferries (operator_id, name)
             VALUES (:operator_id, :name)
             RETURNING id, operator_id, name, created_at',
        );
        $statement->execute([
            'operator_id' => $operatorId,
            'name' => $name,
        ]);
        $row = $statement->fetch();

        if ($row === false) {
            throw new RuntimeException('Ferry insert did not return a row.');
        }

        return Ferry::fromRow($row);
    }

    /**
     * Deletes a ferry only when it belongs to the given operator; cabins and
     * connections disappear through the foreign key cascade.
     *
     * @return bool false when no ferry matched
     */
    public function deleteById(int $id, int $operatorId): bool
    {
        $statement = $this->connection->pdo()->prepare(
            'DELETE FROM ferries
             WHERE id = :id AND operator_id = :operator_id',
        );
        $statement->execute([
            'id' => $id,
            'operator_id' => $operatorId,
        ]);

        return $statement->rowCount() > 0;
    }
}
