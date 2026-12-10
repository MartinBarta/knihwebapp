<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\BookListQuery;
use App\Repository\BookRepository;
use App\Service\BookValidator;
use PDOException;

/**
 * Administrace knih – dostupná jen přihlášeným uživatelům.
 */
final class AdminController extends Controller
{
    /** Pole formuláře pro přidání knihy (a jejich výchozí prázdné hodnoty) */
    private const EMPTY_BOOK = [
        'title' => '',
        'author' => '',
        'year_published' => '',
        'genre' => '',
        'rating' => '',
        'pages' => '',
        'isbn' => '',
        'annotation' => '',
    ];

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
     * Prázdný formulář pro přidání knihy.
     */
    public function create(): string
    {
        $this->requireLogin();

        return $this->renderForm(self::EMPTY_BOOK);
    }

    /**
     * Uložení nové knihy. Při chybě se formulář zobrazí znovu
     * s vyplněnými hodnotami a hláškami u konkrétních polí.
     */
    public function store(): string
    {
        $this->requireLogin();
        $this->verifyCsrf();

        $input = array_intersect_key($_POST, self::EMPTY_BOOK);
        $result = (new BookValidator())->validate($input);
        $errors = $result->errors;

        if ($result->isValid() && $this->repository()->existsByTitleAndAuthor($result->data['title'], $result->data['author'])) {
            $errors['title'] = sprintf(
                'Kniha „%s“ od autora %s už v evidenci je.',
                $result->data['title'],
                $result->data['author'],
            );
        }

        if ($errors !== []) {
            return $this->renderForm([...self::EMPTY_BOOK, ...$input], $errors);
        }

        try {
            $this->repository()->create($result->data);
        } catch (PDOException $e) {
            // Stejnou knihu mohl mezitím uložit někdo jiný (unikátní klíč title + author)
            if ($e->getCode() !== '23000') {
                throw $e;
            }

            return $this->renderForm([...self::EMPTY_BOOK, ...$input], [
                'title' => 'Kniha se stejným názvem a autorem už v evidenci je.',
            ]);
        }

        $this->session->flash('success', sprintf('Kniha „%s“ byla přidána do evidence.', $result->data['title']));

        return $this->redirect('/admin');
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

    /**
     * @param array<string, mixed>  $values hodnoty polí (při chybě to, co uživatel vyplnil)
     * @param array<string, string> $errors
     */
    private function renderForm(array $values, array $errors = []): string
    {
        if ($errors !== []) {
            http_response_code(422);
        }

        return $this->render('admin/books/create', [
            // Čtečka obrazovky přečte titulek hned po načtení – chyba je tak slyšet i bez JS
            'title' => ($errors !== [] ? 'Chyba: ' : '') . 'Přidat knihu',
            'values' => array_map(static fn ($value) => is_string($value) ? $value : '', $values),
            'errors' => $errors,
            'genres' => $this->repository()->genres(),
        ]);
    }

    private function repository(): BookRepository
    {
        return new BookRepository($this->db);
    }
}
