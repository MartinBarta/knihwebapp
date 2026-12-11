<?php
/**
 * Formulář pro přidání nové knihy.
 *
 * @var array<string, string> $values vyplněné hodnoty
 * @var array<string, string> $errors chyby u jednotlivých polí
 * @var list<string> $genres žánry, které už jsou v evidenci (nabídka)
 */

use App\Service\BookValidator;

// Pravidla pro kontrolu v prohlížeči. Atributy required/maxlength fungují i bez
// JavaScriptu, data-* atributy čte app.js a zobrazí stejné hlášky jako server.
$messages = BookValidator::messages();
$rules = [
    'title' => [
        'required' => true,
        'maxlength' => BookValidator::MAX_TITLE_LENGTH,
        'data-error-required' => $messages['title.required'],
        'data-error-maxlength' => $messages['title.maxlength'],
    ],
    'author' => [
        'required' => true,
        'maxlength' => BookValidator::MAX_AUTHOR_LENGTH,
        'data-error-required' => $messages['author.required'],
        'data-error-maxlength' => $messages['author.maxlength'],
    ],
    'year_published' => [
        'required' => true,
        'pattern' => '\s*[0-9]{4}\s*',
        'data-integer' => true,
        'data-min' => BookValidator::MIN_YEAR,
        'data-max' => BookValidator::maxYear(),
        'data-error-required' => $messages['year_published.required'],
        'data-error-integer' => $messages['year_published.integer'],
        'data-error-range' => $messages['year_published.range'],
    ],
    'genre' => [
        'maxlength' => BookValidator::MAX_GENRE_LENGTH,
        'data-error-maxlength' => $messages['genre.maxlength'],
    ],
    'pages' => [
        'pattern' => '\s*[0-9]+\s*',
        'data-integer' => true,
        'data-min' => 1,
        'data-max' => BookValidator::MAX_PAGES,
        'data-error-range' => $messages['pages.range'],
    ],
    'isbn' => [
        'data-isbn' => true,
        'data-error-isbn' => $messages['isbn.invalid'],
    ],
    'annotation' => [
        'maxlength' => BookValidator::MAX_ANNOTATION_LENGTH,
        'data-char-count' => true,
        'data-error-maxlength' => $messages['annotation.maxlength'],
    ],
];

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
    'attributes' => [...$rules[$name] ?? [], ...$options['attributes'] ?? []],
]);
?>
<nav class="back-nav" aria-label="Navigace zpět">
    <a class="back-link" href="/admin"><span aria-hidden="true">←</span> Zpět na správu knih</a>
</nav>

<div class="form-page">
    <h1>Přidat knihu</h1>
    <p class="form-page__intro">
        Vyplňte údaje o knize. Povinná pole jsou označená <span class="form-field__required" aria-hidden="true">*</span>
        <span class="visually-hidden">hvězdičkou</span> – stačí název, autor a rok vydání.
    </p>

    <?php if ($errors !== []): ?>
        <?php // Souhrn chyb nahoře s odkazy přímo na chybná pole ?>
        <?php // Bez JS ho ohlásí titulek „Chyba: …“, s JS se na něj po načtení přesune fokus ?>
        <div class="error-summary" aria-labelledby="error-summary-title" tabindex="-1" data-error-summary>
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

    <form class="form book-form" method="post" action="/admin/knihy/nova" data-validate
          data-unsaved-warning<?= $errors !== [] ? ' data-dirty' : '' ?>>
        <?= $this->partial('csrf') ?>

        <fieldset class="form-section">
            <legend class="form-section__title">Základní údaje</legend>

            <?php // Na širokém displeji vedle sebe, aby formulář nebyl zbytečně dlouhý ?>
            <div class="form-grid form-grid--basic">
                <?= $field('title', [
                    'hint' => 'Celý název, např. Válka s mloky.',
                    'attributes' => ['autocomplete' => 'off'],
                ]) ?>
                <?= $field('author', [
                    'hint' => 'Jméno a příjmení, např. Karel Čapek.',
                    'attributes' => ['autocomplete' => 'off'],
                ]) ?>
                <?= $field('year_published', [
                    'hint' => 'Např. 1936.',
                    'attributes' => ['inputmode' => 'numeric', 'autocomplete' => 'off'],
                ]) ?>
            </div>
        </fieldset>

        <fieldset class="form-section">
            <legend class="form-section__title">
                Doplňující údaje <span class="form-section__note">(nepovinné)</span>
            </legend>

            <datalist id="genre-options">
                <?php foreach ($genres as $genre): ?>
                    <option value="<?= e($genre) ?>"></option>
                <?php endforeach; ?>
            </datalist>

            <?php // Krátké údaje 2×2 vlevo, anotace vpravo – formulář se vejde na obrazovku ?>
            <div class="form-details">
                <div class="form-grid form-grid--details">
                    <?= $field('genre', [
                        'hint' => 'Z nabídky nebo nový.',
                        'attributes' => ['list' => 'genre-options', 'autocomplete' => 'off'],
                    ]) ?>
                    <?= $field('rating', [
                        'hint' => 'Od 1 do 5 hvězdiček.',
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
                        'hint' => 'Např. 288.',
                        'attributes' => ['inputmode' => 'numeric', 'autocomplete' => 'off'],
                    ]) ?>
                    <?= $field('isbn', [
                        'hint' => '10 nebo 13 číslic.',
                        'attributes' => ['autocomplete' => 'off', 'spellcheck' => 'false'],
                    ]) ?>
                </div>

                <?= $field('annotation', [
                    'type' => 'textarea',
                    'hint' => 'Krátký popis děje. Odstavce oddělte prázdným řádkem.',
                    'modifier' => 'form-field--fill',
                    'attributes' => ['rows' => 4],
                ]) ?>
            </div>
        </fieldset>

        <div class="form-actions">
            <button class="button button--primary" type="submit" data-busy-text="Ukládám…">Uložit knihu</button>
            <a class="button button--secondary" href="/admin">Zrušit</a>
        </div>
    </form>
</div>
