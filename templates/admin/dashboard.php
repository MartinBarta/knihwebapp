<?php
/**
 * Úvodní stránka administrace.
 *
 * @var array{id: int, username: string} $user
 */
?>
<div class="page-header">
    <div>
        <h1>Administrace</h1>
        <p class="page-header__meta">Přihlášen jako <strong><?= e($user['username']) ?></strong></p>
    </div>
</div>

<div class="empty-state">
    <p class="empty-state__title">Vítejte v administraci</p>
    <p>Odsud budete spravovat evidenci knih.</p>
    <p><a href="/">Zobrazit veřejný seznam knih</a></p>
</div>
