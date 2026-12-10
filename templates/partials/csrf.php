<?php
/**
 * Skryté pole s CSRF tokenem – patří do každého formuláře s method="post".
 *
 * @var App\Core\Csrf $csrf
 */
?>
<input type="hidden" name="<?= e(App\Core\Csrf::FIELD) ?>" value="<?= e($csrf->token()) ?>">
