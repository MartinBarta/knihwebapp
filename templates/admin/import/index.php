<?php
/**
 * Import knih z JSON souboru.
 *
 * @var array{total: int, new: int, existing: int, invalid: int}|null $preview přehled připraveného souboru
 * @var string|null $fileError proč připravený soubor nejde importovat
 * @var App\Service\ImportResult|null $result výsledek právě dokončeného importu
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
    <section class="import-result<?= $result->errors !== [] ? ' import-result--with-errors' : '' ?>" id="vysledek" tabindex="-1" aria-labelledby="import-result-title" data-autofocus>
        <h2 class="import-result__title" id="import-result-title">
            <?= $result->errors === [] ? 'Import dokončen' : 'Import dokončen s chybami' ?>
        </h2>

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
        <div class="alert alert--error"><?= e($fileError) ?></div>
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
