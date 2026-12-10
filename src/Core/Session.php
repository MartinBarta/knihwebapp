<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Obal nad PHP session: bezpečné nastavení cookie a jednorázové
 * „flash“ zprávy, které se zobrazí po přesměrování (např. „Kniha byla přidána“).
 */
final class Session
{
    private const FLASH_KEY = '_flash';

    public function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_name('knihovna_session');
        session_set_cookie_params([
            'lifetime' => 0,          // do zavření prohlížeče
            'path' => '/',
            'httponly' => true,       // cookie není dostupná z JavaScriptu
            'samesite' => 'Lax',      // neposílá se s formuláři z cizích webů
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
        session_start();
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /**
     * Nové ID session – ochrana proti podvržení session (session fixation)
     * při přihlášení a odhlášení.
     */
    public function regenerate(): void
    {
        session_regenerate_id(true);
    }

    /**
     * @param 'success'|'error'|'info' $type
     */
    public function flash(string $type, string $message): void
    {
        $_SESSION[self::FLASH_KEY][] = ['type' => $type, 'message' => $message];
    }

    /**
     * Vrátí flash zprávy a smaže je, takže se zobrazí jen jednou.
     *
     * @return list<array{type: string, message: string}>
     */
    public function pullFlashes(): array
    {
        $flashes = $_SESSION[self::FLASH_KEY] ?? [];
        unset($_SESSION[self::FLASH_KEY]);

        return $flashes;
    }
}
