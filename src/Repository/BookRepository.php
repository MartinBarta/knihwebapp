<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Database;
use PDO;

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
     * Počet knih odpovídajících hledání (pro stránkování).
     */
    public function count(BookListQuery $query): int
    {
        [$where, $params] = $this->searchCondition($query);

        $statement = $this->db->pdo()->prepare("SELECT COUNT(*) FROM books {$where}");
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }

    /**
     * Jedna stránka výpisu – vyhledané, seřazené a omezené na PER_PAGE knih.
     *
     * @return list<array{id: int, title: string, author: string, year_published: int}>
     */
    public function findPage(BookListQuery $query): array
    {
        [$where, $params] = $this->searchCondition($query);

        // Výraz řazení a směr pocházejí z pevného seznamu v BookListQuery, ne přímo z URL
        $statement = $this->db->pdo()->prepare(
            "SELECT id, title, author, year_published
             FROM books
             {$where}
             ORDER BY {$query->sortExpression()} {$query->sqlDirection()}, title, author
             LIMIT :limit OFFSET :offset"
        );

        foreach ($params as $name => $value) {
            $statement->bindValue($name, $value);
        }
        $statement->bindValue('limit', BookListQuery::PER_PAGE, PDO::PARAM_INT);
        $statement->bindValue('offset', $query->offset(), PDO::PARAM_INT);
        $statement->execute();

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

    /**
     * Podmínka WHERE pro hledání v názvu a autorovi.
     *
     * Kolace utf8mb4_unicode_ci ignoruje diakritiku i velikost písmen,
     * takže „capek“ najde i „Čapek“.
     *
     * @return array{0: string, 1: array<string, string>}
     */
    private function searchCondition(BookListQuery $query): array
    {
        if (!$query->isSearching()) {
            return ['', []];
        }

        // Znaky % a _ mají v LIKE zvláštní význam – hledáme je doslova
        $term = '%' . addcslashes($query->search, '%_\\') . '%';

        return [
            'WHERE title COLLATE utf8mb4_unicode_ci LIKE :title
                OR author COLLATE utf8mb4_unicode_ci LIKE :author',
            ['title' => $term, 'author' => $term],
        ];
    }
}
