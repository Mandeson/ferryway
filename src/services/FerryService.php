<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ValidationException;
use App\Models\Cabin;
use App\Models\Ferry;
use App\Repositories\CabinRepository;
use App\Repositories\FerryRepository;
use PDOException;

/**
 * Creates and deletes ferries and their cabins from the operator panel.
 * Every operation is scoped to the currently logged-in operator account.
 */
final class FerryService
{
    private const NAME_MIN_LENGTH = 2;
    private const NAME_MAX_LENGTH = 120;
    private const PLACES_MIN = 1;
    private const PLACES_MAX = 1000;
    private const PRICE_MAX = 100000;

    public function __construct(
        private readonly FerryRepository $ferries,
        private readonly CabinRepository $cabins,
    ) {
    }

    /**
     * @param array<string, mixed> $input
     *
     * @throws ValidationException
     */
    public function createFerry(array $input, int $operatorId): Ferry
    {
        $name = trim((string) ($input['name'] ?? ''));
        $errors = $this->validateFerryName($name);

        if ($errors === []) {
            foreach ($this->ferries->findAllByOperator($operatorId) as $existing) {
                if (mb_strtolower($existing->name) === mb_strtolower($name)) {
                    $errors['name'] = 'You already have a ferry with this name.';

                    break;
                }
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        try {
            return $this->ferries->create($operatorId, $name);
        } catch (PDOException $exception) {
            // Race between the pre-check and the insert.
            if ($exception->getCode() === '23505') {
                throw new ValidationException([
                    'name' => 'You already have a ferry with this name.',
                ]);
            }

            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $input
     *
     * @throws ValidationException
     */
    public function createCabin(array $input, int $ferryId, int $operatorId): Cabin
    {
        if ($this->ferries->findByIdForOperator($ferryId, $operatorId) === null) {
            throw new ValidationException([
                'form' => 'This ferry does not exist or is not yours.',
            ]);
        }

        $name = trim((string) ($input['name'] ?? ''));
        $placesRaw = trim((string) ($input['places'] ?? ''));
        $priceRaw = trim((string) ($input['price'] ?? ''));

        $errors = $this->validateCabin($name, $placesRaw, $priceRaw);

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        $places = (int) $placesRaw;
        $price = $priceRaw === '' ? 0.0 : (float) $priceRaw;

        try {
            return $this->cabins->create($ferryId, $name, $places, $price);
        } catch (PDOException $exception) {
            // Race between the pre-check and the insert.
            if ($exception->getCode() === '23505') {
                throw new ValidationException([
                    'cabin_name' => 'This ferry already has a cabin with this name.',
                ]);
            }

            throw $exception;
        }
    }

    /**
     * Returns false when no ferry of this operator matched the given id.
     */
    public function deleteFerry(int $id, int $operatorId): bool
    {
        return $this->ferries->deleteById($id, $operatorId);
    }

    /**
     * Returns false when no cabin of this operator matched the given id.
     */
    public function deleteCabin(int $id, int $operatorId): bool
    {
        return $this->cabins->deleteById($id, $operatorId);
    }

    /**
     * @return array<string, string>
     */
    private function validateFerryName(string $name): array
    {
        if ($name === '') {
            return ['name' => 'Enter the ferry name.'];
        }

        if (mb_strlen($name) < self::NAME_MIN_LENGTH || mb_strlen($name) > self::NAME_MAX_LENGTH) {
            return [
                'name' => sprintf(
                    'The name must be between %d and %d characters.',
                    self::NAME_MIN_LENGTH,
                    self::NAME_MAX_LENGTH,
                ),
            ];
        }

        return [];
    }

    /**
     * Cabin errors are namespaced with the "cabin_" prefix so they do not
     * collide with the ferry form's "name" field on the panel.
     *
     * @return array<string, string>
     */
    private function validateCabin(string $name, string $placesRaw, string $priceRaw): array
    {
        $errors = [];

        if ($name === '') {
            $errors['cabin_name'] = 'Enter the cabin name.';
        } elseif (mb_strlen($name) > self::NAME_MAX_LENGTH) {
            $errors['cabin_name'] = sprintf('The name must be at most %d characters long.', self::NAME_MAX_LENGTH);
        }

        if ($placesRaw === '' || filter_var($placesRaw, FILTER_VALIDATE_INT) === false) {
            $errors['cabin_places'] = 'Enter the number of places as a whole number.';
        } elseif ((int) $placesRaw < self::PLACES_MIN || (int) $placesRaw > self::PLACES_MAX) {
            $errors['cabin_places'] = sprintf(
                'The place count must be between %d and %d.',
                self::PLACES_MIN,
                self::PLACES_MAX,
            );
        }

        if ($priceRaw !== '' && filter_var($priceRaw, FILTER_VALIDATE_FLOAT) === false) {
            $errors['cabin_price'] = 'Enter the price as a number, for example 36 or 36.50.';
        } elseif ($priceRaw !== '' && (float) $priceRaw < 0) {
            $errors['cabin_price'] = 'The price cannot be negative.';
        } elseif ($priceRaw !== '' && (float) $priceRaw > self::PRICE_MAX) {
            $errors['cabin_price'] = 'The price is too high.';
        }

        return $errors;
    }
}
