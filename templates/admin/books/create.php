<?php
/**
 * Formulář pro přidání nové knihy.
 *
 * @var array<string, string> $values vyplněné hodnoty
 * @var array<string, string> $errors chyby u jednotlivých polí
 * @var list<string> $genres žánry, které už jsou v evidenci (nabídka)
 */

$labels = [
    'title' => 'Název',
    'author' => 'Autor',
    'year_published' => 'Rok vydání',
    'genre' => 'Žánr',
    'rating' => 'Hodnocení',
    'pages' => 'Počet stran',
    'isbn' => 'ISBN',
    'annotation' => 'Anotace',
];

$field = fn (string $name, array $options = []): string => $this->partial('form-field', [
    'name' => $name,
    'label' => $labels[$name],
    'value' => $values[$name],
    'error' => $errors[$name] ?? null,
    ...$options,
]);
?>
<nav class="back-nav" aria-label="Navigace zpět">
    <a class="back-link" href="/admin"><span aria-hidden="true">←</span> Zpět na správu knih</a>
</nav>

<div class="form-page">
    <h1>Přidat knihu</h1>
    <p class="form-page__intro">Vyplňte údaje o knize. Povinné jsou jen název, autor a rok vydání.</p>

    <?php if ($errors !== []): ?>
        <?php // Souhrn chyb nahoře s odkazy přímo na chybná pole ?>
        <div class="error-summary" role="alert" aria-labelledby="error-summary-title" tabindex="-1">
            <h2 class="error-summary__title" id="error-summary-title">
                Formulář obsahuje <?= e(plural(count($errors), 'chybu', 'chyby', 'chyb')) ?>
            </h2>
            <ul class="error-summary__list">
                <?php foreach ($errors as $name => $message): ?>
                    <li><a href="#<?= e($name) ?>"><?= e($message) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form class="form book-form" method="post" action="/admin/knihy/nova">
        <?= $this->partial('csrf') ?>

        <fieldset class="form-section">
            <legend class="form-section__title">Základní údaje</legend>

            <?= $field('title', ['attributes' => ['autocomplete' => 'off']]) ?>
            <?= $field('author', [
                'hint' => 'Jméno a příjmení, např. Karel Čapek.',
                'attributes' => ['autocomplete' => 'off'],
            ]) ?>
            <?= $field('year_published', [
                'hint' => 'Rok prvního vydání, např. 1936.',
                'modifier' => 'form-field--narrow',
                'attributes' => ['inputmode' => 'numeric', 'autocomplete' => 'off'],
            ]) ?>
        </fieldset>

        <fieldset class="form-section">
            <legend class="form-section__title">Doplňující údaje</legend>

            <div class="form-grid">
                <?= $field('genre', [
                    'optional' => true,
                    'hint' => 'Vyberte z nabídky nebo napište nový.',
                    'attributes' => ['list' => 'genre-options', 'autocomplete' => 'off'],
                ]) ?>
                <?= $field('rating', [
                    'optional' => true,
                    'type' => 'select',
                    'options' => [
                        '' => 'Bez hodnocení',
                        '5' => '★★★★★  5 – výborná',
                        '4' => '★★★★☆  4 – velmi dobrá',
                        '3' => '★★★☆☆  3 – dobrá',
                        '2' => '★★☆☆☆  2 – slabší',
                        '1' => '★☆☆☆☆  1 – nedoporučuji',
                    ],
                ]) ?>
                <?= $field('pages', [
                    'optional' => true,
                    'attributes' => ['inputmode' => 'numeric', 'autocomplete' => 'off'],
                ]) ?>
                <?= $field('isbn', [
                    'optional' => true,
                    'hint' => '10 nebo 13 číslic, pomlčky nevadí.',
                    'attributes' => ['autocomplete' => 'off', 'spellcheck' => 'false'],
                ]) ?>
            </div>

            <datalist id="genre-options">
                <?php foreach ($genres as $genre): ?>
                    <option value="<?= e($genre) ?>"></option>
                <?php endforeach; ?>
            </datalist>

            <?= $field('annotation', [
                'optional' => true,
                'type' => 'textarea',
                'hint' => 'Krátký popis děje nebo obsahu. Odstavce oddělte prázdným řádkem.',
                'attributes' => ['rows' => 6],
            ]) ?>
        </fieldset>

        <div class="form-actions">
            <button class="button button--primary" type="submit">Uložit knihu</button>
            <a class="button button--secondary" href="/admin">Zrušit</a>
        </div>
    </form>
</div>
