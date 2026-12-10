<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\LoginThrottle;

/**
 * Přihlášení a odhlášení z administrace.
 */
final class AuthController extends Controller
{
    public function showLogin(): string
    {
        if ($this->auth()->check()) {
            return $this->redirect('/admin');
        }

        return $this->renderLogin();
    }

    public function login(): string
    {
        $this->verifyCsrf();

        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $throttle = new LoginThrottle($this->session);

        if ($throttle->secondsUntilUnlock() > 0) {
            return $this->renderLogin($username, $this->lockedMessage($throttle), 429);
        }

        if ($username === '' || $password === '') {
            return $this->renderLogin($username, 'Vyplňte prosím uživatelské jméno i heslo.', 422);
        }

        if (!$this->auth()->attempt($username, $password)) {
            $throttle->registerFailure();

            // Záměrně neříkáme, jestli je špatně jméno, nebo heslo
            $message = $throttle->secondsUntilUnlock() > 0
                ? $this->lockedMessage($throttle)
                : 'Nesprávné uživatelské jméno nebo heslo.';

            return $this->renderLogin($username, $message, 422);
        }

        $throttle->clear();

        return $this->redirect($this->pullIntendedUrl());
    }

    public function logout(): string
    {
        $this->verifyCsrf();
        $this->auth()->logout();
        $this->session->flash('success', 'Byli jste úspěšně odhlášeni.');

        return $this->redirect('/');
    }

    private function renderLogin(string $username = '', ?string $error = null, int $status = 200): string
    {
        http_response_code($status);

        return $this->render('auth/login', [
            'title' => 'Přihlášení',
            'username' => $username,
            'error' => $error,
        ]);
    }

    private function lockedMessage(LoginThrottle $throttle): string
    {
        return sprintf(
            'Příliš mnoho neúspěšných pokusů. Z bezpečnostních důvodů to zkuste znovu za %s.',
            plural($throttle->secondsUntilUnlock(), 'sekundu', 'sekundy', 'sekund')
        );
    }
}
