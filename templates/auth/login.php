<?php
/**
 * Přihlašovací formulář do administrace.
 *
 * @var string $username předvyplněné jméno po neúspěšném pokusu
 * @var string|null $error
 */
?>
<div class="auth-card">
    <h1>Přihlášení do administrace</h1>
    <p class="auth-card__intro">Přidávat a importovat knihy mohou jen přihlášení správci.</p>

    <?php if ($error !== null): ?>
        <?= $this->partial('alert', ['type' => 'error', 'message' => $error]) ?>
    <?php endif; ?>

    <form class="form" method="post" action="/admin/prihlaseni">
        <?= $this->partial('csrf') ?>

        <div class="form-field">
            <label class="form-field__label" for="username">Uživatelské jméno</label>
            <input class="input" type="text" id="username" name="username" value="<?= e($username) ?>"
                   autocomplete="username" autocapitalize="none" spellcheck="false" required
                   <?= $username === '' ? 'autofocus' : '' ?>>
        </div>

        <div class="form-field">
            <label class="form-field__label" for="password">Heslo</label>
            <div class="password-field">
                <input class="input password-field__input" type="password" id="password" name="password"
                       autocomplete="current-password" required <?= $username !== '' ? 'autofocus' : '' ?>>
                <?php // Tlačítko zobrazí JavaScript; bez něj by nefungovalo ?>
                <button class="password-field__toggle" type="button" data-password-toggle="password"
                        aria-controls="password" aria-pressed="false" hidden>Zobrazit</button>
            </div>
        </div>

        <button class="button button--primary button--block" type="submit">Přihlásit se</button>
    </form>

    <p class="auth-card__back">
        <a class="back-link" href="/"><span aria-hidden="true">←</span> Zpět na seznam knih</a>
    </p>
</div>
