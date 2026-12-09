<?php

declare(strict_types=1);

namespace App\Controller;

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

    private function books(): BookRepository
    {
        return new BookRepository($this->db);
    }
}
