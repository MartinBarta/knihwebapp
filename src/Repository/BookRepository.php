<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Database;
use PDO;
use Throwable;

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
     * @return list<array{id: int, title: string, author: string, year_published: int, rating: ?int, created_at: string}>
     */
    public function findPage(BookListQuery $query): array
    {
        return $this->findMatching($query, BookListQuery::PER_PAGE, $query->offset());
    }

    /**
     * Všechny knihy odpovídající hledání, bez stránkování – pro tisk seznamu.
     *
     * @return list<array{id: int, title: string, author: string, year_published: int, rating: ?int, created_at: string}>
     */
    public function findAllMatching(BookListQuery $query): array
    {
        return $this->findMatching($query);
    }

    /**
     * @return list<array{id: int, title: string, author: string, year_published: int, rating: ?int, created_at: string}>
     */
    private function findMatching(BookListQuery $query, ?int $limit = null, int $offset = 0): array
    {
        [$where, $params] = $this->searchCondition($query);
        $limitSql = $limit !== null ? 'LIMIT :limit OFFSET :offset' : '';

        // Výraz řazení a směr pocházejí z pevného seznamu v BookListQuery, ne přímo z URL
        $statement = $this->db->pdo()->prepare(
            "SELECT id, title, author, year_published, rating, created_at
             FROM books
             {$where}
             ORDER BY {$query->sortExpression()} {$query->sqlDirection()}, title, author
             {$limitSql}"
        );

        foreach ($params as $name => $value) {
            $statement->bindValue($name, $value);
        }
        if ($limit !== null) {
            $statement->bindValue('limit', $limit, PDO::PARAM_INT);
            $statement->bindValue('offset', $offset, PDO::PARAM_INT);
        }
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
     * Uloží novou knihu a vrátí její ID.
     *
     * @param array{title: string, author: string, year_published: int, annotation: ?string,
     *              rating: ?int, genre: ?string, isbn: ?string, pages: ?int} $book
     */
    public function create(array $book): int
    {
        $statement = $this->db->pdo()->prepare(
            'INSERT INTO books (title, author, year_published, annotation, rating, genre, isbn, pages)
             VALUES (:title, :author, :year_published, :annotation, :rating, :genre, :isbn, :pages)'
        );
        $statement->execute([
            'title' => $book['title'],
            'author' => $book['author'],
            'year_published' => $book['year_published'],
            'annotation' => $book['annotation'],
            'rating' => $book['rating'],
            'genre' => $book['genre'],
            'isbn' => $book['isbn'],
            'pages' => $book['pages'],
        ]);

        return (int) $this->db->pdo()->lastInsertId();
    }

    /**
     * Je už v evidenci kniha se stejným názvem od stejného autora?
     * (Porovnání nerozlišuje velká a malá písmena.)
     */
    public function existsByTitleAndAuthor(string $title, string $author): bool
    {
        $statement = $this->db->pdo()->prepare(
            'SELECT 1 FROM books WHERE title = :title AND author = :author LIMIT 1'
        );
        $statement->execute(['title' => $title, 'author' => $author]);

        return $statement->fetchColumn() !== false;
    }

    /**
     * Spustí operace v jedné transakci: buď se provede vše, nebo nic.
     *
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function transaction(callable $callback): mixed
    {
        $pdo = $this->db->pdo();
        $pdo->beginTransaction();

        try {
            $result = $callback();
            $pdo->commit();

            return $result;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Žánry, které už se v evidenci používají – nabízejí se ve formuláři.
     *
     * @return list<string>
     */
    public function genres(): array
    {
        return $this->db->pdo()
            ->query('SELECT DISTINCT genre FROM books WHERE genre IS NOT NULL ORDER BY genre')
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    public function delete(int $id): void
    {
        $statement = $this->db->pdo()->prepare('DELETE FROM books WHERE id = :id');
        $statement->execute(['id' => $id]);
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
