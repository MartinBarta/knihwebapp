<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Připojení k databázi. Spojení se otevře až při prvním použití,
 * takže stránky, které databázi nepotřebují, se k ní vůbec nepřipojují.
 */
final class Database
{
    private ?PDO $pdo = null;

    public function __construct(
        private readonly string $dsn,
        private readonly string $user,
        private readonly string $password,
    ) {
    }

    /**
     * Vytvoří připojení z proměnných prostředí (nastavuje je docker-compose.yml).
     */
    public static function fromEnvironment(): self
    {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=utf8mb4',
            getenv('DB_HOST') ?: 'localhost',
            getenv('DB_NAME') ?: 'knihovna',
        );

        return new self($dsn, getenv('DB_USER') ?: 'root', getenv('DB_PASSWORD') ?: '');
    }

    public function pdo(): PDO
    {
        return $this->pdo ??= new PDO($this->dsn, $this->user, $this->password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Skutečné prepared statements na straně databáze
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
}
