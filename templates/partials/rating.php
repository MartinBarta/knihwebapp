<?php
/**
 * Hodnocení knihy hvězdičkami.
 * Čtečka obrazovky přečte „Hodnocení 4 z 5“, hvězdičky jsou jen vizuální.
 *
 * @var int|null $rating 1–5, null = nehodnoceno
 */
?>
<?php if ($rating === null): ?>
    <span class="rating rating--empty">Zatím nehodnoceno</span>
<?php else: ?>
    <span class="rating" role="img" aria-label="Hodnocení <?= e($rating) ?> z 5">
        <?php for ($star = 1; $star <= 5; $star++): ?>
            <span class="rating__star<?= $star <= $rating ? ' rating__star--filled' : '' ?>" aria-hidden="true">★</span>
        <?php endfor; ?>
        <span class="rating__value" aria-hidden="true"><?= e($rating) ?>/5</span>
    </span>
<?php endif; ?>
