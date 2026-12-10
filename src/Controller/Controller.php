<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Csrf;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Redirect;
use App\Core\Session;
use App\Core\View;
use App\Repository\UserRepository;
use App\Service\Auth;

/**
 * Společný základ všech controllerů.
 */
abstract class Controller
{
    private const INTENDED_URL_KEY = 'auth_intended_url';

    public function __construct(
        protected readonly View $view,
        protected readonly Database $db,
        protected readonly Session $session,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function render(string $template, array $data = []): string
    {
        return $this->view->render($template, $data);
    }

    /**
     * Přesměrování po odeslání formuláře (vzor Post/Redirect/Get –
     * obnovení stránky v prohlížeči pak formulář neodešle znovu).
     */
    protected function redirect(string $url): string
    {
        header('Location: ' . $url, true, 303);

        return '';
    }

    protected function auth(): Auth
    {
        return new Auth($this->session, new UserRepository($this->db));
    }

    /**
     * Stránky administrace jsou jen pro přihlášené. Nepřihlášeného uživatele
     * pošle na přihlášení a po něm ho vrátí tam, kam původně chtěl.
     */
    protected function requireLogin(): void
    {
        if (!$this->auth()->check()) {
            // Zapamatovat lze jen zobrazení stránky, ne odeslání formuláře
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
                $this->session->set(self::INTENDED_URL_KEY, $_SERVER['REQUEST_URI'] ?? '/admin');
            }
            $this->session->flash('info', 'Pro vstup do administrace se prosím přihlaste.');

            throw new Redirect('/admin/prihlaseni');
        }

        // Po odhlášení nesmí jít stránku administrace zobrazit tlačítkem Zpět
        header('Cache-Control: no-store, private');
    }

    /**
     * Adresa, kam se má uživatel vrátit po přihlášení. Povolené jsou jen
     * stránky administrace, aby nešlo podstrčit přesměrování na cizí web.
     */
    protected function pullIntendedUrl(): string
    {
        $url = $this->session->get(self::INTENDED_URL_KEY);
        $this->session->remove(self::INTENDED_URL_KEY);

        return is_string($url) && str_starts_with($url, '/admin') ? $url : '/admin';
    }

    /**
     * Každý odeslaný formulář musí obsahovat platný CSRF token.
     */
    protected function verifyCsrf(): void
    {
        if (!(new Csrf($this->session))->isValid($_POST[Csrf::FIELD] ?? null)) {
            throw HttpException::forbidden(
                'Platnost formuláře vypršela. Vraťte se prosím zpět, obnovte stránku a odešlete formulář znovu.'
            );
        }
    }
}
