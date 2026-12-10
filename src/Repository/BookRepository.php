<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Database;

/**
 * Veškerá práce s tabulkou books na jednom místě.
 * Controllery tak neobsahují SQL a dotazy jdou snadno upravit i otestovat.
 */
final class BookRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /**
     * Všechny knihy seřazené podle názvu (česká abeceda díky kolaci utf8mb4_czech_ci).
     *
     * @return list<array{id: int, title: string, author: string, year_published: int}>
     */
    public function findAll(): array
    {
        $statement = $this->db->pdo()->query(
            'SELECT id, title, author, year_published
             FROM books
             ORDER BY title, author'
        );

        return $statement->fetchAll();
    }

    /**
     * Jedna kniha se všemi údaji, nebo null, pokud neexistuje.
     *
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        $statement = $this->db->pdo()->prepare('SELECT * FROM books WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->fetch() ?: null;
    }
}
