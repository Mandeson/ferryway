<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database\Connection;
use App\Models\FerryConnection;
use App\Repositories\FerryConnectionRepository;
use DateTimeImmutable;

final class ConnectionsController extends AppController
{
    /** How many departures the JSON endpoint returns per request. */
    private const LIST_LIMIT = 25;

    /** Passenger bounds accepted by the passenger filter. */
    private const MIN_PASSENGERS = 1;
    private const MAX_PASSENGERS = 8;

    private const PASSENGERS_DEFAULT = 2;

    /**
     * The connections page is a shell: connections.js fetches the list from
     * the JSON endpoint below and renders it, so only the current date is
     * needed to pre-fill the "After" date filter.
     */
    public function index(): void
    {
        $this->render('connections', [
            'pageTitle' => 'Connections',
            'today' => date('Y-m-d'),
        ]);
    }

    /**
     * GET /connections/data?date=YYYY-MM-DD&passengers=N
     *
     * The first 25 departures on or after the given date (today when the
     * parameter is missing) with seating for the given number of passengers.
     * Malformed parameters are answered with a controlled 400 instead of
     * being silently corrected.
     */
    public function data(): void
    {
        $today = date('Y-m-d');
        $date = $this->readDate($today);
        $passengers = $this->readPassengers();

        $connections = $this->connectionRepository()
            ->findUpcoming($date, $passengers, self::LIST_LIMIT);

        [$cheapestId, $fastestId] = $this->badgeIds($connections);

        $ports = [];
        $payload = [];

        foreach ($connections as $connection) {
            $ports[$connection->departurePort] = true;
            $payload[] = $this->present($connection, $cheapestId, $fastestId);
        }

        $ports = array_keys($ports);
        natcasesort($ports);

        $this->json([
            'today' => $today,
            'date' => $date,
            'passengers' => $passengers,
            'ports' => array_values($ports),
            'connections' => $payload,
        ]);
    }

    /**
     * The requested departure date: absent or empty (a cleared date input)
     * means "today", anything that is not a real YYYY-MM-DD date is a
     * client error.
     */
    private function readDate(string $today): string
    {
        $raw = $_GET['date'] ?? '';

        if (!is_string($raw)) {
            $this->json(['error' => 'The "date" parameter must be a string in YYYY-MM-DD format.'], 400);
        }

        if ($raw === '') {
            return $today;
        }

        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $raw);

        // The round trip rejects both malformed strings (2027-13-45) and
        // trailing garbage (2027-05-22x) that createFromFormat would accept.
        if ($parsed === false || $parsed->format('Y-m-d') !== $raw) {
            $this->json(['error' => 'The "date" parameter must be a valid date in YYYY-MM-DD format.'], 400);
        }

        return $raw;
    }

    /**
     * The requested party size: absent means the default of 2, anything
     * outside the supported 1-8 range is a client error.
     */
    private function readPassengers(): int
    {
        $raw = $_GET['passengers'] ?? (string) self::PASSENGERS_DEFAULT;

        if (!is_string($raw) || preg_match('/^\d+$/', $raw) !== 1) {
            $this->json(['error' => 'The "passengers" parameter must be an integer.'], 400);
        }

        $passengers = (int) $raw;

        if ($passengers < self::MIN_PASSENGERS || $passengers > self::MAX_PASSENGERS) {
            $this->json(
                ['error' => sprintf(
                    'The "passengers" parameter must be between %d and %d.',
                    self::MIN_PASSENGERS,
                    self::MAX_PASSENGERS,
                )],
                400,
            );
        }

        return $passengers;
    }

    /**
     * Ids of the cheapest and the quickest crossing in the result set —
     * the two badges shown on the cards.
     *
     * @param list<FerryConnection> $connections
     * @return array{0: int|null, 1: int|null}
     */
    private function badgeIds(array $connections): array
    {
        if ($connections === []) {
            return [null, null];
        }

        $cheapest = $connections[0];
        $fastest = $connections[0];

        foreach ($connections as $connection) {
            if ($connection->price < $cheapest->price) {
                $cheapest = $connection;
            }

            if ($connection->durationMinutes() < $fastest->durationMinutes()) {
                $fastest = $connection;
            }
        }

        return [$cheapest->id, $fastest->id];
    }

    /**
     * One crossing as a plain array for the JSON response; presentation
     * formats (port codes, dates) are resolved here so the browser side
     * only has to render them.
     *
     * @return array<string, mixed>
     */
    private function present(FerryConnection $connection, ?int $cheapestId, ?int $fastestId): array
    {
        $timestamp = strtotime($connection->departureDate);

        return [
            'id' => $connection->id,
            'departurePort' => $connection->departurePort,
            'arrivalPort' => $connection->arrivalPort,
            'departureCode' => $this->portCode($connection->departurePort),
            'arrivalCode' => $this->portCode($connection->arrivalPort),
            'departureDate' => $connection->departureDate,
            'dateChip' => $timestamp === false ? '' : date('D, d M Y', $timestamp),
            'dateShort' => $timestamp === false ? '' : date('D, d M', $timestamp),
            'dateLong' => $timestamp === false ? '' : date('l, d M Y', $timestamp),
            'departureTime' => substr($connection->departureTime, 0, 5),
            'arrivalTime' => substr($connection->arrivalTime, 0, 5),
            'durationLabel' => $connection->durationLabel(),
            'price' => $connection->price,
            'seats' => $connection->seats,
            'ferryName' => $connection->ferryName,
            'operatorName' => $connection->operatorName,
            'isCheapest' => $connection->id === $cheapestId,
            'isFastest' => $connection->id === $fastestId,
            'isLowSeats' => $connection->seats <= 10,
        ];
    }

    /** Three-letter airport-style code, e.g. "Harbor Bay" -> "HAR". */
    private function portCode(string $port): string
    {
        return strtoupper(substr(str_replace(' ', '', $port), 0, 3));
    }

    private function connectionRepository(): FerryConnectionRepository
    {
        return new FerryConnectionRepository(Connection::fromEnvironment());
    }
}
