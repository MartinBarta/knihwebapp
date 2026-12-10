<?php

declare(strict_types=1);

namespace App\Service;

use RuntimeException;

/**
 * Soubor nejde importovat jako celek (neplatný JSON, chybí seznam knih…).
 * Zpráva je určená přímo uživateli.
 */
final class ImportException extends RuntimeException
{
}
