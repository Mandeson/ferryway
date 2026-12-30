<?php

declare(strict_types=1);

namespace App\Models;

/**
 * A single scheduled crossing of a ferry between two ports.
 *
 * Named FerryConnection to avoid confusion with App\Database\Connection.
 */
final class FerryConnection
{
    public function __construct(
        public readonly int $id,
        public readonly int $ferryId,
        public readonly string $departurePort,
        public readonly string $arrivalPort,
        /** Date as YYYY-MM-DD. */
        public readonly string $departureDate,
        /** Time as HH:MM. */
        public readonly string $departureTime,
        /** Time as HH:MM; assumed to be on the same day as the departure. */
        public readonly string $arrivalTime,
        public readonly float $price,
        public readonly string $createdAt,
        /** Ferry name, present when the row was joined with ferries. */
        public readonly string $ferryName = '',
        /** Operator company name, present when the row was joined with users. */
        public readonly string $operatorName = '',
        /** Available seats: the sum of the ferry's cabin place limits. */
        public readonly int $seats = 0,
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
            (string) $row['departure_port'],
            (string) $row['arrival_port'],
            (string) $row['departure_date'],
            (string) $row['departure_time'],
            (string) $row['arrival_time'],
            (float) $row['price'],
            (string) $row['created_at'],
            (string) ($row['ferry_name'] ?? ''),
            (string) ($row['operator_name'] ?? ''),
            (int) ($row['seats'] ?? 0),
        );
    }

    /**
     * Crossing duration in minutes, assuming arrival happens on the same day
     * as the departure (an earlier arrival time means the crossing ends the
     * following day).
     */
    public function durationMinutes(): int
    {
        $departure = strtotime($this->departureDate . ' ' . $this->departureTime);
        $arrival = strtotime($this->departureDate . ' ' . $this->arrivalTime);

        if ($departure === false || $arrival === false) {
            return 0;
        }

        if ($arrival <= $departure) {
            $arrival += 86400; // seconds in a day — the crossing ends the next day
        }

        return (int) round(($arrival - $departure) / 60);
    }

    /**
     * Human readable duration, e.g. "2h 15m".
     */
    public function durationLabel(): string
    {
        $minutes = $this->durationMinutes();
        $hours = intdiv($minutes, 60);
        $remainder = $minutes % 60;

        if ($hours === 0) {
            return $remainder . 'm';
        }

        if ($remainder === 0) {
            return $hours . 'h';
        }

        return $hours . 'h ' . $remainder . 'm';
    }
}
