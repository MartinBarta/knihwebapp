<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Chyba, která se má uživateli zobrazit s konkrétním HTTP kódem (404, 405…).
 */
final class HttpException extends RuntimeException
{
    public static function notFound(string $message = 'Stránka, kterou hledáte, neexistuje.'): self
    {
        return new self($message, 404);
    }

    public static function forbidden(string $message): self
    {
        return new self($message, 403);
    }

    public static function methodNotAllowed(): self
    {
        return new self('Tento požadavek není na této adrese povolen.', 405);
    }
}
