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
        <?= $this->partial('alert', ['type' => $flash['type'], 'message' => $flash['message'], 'dismissible' => true]) ?>
    <?php endforeach; ?>
</div>
