<?php

declare(strict_types=1);

namespace App\Models;

/**
 * A vessel owned by a ferry operator account.
 */
final class Ferry
{
    public function __construct(
        public readonly int $id,
        public readonly int $operatorId,
        public readonly string $name,
        public readonly string $createdAt,
        /** Sum of the place limits of all cabins installed on this ferry. */
        public readonly int $seats = 0,
        /** Number of cabins installed on this ferry. */
        public readonly int $cabinCount = 0,
        /** Operator company name, present when the row was joined with users. */
        public readonly string $operatorName = '',
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['operator_id'],
            (string) $row['name'],
            (string) $row['created_at'],
            (int) ($row['seats'] ?? 0),
            (int) ($row['cabin_count'] ?? 0),
            (string) ($row['operator_name'] ?? ''),
        );
    }
}
