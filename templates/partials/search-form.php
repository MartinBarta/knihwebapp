<?php
/**
 * Vyhledávací formulář nad výpisem knih (veřejný i v administraci).
 *
 * @var App\Repository\BookListQuery $query
 * @var string|null $path stránka výpisu (/ nebo /admin), výchozí /
 */

$path ??= '/';
?>
<form class="search-form" method="get" action="<?= e($path) ?>" role="search">
    <label class="search-form__label" for="hledat">Hledat podle názvu nebo autora</label>
    <div class="search-form__row">
        <input class="input search-form__input" type="search" id="hledat" name="hledat"
               value="<?= e($query->search) ?>" placeholder="např. Čapek nebo Babička"
               maxlength="100" autocomplete="off">
        <?php // Při novém hledání se zachová zvolené řazení ?>
        <?php foreach (array_intersect_key($query->toParams(), ['razeni' => 1, 'smer' => 1]) as $name => $value): ?>
            <input type="hidden" name="<?= e($name) ?>" value="<?= e($value) ?>">
        <?php endforeach; ?>
        <button class="button button--primary" type="submit">Hledat</button>
        <?php if ($query->isSearching()): ?>
            <a class="button button--secondary" href="<?= e($path) ?>">Zrušit hledání</a>
        <?php endif; ?>
    </div>
</form>
