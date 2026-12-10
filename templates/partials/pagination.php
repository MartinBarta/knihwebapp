<?php
/**
 * Stránkování: Předchozí · 1 … 4 5 6 … 12 · Další
 * Zobrazuje první, poslední a sousední stránky, ostatní nahradí „…“.
 *
 * @var App\Repository\BookListQuery $query
 * @var int $pages
 * @var string|null $path stránka výpisu (/ nebo /admin), výchozí /
 */

$path ??= '/';

if ($pages <= 1) {
    return;
}

$current = $query->page;
$items = [];
for ($page = 1; $page <= $pages; $page++) {
    if ($page === 1 || $page === $pages || abs($page - $current) <= 1) {
        $items[] = $page;
    } elseif (end($items) !== null) {
        $items[] = null; // vynechané stránky
    }
}
?>
<nav class="pagination" aria-label="Stránkování">
    <?php if ($current > 1): ?>
        <a class="pagination__step" href="<?= e($query->withPage($current - 1)->url($path)) ?>" rel="prev">
            <span aria-hidden="true">←</span> Předchozí
        </a>
    <?php else: ?>
        <span class="pagination__step pagination__step--disabled" aria-hidden="true">← Předchozí</span>
    <?php endif; ?>

    <ul class="pagination__pages">
        <?php foreach ($items as $page): ?>
            <li>
                <?php if ($page === null): ?>
                    <span class="pagination__gap" aria-hidden="true">…</span>
                <?php elseif ($page === $current): ?>
                    <span class="pagination__page pagination__page--current" aria-current="page">
                        <span class="visually-hidden">Stránka </span><?= e($page) ?>
                    </span>
                <?php else: ?>
                    <a class="pagination__page" href="<?= e($query->withPage($page)->url($path)) ?>">
                        <span class="visually-hidden">Stránka </span><?= e($page) ?>
                    </a>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>

    <?php if ($current < $pages): ?>
        <a class="pagination__step" href="<?= e($query->withPage($current + 1)->url($path)) ?>" rel="next">
            Další <span aria-hidden="true">→</span>
        </a>
    <?php else: ?>
        <span class="pagination__step pagination__step--disabled" aria-hidden="true">Další →</span>
    <?php endif; ?>
</nav>
