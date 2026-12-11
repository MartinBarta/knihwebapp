<?php
/**
 * Hodnocení knihy hvězdičkami.
 * Čtečka obrazovky přečte „Hodnocení 4 z 5“, hvězdičky jsou jen vizuální.
 *
 * @var int|null $rating 1–5, null = nehodnoceno
 * @var bool|null $compact menší varianta do tabulky
 */

$compact ??= false;
?>
<?php if ($rating === null): ?>
    <span class="rating rating--empty<?= $compact ? ' rating--compact' : '' ?>"><?= $compact ? 'nehodnoceno' : 'Zatím nehodnoceno' ?></span>
<?php else: ?>
    <span class="rating<?= $compact ? ' rating--compact' : '' ?>" role="img" aria-label="Hodnocení <?= e($rating) ?> z 5">
        <?php // Prázdná hvězdička má i jiný tvar (☆) – rozdíl tak není jen v barvě ?>
        <?php for ($star = 1; $star <= 5; $star++): ?>
            <?php $filled = $star <= $rating; ?>
            <span class="rating__star<?= $filled ? ' rating__star--filled' : '' ?>" aria-hidden="true"><?= $filled ? '★' : '☆' ?></span>
        <?php endfor; ?>
        <?php if (!$compact): ?>
            <span class="rating__value" aria-hidden="true"><?= e($rating) ?>/5</span>
        <?php endif; ?>
    </span>
<?php endif; ?>
