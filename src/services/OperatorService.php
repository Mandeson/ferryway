<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ValidationException;
use App\Models\User;
use App\Repositories\UserRepository;
use PDOException;

/**
 * Creates and deletes ferry operator accounts from the admin panel.
 * Each operator is a regular user account with the FERRY_OPERATOR role.
 */
final class OperatorService
{
    public const ROLE = 'FERRY_OPERATOR';
    private const NAME_MIN_LENGTH = 2;
    private const NAME_MAX_LENGTH = 120;
    private const EMAIL_MAX_LENGTH = 255;
    private const PASSWORD_MIN_LENGTH = 8;
    private const PASSWORD_MAX_BYTES = 72; // bcrypt truncates beyond 72 bytes

    public function __construct(private readonly UserRepository $users)
    {
    }

    /**
     * @param array<string, mixed> $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        $name = trim((string) ($input['name'] ?? ''));
        $email = mb_strtolower(trim((string) ($input['email'] ?? '')));
        $password = (string) ($input['password'] ?? '');
        $confirmation = (string) ($input['password_confirmation'] ?? '');

        $errors = $this->validate($name, $email, $password, $confirmation);

        if ($errors === [] && $this->users->findByEmail($email) !== null) {
            $errors['email'] = 'An account with this email address already exists.';
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        try {
            return $this->users->create($name, $email, $passwordHash, self::ROLE);
        } catch (PDOException $exception) {
            // Race between the pre-check and the insert.
            if ($exception->getCode() === '23505') {
                throw new ValidationException([
                    'email' => 'An account with this email address already exists.',
                ]);
            }

            throw $exception;
        }
    }

    /**
     * Returns false when no operator matched the given id.
     */
    public function delete(int $id): bool
    {
        return $this->users->deleteById($id, self::ROLE);
    }

    /**
     * @return array<string, string>
     */
    private function validate(
        string $name,
        string $email,
        string $password,
        string $confirmation,
    ): array {
        $errors = [];

        if ($name === '') {
            $errors['name'] = 'Enter the operator name.';
        } elseif (mb_strlen($name) < self::NAME_MIN_LENGTH || mb_strlen($name) > self::NAME_MAX_LENGTH) {
            $errors['name'] = sprintf(
                'The name must be between %d and %d characters.',
                self::NAME_MIN_LENGTH,
                self::NAME_MAX_LENGTH,
            );
        } elseif (preg_match("/^[\p{L}\p{M}]+(?:[ .'’-][\p{L}\p{M}]+)*$/u", $name) !== 1) {
            $errors['name'] = 'Use letters, spaces, apostrophes, hyphens or dots only.';
        }

        if ($email === '') {
            $errors['email'] = 'Enter an email address.';
        } elseif (mb_strlen($email) > self::EMAIL_MAX_LENGTH || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Enter a valid email address.';
        }

        if ($password === '') {
            $errors['password'] = 'Enter a password.';
        } elseif (mb_strlen($password) < self::PASSWORD_MIN_LENGTH) {
            $errors['password'] = sprintf(
                'The password must be at least %d characters long.',
                self::PASSWORD_MIN_LENGTH,
            );
        } elseif (strlen($password) > self::PASSWORD_MAX_BYTES) {
            $errors['password'] = 'The password is too long.';
        }

        if ($confirmation !== $password) {
            $errors['password_confirmation'] = 'Passwords do not match.';
        }

        return $errors;
    }
}
