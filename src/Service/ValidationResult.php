<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Výsledek validace: očištěná data připravená k uložení a chyby u jednotlivých polí.
 */
final class ValidationResult
{
    /**
     * @param array<string, mixed>  $data   očištěné hodnoty (oříznuté mezery, čísla jako int…)
     * @param array<string, string> $errors pole → chybová hláška
     */
    public function __construct(
        public readonly array $data,
        public readonly array $errors,
    ) {
    }

    public function isValid(): bool
    {
        return $this->errors === [];
    }
}
