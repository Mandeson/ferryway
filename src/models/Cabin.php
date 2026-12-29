<?php

declare(strict_types=1);

namespace App\Models;

/**
 * A cabin class installed on a ferry. The place limit of every cabin of a
 * ferry together forms the seating capacity used on the connections page.
 */
final class Cabin
{
    public function __construct(
        public readonly int $id,
        public readonly int $ferryId,
        public readonly string $name,
        public readonly int $places,
        public readonly float $price,
        public readonly string $createdAt,
        /** Ferry name, present when the row was joined with ferries. */
        public readonly string $ferryName = '',
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['ferry_id'],
            (string) $row['name'],
            (int) $row['places'],
            (float) $row['price'],
            (string) $row['created_at'],
            (string) ($row['ferry_name'] ?? ''),
        );
    }
}
