<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ValidationException;
use App\Models\FerryConnection;
use App\Repositories\FerryConnectionRepository;
use App\Repositories\FerryRepository;
use DateTimeImmutable;
use PDOException;

/**
 * Creates and deletes ferry connections from the operator panel.
 * Only connections of the operator's own ferries can be managed.
 */
final class ConnectionService
{
    private const PORT_MAX_LENGTH = 120;
    private const PRICE_MAX = 100000;

    public function __construct(
        private readonly FerryConnectionRepository $connections,
        private readonly FerryRepository $ferries,
    ) {
    }

    /**
     * @param array<string, mixed> $input
     *
     * @throws ValidationException
     */
    public function create(array $input, int $operatorId): FerryConnection
    {
        $ferryId = (int) ($input['ferry_id'] ?? 0);
        $departurePort = trim((string) ($input['departure_port'] ?? ''));
        $arrivalPort = trim((string) ($input['arrival_port'] ?? ''));
        $departureDate = trim((string) ($input['departure_date'] ?? ''));
        $departureTime = trim((string) ($input['departure_time'] ?? ''));
        $arrivalTime = trim((string) ($input['arrival_time'] ?? ''));
        $priceRaw = trim((string) ($input['price'] ?? ''));

        $errors = $this->validate(
            $ferryId,
            $departurePort,
            $arrivalPort,
            $departureDate,
            $departureTime,
            $arrivalTime,
            $priceRaw,
            $operatorId,
        );

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        try {
            return $this->connections->create(
                $ferryId,
                $departurePort,
                $arrivalPort,
                $departureDate,
                $departureTime,
                $arrivalTime,
                (float) $priceRaw,
            );
        } catch (PDOException $exception) {
            // A ferry cannot leave the same port twice at the same moment.
            if ($exception->getCode() === '23505') {
                throw new ValidationException([
                    'form' => 'This ferry already has a departure from that port at that time.',
                ]);
            }

            throw $exception;
        }
    }

    /**
     * Returns false when no connection of this operator matched the given id.
     */
    public function delete(int $id, int $operatorId): bool
    {
        return $this->connections->deleteById($id, $operatorId);
    }

    /**
     * @return array<string, string>
     */
    private function validate(
        int $ferryId,
        string $departurePort,
        string $arrivalPort,
        string $departureDate,
        string $departureTime,
        string $arrivalTime,
        string $priceRaw,
        int $operatorId,
    ): array {
        $errors = [];

        if ($ferryId <= 0 || $this->ferries->findByIdForOperator($ferryId, $operatorId) === null) {
            $errors['ferry_id'] = 'Choose one of your ferries.';
        } elseif (!$this->ferryHasCabins($ferryId)) {
            $errors['ferry_id'] = 'Add at least one cabin to the selected ferry first.';
        }

        foreach (['departure_port' => $departurePort, 'arrival_port' => $arrivalPort] as $field => $port) {
            if ($port === '') {
                $errors[$field] = 'Enter the port name.';
            } elseif (mb_strlen($port) > self::PORT_MAX_LENGTH) {
                $errors[$field] = sprintf('The port name must be at most %d characters long.', self::PORT_MAX_LENGTH);
            }
        }

        // Only compare the ports when both of them are usable.
        if (!isset($errors['departure_port'], $errors['arrival_port'])
            && mb_strtolower($departurePort) === mb_strtolower($arrivalPort)
        ) {
            $errors['arrival_port'] = 'The arrival port must differ from the departure port.';
        }

        if ($departureDate === '') {
            $errors['departure_date'] = 'Choose the departure date.';
        } elseif (DateTimeImmutable::createFromFormat('!Y-m-d', $departureDate) === false) {
            $errors['departure_date'] = 'Enter a valid date.';
        } else {
            $today = new DateTimeImmutable('today');

            if (DateTimeImmutable::createFromFormat('!Y-m-d', $departureDate) < $today) {
                $errors['departure_date'] = 'The departure date cannot be in the past.';
            }
        }

        if ($departureTime === '' || DateTimeImmutable::createFromFormat('!H:i', $departureTime) === false) {
            $errors['departure_time'] = 'Enter a valid departure time.';
        }

        if ($arrivalTime === '' || DateTimeImmutable::createFromFormat('!H:i', $arrivalTime) === false) {
            $errors['arrival_time'] = 'Enter a valid arrival time.';
        }

        if ($priceRaw === '' || filter_var($priceRaw, FILTER_VALIDATE_FLOAT) === false) {
            $errors['price'] = 'Enter the price as a number, for example 48 or 48.50.';
        } elseif ((float) $priceRaw < 0) {
            $errors['price'] = 'The price cannot be negative.';
        } elseif ((float) $priceRaw > self::PRICE_MAX) {
            $errors['price'] = 'The price is too high.';
        }

        return $errors;
    }

    private function ferryHasCabins(int $ferryId): bool
    {
        foreach ($this->ferries->findAllWithCabins() as $ferry) {
            if ($ferry->id === $ferryId) {
                return true;
            }
        }

        return false;
    }
}
