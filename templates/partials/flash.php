<?php
/**
 * Jednorázové zprávy po přesměrování („Kniha byla přidána“, „Byli jste odhlášeni“…).
 *
 * @var App\Core\Session $session
 */

$flashes = $session->pullFlashes();
if ($flashes === []) {
    return;
}
?>
<div class="flash-messages">
    <?php foreach ($flashes as $flash): ?>
        <div class="alert alert--<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
            <?= e($flash['message']) ?>
        </div>
    <?php endforeach; ?>
</div>
