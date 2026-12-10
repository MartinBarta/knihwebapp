<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Database;

/**
 * Práce s tabulkou users (uživatelé administrace).
 */
final class UserRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /**
     * @return array{id: int, username: string, password_hash: string}|null
     */
    public function findByUsername(string $username): ?array
    {
        $statement = $this->db->pdo()->prepare(
            'SELECT id, username, password_hash FROM users WHERE username = :username'
        );
        $statement->execute(['username' => $username]);

        return $statement->fetch() ?: null;
    }

    public function updatePasswordHash(int $id, string $hash): void
    {
        $statement = $this->db->pdo()->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $statement->execute(['hash' => $hash, 'id' => $id]);
    }
}
