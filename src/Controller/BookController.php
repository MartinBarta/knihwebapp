<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\HttpException;
use App\Repository\BookListQuery;
use App\Repository\BookRepository;
use DateTimeImmutable;

/**
 * Veřejná část – knihy.
 */
final class BookController extends Controller
{
    /**
     * Výpis knih (název, autor, rok vydání) s hledáním, řazením a stránkováním.
     */
    public function index(): string
    {
        $query = BookListQuery::fromArray($_GET);
        $total = $this->books()->count($query);
        $pages = max(1, (int) ceil($total / BookListQuery::PER_PAGE));

        // Stránka za koncem výpisu (např. ?strana=99) zobrazí poslední stránku
        if ($query->page > $pages) {
            $query = $query->withPage($pages);
        }

        return $this->render('books/index', [
            'title' => $query->isSearching() ? 'Hledání „' . $query->search . '“' : 'Seznam knih',
            'books' => $this->books()->findPage($query),
            'query' => $query,
            'total' => $total,
            'pages' => $pages,
        ]);
    }

    /**
     * Tisková verze seznamu – všechny knihy (se stejným hledáním a řazením
     * jako ve výpisu), bez stránkování, navigace a ovládacích prvků.
     */
    public function print(): string
    {
        $query = BookListQuery::fromArray($_GET);

        return $this->render('books/print', [
            'title' => 'Tisk seznamu knih',
            'books' => $this->books()->findAllMatching($query),
            'query' => $query,
            'printedAt' => new DateTimeImmutable(),
            'backUrl' => $query->url('/'),
        ]);
    }

    /**
     * Detail knihy (anotace, hodnocení a další údaje).
     */
    public function show(string $id): string
    {
        // Neplatné ID (např. /kniha/abc) i neexistující kniha vedou na stránku 404
        $book = ctype_digit($id) ? $this->books()->find((int) $id) : null;

        if ($book === null) {
            throw HttpException::notFound('Kniha, kterou hledáte, v evidenci není. Možná byla odstraněna.');
        }

        return $this->render('books/show', [
            'title' => $book['title'],
            'book' => $book,
            // Odkaz zpět vrátí uživatele na stejné hledání, řazení a stránku
            'backUrl' => BookListQuery::fromArray($_GET)->url('/'),
        ]);
    }

    private function books(): BookRepository
    {
        return new BookRepository($this->db);
    }
}
