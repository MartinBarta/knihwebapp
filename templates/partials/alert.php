<?php
/**
 * Hláška (úspěch, chyba, informace) s ikonou.
 *
 * Typ hlášky není rozlišený jen barvou: má vlastní ikonu a čtečka obrazovky
 * přečte i skrytý úvod („Chyba: …“).
 *
 * @var 'success'|'error'|'info' $type
 * @var string $message
 * @var bool|null $dismissible flash zprávu jde zavřít (tlačítko zobrazí JavaScript)
 */

$dismissible ??= false;

$labels = ['success' => 'Hotovo', 'error' => 'Chyba', 'info' => 'Informace'];
$icons = [
    'success' => '<circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.5 2.5L16 9.5"/>',
    'error' => '<circle cx="12" cy="12" r="9"/><path d="M12 7.5v5.5M12 16.5v.01"/>',
    'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5.5M12 7.5v.01"/>',
];
$type = isset($labels[$type]) ? $type : 'info';
?>
<div class="alert alert--<?= e($type) ?>"<?= $dismissible ? ' data-flash' : '' ?>>
    <svg class="alert__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
         stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $icons[$type] ?></svg>
    <p class="alert__message" role="<?= $type === 'error' ? 'alert' : 'status' ?>">
        <span class="visually-hidden"><?= e($labels[$type]) ?>: </span><?= e($message) ?>
    </p>
    <?php if ($dismissible): ?>
        <button class="alert__close" type="button" data-flash-close hidden>
            <span aria-hidden="true">×</span><span class="visually-hidden">Zavřít zprávu</span>
        </button>
    <?php endif; ?>
</div>
