<?php
/**
 * Import knih – z připraveného souboru nebo z vlastního CSV (Excel) či JSON.
 *
 * @var array{total: int, new: int, existing: int, invalid: int}|null $preview přehled připraveného souboru
 * @var string|null $fileError proč připravený soubor nejde importovat
 * @var App\Service\ImportResult|null $result výsledek právě dokončeného importu
 * @var string $resultSource ze kterého souboru import proběhl
 * @var string|null $uploadError chyba u nahrávaného souboru
 * @var string $sampleCsvUrl odkaz na vzorový CSV soubor
 * @var string $sampleJsonUrl odkaz na vzorový JSON soubor
 * @var int $maxUploadBytes
 * @var array{required: string, extension: string, size: string} $uploadMessages
 */

// „1 kniha je“, „2 knihy jsou“, „5 knih je“
$booksAre = static fn (int $count): string => plural($count, 'kniha', 'knihy', 'knih')
    . ($count >= 2 && $count <= 4 ? ' jsou' : ' je');
?>
<nav class="back-nav" aria-label="Navigace zpět">
    <a class="back-link" href="/admin"><span aria-hidden="true">←</span> Zpět na správu knih</a>
</nav>

<div class="page-header">
    <div>
        <h1>Import knih</h1>
        <p class="page-header__meta">
            Knihy se stejným názvem a autorem, jaké už v evidenci jsou, se přeskočí.
            Import proto můžete spustit opakovaně – třeba když knihy omylem smažete.
        </p>
    </div>
</div>

<?php if ($result !== null): ?>
    <?php // Po importu dostane souhrn fokus (app.js), aby ho čtečka obrazovky hned přečetla ?>
    <section class="import-result<?= $result->errors !== [] ? ' import-result--with-errors' : '' ?>"
             id="vysledek" tabindex="-1" aria-labelledby="import-result-title" data-autofocus>
        <h2 class="import-result__title" id="import-result-title">
            <?= $result->errors === [] ? 'Import dokončen' : 'Import dokončen s chybami' ?>
        </h2>
        <?php if ($resultSource !== ''): ?>
            <p class="import-result__source">Soubor: <strong><?= e($resultSource) ?></strong></p>
        <?php endif; ?>

        <ul class="import-stats">
            <li class="import-stats__item import-stats__item--success">
                <span class="import-stats__number"><?= e(count($result->imported)) ?></span>
                <span class="import-stats__label">nahráno</span>
            </li>
            <li class="import-stats__item">
                <span class="import-stats__number"><?= e(count($result->skipped)) ?></span>
                <span class="import-stats__label">přeskočeno <small>(už v evidenci)</small></span>
            </li>
            <li class="import-stats__item<?= $result->errors !== [] ? ' import-stats__item--danger' : '' ?>">
                <span class="import-stats__number"><?= e(count($result->errors)) ?></span>
                <span class="import-stats__label">s chybou</span>
            </li>
        </ul>

        <?php if ($result->errors !== []): ?>
            <div class="import-errors">
                <h3 class="import-errors__title">Tyto knihy se nenahrály</h3>
                <ul class="import-errors__list">
                    <?php foreach ($result->errors as $error): ?>
                        <li>
                            <strong><?= e($error['label']) ?></strong>
                            <ul>
                                <?php foreach ($error['messages'] as $message): ?>
                                    <li><?= e($message) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p class="import-errors__hint">
                    Opravte je v souboru a spusťte import znovu – knihy, které se už nahrály, se přeskočí.
                </p>
            </div>
        <?php endif; ?>

        <?php foreach (['imported' => 'Nahrané knihy', 'skipped' => 'Přeskočené knihy'] as $group => $heading): ?>
            <?php if ($result->$group !== []): ?>
                <details class="import-details">
                    <summary><?= e($heading) ?> (<?= e(count($result->$group)) ?>)</summary>
                    <ul class="import-details__list">
                        <?php foreach ($result->$group as $book): ?>
                            <li><?= e($book['title']) ?> <span class="import-details__author">– <?= e($book['author']) ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                </details>
            <?php endif; ?>
        <?php endforeach; ?>

        <p class="import-result__actions">
            <a class="button button--secondary" href="/admin">Zobrazit knihy v administraci</a>
        </p>
    </section>
<?php endif; ?>

<section class="import-card" aria-labelledby="prepared-title">
    <h2 class="import-card__title" id="prepared-title">Připravené knihy</h2>
    <p>
        Soubor <code>data/books.json</code> s ukázkovými knihami – českou i světovou klasikou
        s anotacemi a hodnocením.
    </p>

    <?php if ($fileError !== null): ?>
        <?= $this->partial('alert', ['type' => 'error', 'message' => $fileError]) ?>
    <?php elseif ($preview !== null): ?>
        <?php if ($preview['new'] > 0): ?>
            <p class="import-card__status">
                Soubor obsahuje <?= e(plural($preview['total'], 'knihu', 'knihy', 'knih')) ?>.
                <strong>V evidenci chybí <?= e(plural($preview['new'], 'kniha', 'knihy', 'knih')) ?></strong><?=
                    $preview['existing'] > 0 ? e(', ' . $booksAre($preview['existing']) . ' už v evidenci a přeskočí se') : ''
                ?>.
            </p>

            <form method="post" action="/admin/import/pripravene">
                <?= $this->partial('csrf') ?>
                <button class="button button--primary" type="submit" data-busy-text="Importuji…">
                    Importovat připravené knihy
                </button>
            </form>
        <?php else: ?>
            <p class="import-card__status import-card__status--done">
                <span aria-hidden="true">✓</span>
                Všechny knihy ze souboru už v evidenci jsou, není co importovat.
            </p>
        <?php endif; ?>

        <?php if ($preview['invalid'] > 0): ?>
            <p class="import-card__warning">
                <?= e($booksAre($preview['invalid'])) ?> v souboru s chybou a nenahraje se.
                Podrobnosti uvidíte po importu.
            </p>
        <?php endif; ?>
    <?php endif; ?>
