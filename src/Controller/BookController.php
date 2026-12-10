<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\HttpException;
use App\Repository\BookRepository;

/**
 * Veřejná část – knihy.
 */
final class BookController extends Controller
{
    /**
     * Výpis knih (název, autor, rok vydání).
     */
    public function index(): string
    {
        return $this->render('books/index', [
            'title' => 'Seznam knih',
            'books' => $this->books()->findAll(),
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
        ]);
    }

    private function books(): BookRepository
    {
        return new BookRepository($this->db);
    }
}
