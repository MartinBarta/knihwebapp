<?php
/**
 * Chybová stránka (404, 405, 500).
 *
 * @var string $title
 * @var int $status
 * @var string $message
 * @var Throwable|null $exception podrobnosti jen při APP_DEBUG=1
 */
?>
<section class="error-page">
    <p class="error-page__status"><?= e($status) ?></p>
    <h1><?= e($title) ?></h1>
    <p><?= e($message) ?></p>
    <p><a href="/">Zpět na seznam knih</a></p>

    <?php if (!empty($exception)): ?>
        <details class="error-page__debug">
            <summary>Podrobnosti chyby (jen ve vývojovém režimu)</summary>
            <pre><?= e($exception) ?></pre>
        </details>
    <?php endif; ?>
</section>
