<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\BookListQuery;
use App\Repository\BookRepository;

/**
 * Administrace knih – dostupná jen přihlášeným uživatelům.
 */
final class AdminController extends Controller
{
    /**
     * Přehled knih s hledáním, řazením a stránkováním.
     */
    public function books(): string
    {
        $this->requireLogin();

        $query = BookListQuery::fromArray($_GET);
        $total = $this->repository()->count($query);
        $pages = max(1, (int) ceil($total / BookListQuery::PER_PAGE));

        if ($query->page > $pages) {
            $query = $query->withPage($pages);
        }

        return $this->render('admin/books/index', [
            'title' => 'Správa knih',
            'books' => $this->repository()->findPage($query),
            'query' => $query,
            'total' => $total,
            'pages' => $pages,
        ]);
    }

    /**
     * Smazání knihy. Po smazání se uživatel vrátí na stejné místo v přehledu.
     */
    public function delete(string $id): string
    {
        $this->requireLogin();
        $this->verifyCsrf();

        $book = ctype_digit($id) ? $this->repository()->find((int) $id) : null;
        $backUrl = BookListQuery::fromArray($_GET)->url('/admin');

        if ($book === null) {
            // Kniha už neexistuje (např. smazaná v jiném okně) – není to chyba uživatele
            $this->session->flash('info', 'Kniha už v evidenci není.');

            return $this->redirect($backUrl);
        }

        $this->repository()->delete($book['id']);
        $this->session->flash('success', sprintf('Kniha „%s“ byla smazána.', $book['title']));

        return $this->redirect($backUrl);
    }

    private function repository(): BookRepository
    {
        return new BookRepository($this->db);
    }
}