</section>

<section class="import-card" aria-labelledby="upload-title">
    <h2 class="import-card__title" id="upload-title">Vlastní seznam knih</h2>
    <p>
        Máte seznam knih v Excelu? Uložte ho jako <strong>CSV</strong>
        (Soubor → Uložit jako → CSV) a nahrajte ho sem. Aplikace pozná sloupce podle
        záhlaví – Název, Autor, Rok vydání… – a před uložením ukáže náhled.
    </p>

    <div class="import-card__samples">
        <a class="button button--secondary" href="<?= e($sampleCsvUrl) ?>" download>
            <svg class="button__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 3v12m0 0-5-5m5 5 5-5M5 21h14"/>
            </svg>
            Vzorová tabulka (CSV pro Excel)
        </a>
        <a class="button button--secondary" href="<?= e($sampleJsonUrl) ?>" download>
            <svg class="button__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 3v12m0 0-5-5m5 5 5-5M5 21h14"/>
            </svg>
            Vzorový JSON
        </a>
    </div>

    <details class="import-details import-format">
        <summary>Jak má soubor vypadat?</summary>
        <div class="import-format__body">
            <p>
                <strong>CSV (tabulka):</strong> první řádek obsahuje názvy sloupců, každý další řádek
                jednu knihu. Na pořadí sloupců ani na diakritice v záhlaví nezáleží, sloupce navíc
                se ignorují. Oddělovač (středník nebo čárku) i kódování z Excelu aplikace pozná sama.
            </p>
            <div class="table-wrapper">
                <table class="import-format__table">
                    <thead>
                        <tr>
                            <th scope="col">Sloupec v CSV</th>
                            <th scope="col">Klíč v JSON</th>
                            <th scope="col">Údaj</th>
                            <th scope="col">Povinný</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td>Název</td><td><code>title</code></td><td>název knihy</td><td>ano</td></tr>
                        <tr><td>Autor</td><td><code>author</code></td><td>jméno a příjmení</td><td>ano</td></tr>
                        <tr><td>Rok vydání</td><td><code>year_published</code></td><td>např. 1936</td><td>ano</td></tr>
                        <tr><td>Žánr</td><td><code>genre</code></td><td>např. Román</td><td>ne</td></tr>
                        <tr><td>Hodnocení</td><td><code>rating</code></td><td>1–5</td><td>ne</td></tr>
                        <tr><td>Počet stran</td><td><code>pages</code></td><td>např. 288</td><td>ne</td></tr>
                        <tr><td>ISBN</td><td><code>isbn</code></td><td>ISBN-10 nebo ISBN-13</td><td>ne</td></tr>
                        <tr><td>Anotace</td><td><code>annotation</code></td><td>popis knihy</td><td>ne</td></tr>
                    </tbody>
                </table>
            </div>
            <p>Nejmenší možný soubor CSV s jednou knihou:</p>
            <pre class="import-format__example"><code>Název;Autor;Rok vydání
Robinson Crusoe;Daniel Defoe;1719</code></pre>
            <p>Stejná kniha v JSON:</p>
            <pre class="import-format__example"><code>[
  { "title": "Robinson Crusoe", "author": "Daniel Defoe", "year_published": 1719 }
]</code></pre>
        </div>
    </details>

    <form class="form import-upload" method="post" action="/admin/import/soubor"
          enctype="multipart/form-data" data-validate>
        <?= $this->partial('csrf') ?>

        <?= $this->partial('form-field', [
            'name' => 'file',
            'label' => 'Soubor CSV nebo JSON',
            'value' => '',
            'type' => 'file',
            'error' => $uploadError,
            'hint' => sprintf('Nejvýše 2 MB a %s najednou.', plural(App\Service\BookImporter::MAX_BOOKS, 'kniha', 'knihy', 'knih')),
            'attributes' => [
                'accept' => '.csv,text/csv,.json,application/json',
                'required' => true,
                // Po neúspěšném nahrání se fokus vrátí rovnou na pole s chybou
                'autofocus' => $uploadError !== null,
                'data-max-size' => $maxUploadBytes,
                'data-extension' => '.csv,.json',
                'data-error-required' => $uploadMessages['required'],
                'data-error-size' => $uploadMessages['size'],
                'data-error-extension' => $uploadMessages['extension'],
            ],
        ]) ?>

        <button class="button button--primary" type="submit" data-busy-text="Načítám…">Nahrát a zobrazit náhled</button>
    </form>
</section>
