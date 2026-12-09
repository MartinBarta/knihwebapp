<?php

declare(strict_types=1);

/**
 * Bezpečně vypíše hodnotu do HTML (ochrana proti XSS).
 * Používá se ve všech šablonách: <?= e($book['title']) ?>
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * České skloňování podle počtu: plural(1, 'kniha', 'knihy', 'knih') → „1 kniha“,
 * 3 → „3 knihy“, 5 → „5 knih“.
 */
function plural(int $count, string $one, string $few, string $many): string
{
    $word = match (true) {
        $count === 1 => $one,
        $count >= 2 && $count <= 4 => $few,
        default => $many,
    };

    return $count . ' ' . $word;
}
