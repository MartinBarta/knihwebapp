<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Okamžité přesměrování odkudkoli z kódu (např. nepřihlášený uživatel
 * v administraci). Zachytí ho front controller a pošle hlavičku Location.
 */
final class Redirect extends RuntimeException
{
    public function __construct(public readonly string $url)
    {
        parent::__construct('Přesměrování na ' . $url);
    }
}
