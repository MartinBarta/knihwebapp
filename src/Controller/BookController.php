<?php

declare(strict_types=1);

namespace App\Controller;

/**
 * Veřejná část – knihy.
 */
final class BookController extends Controller
{
    public function index(): string
    {
        // Dočasně jen počet knih; výpis přibude v dalším kroku
        $count = (int) $this->db->pdo()->query('SELECT COUNT(*) FROM books')->fetchColumn();

        return $this->render('books/index', [
            'title' => 'Seznam knih',
            'count' => $count,
        ]);
    }
}
