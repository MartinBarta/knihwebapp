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
