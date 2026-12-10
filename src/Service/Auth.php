<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Session;
use App\Repository\UserRepository;

/**
 * Přihlašování do administrace.
 */
final class Auth
{
    private const SESSION_KEY = 'auth_user';

    /**
     * Hash náhodného hesla. Ověřuje se proti němu, i když uživatel neexistuje,
     * aby nešlo podle doby odezvy zjistit, která uživatelská jména v systému jsou.
     */
    private const DUMMY_HASH = '$2y$10$d0tN5a3KX74MeVJjbW7Zl.Ot0toA6TQYQ1094F3F4.BkEfY2dw4lK';

    public function __construct(
        private readonly Session $session,
        private readonly UserRepository $users,
    ) {
    }

    public function attempt(string $username, string $password): bool
    {
        $user = $this->users->findByUsername($username);
        $hash = $user['password_hash'] ?? self::DUMMY_HASH;

        if (!password_verify($password, $hash) || $user === null) {
            return false;
        }

        // Pokud PHP mezitím přešlo na silnější algoritmus, hash se rovnou aktualizuje
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $this->users->updatePasswordHash($user['id'], password_hash($password, PASSWORD_DEFAULT));
        }

        $this->session->regenerate();
        $this->session->set(self::SESSION_KEY, ['id' => $user['id'], 'username' => $user['username']]);

        return true;
    }

    /**
     * @return array{id: int, username: string}|null
     */
    public function user(): ?array
    {
        return $this->session->get(self::SESSION_KEY);
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function logout(): void
    {
        $this->session->remove(self::SESSION_KEY);
        $this->session->regenerate();
    }
}
