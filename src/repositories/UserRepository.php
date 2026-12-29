<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Database\Connection;
use App\Models\User;
use RuntimeException;

final class UserRepository
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function findByEmail(string $email): ?User
    {
        $row = $this->findRowByEmail($email);

        return $row === false ? null : User::fromRow($row);
    }

    /**
     * Returns the user together with the stored password hash so the
     * authentication layer can verify credentials without exposing the hash
     * on the User model.
     *
     * @return array{user: User, password_hash: string}|null
     */
    public function findCredentialsByEmail(string $email): ?array
    {
        $row = $this->findRowByEmail($email);

        if ($row === false) {
            return null;
        }

        return [
            'user' => User::fromRow($row),
            'password_hash' => (string) $row['password_hash'],
        ];
    }

    public function create(string $name, string $email, string $passwordHash, string $role = 'USER'): User
    {
        $statement = $this->connection->pdo()->prepare(
            'INSERT INTO users (name, email, password_hash, role)
             VALUES (:name, :email, :password_hash, :role)
             RETURNING id, name, email, role, created_at',
        );
        $statement->execute([
            'name' => $name,
            'email' => $email,
            'password_hash' => $passwordHash,
            'role' => $role,
        ]);
        $row = $statement->fetch();

        if ($row === false) {
            throw new RuntimeException('User insert did not return a row.');
        }

        return User::fromRow($row);
    }

    /**
     * @return list<User>
     */
    public function findAllByRole(string $role): array
    {
        $statement = $this->connection->pdo()->prepare(
            'SELECT id, name, email, role, created_at
             FROM users
             WHERE role = :role
             ORDER BY LOWER(email)',
        );
        $statement->execute(['role' => $role]);
        $rows = $statement->fetchAll();

        return array_map(
            static fn (array $row): User => User::fromRow($row),
            $rows,
        );
    }

    /**
     * Deletes a user only when it carries the expected role, so the admin
     * panel can never remove an account outside of that role.
     */
    public function deleteById(int $id, string $role): bool
    {
        $statement = $this->connection->pdo()->prepare(
            'DELETE FROM users
             WHERE id = :id AND role = :role',
        );
        $statement->execute([
            'id' => $id,
            'role' => $role,
        ]);

        return $statement->rowCount() > 0;
    }

    /**
     * @return array<string, mixed>|false
     */
    private function findRowByEmail(string $email): array|false
    {
        $statement = $this->connection->pdo()->prepare(
            'SELECT id, name, email, password_hash, role, created_at
             FROM users
             WHERE LOWER(email) = LOWER(:email)
             LIMIT 1',
        );
        $statement->execute(['email' => $email]);

        return $statement->fetch();
    }
}
