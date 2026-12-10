<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Ochrana formulářů proti CSRF útoku: každý formulář posílá tajný token
 * uložený v session. Cizí web ho nezná, a nemůže tak odeslat formulář za uživatele.
 */
final class Csrf
{
    public const FIELD = '_csrf';
    private const SESSION_KEY = '_csrf_token';

    public function __construct(private readonly Session $session)
    {
    }

    public function token(): string
    {
        $token = $this->session->get(self::SESSION_KEY);

        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set(self::SESSION_KEY, $token);
        }

        return $token;
    }

    public function isValid(mixed $token): bool
    {
        // hash_equals porovnává v konstantním čase (neprozradí shodu podle rychlosti)
        return is_string($token) && hash_equals($this->token(), $token);
    }
}
