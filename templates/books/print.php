<?php
/**
 * Tisková verze seznamu knih. Po načtení se automaticky otevře dialog tisku
 * (data-autoprint). Na obrazovce zůstává lišta s tlačítky, která se netiskne.
 *
 * @var list<array{id: int, title: string, author: string, year_published: int}> $books
 * @var App\Repository\BookListQuery $query
 * @var DateTimeImmutable $printedAt
 * @var string $backUrl
 */

$sortLabels = ['nazev' => 'názvu', 'autor' => 'autora', 'rok' => 'roku vydání'];
?>
<div class="print-toolbar no-print">
    <a class="back-link" href="<?= e($backUrl) ?>">
        <span aria-hidden="true">←</span> Zpět na seznam knih
    </a>
    <button class="button button--primary" type="button" data-print>Vytisknout</button>
</div>

<div class="print-sheet" data-autoprint>
    <header class="print-sheet__header">
        <h1>Seznam knih</h1>
        <p class="print-sheet__meta">
            <?= e(plural(count($books), 'kniha', 'knihy', 'knih')) ?>
            · seřazeno podle <?= e($sortLabels[$query->sort]) ?> (<?= $query->direction === 'sestupne' ? 'sestupně' : 'vzestupně' ?>)
            <?php if ($query->isSearching()): ?>
                · hledání „<?= e($query->search) ?>“
            <?php endif; ?>
            · vytištěno <?= e($printedAt->format('j. n. Y')) ?>
        </p>
    </header>

    <?php if ($books === []): ?>
        <p>Seznam neobsahuje žádné knihy.</p>
    <?php else: ?>
        <table class="print-table">
            <thead>
                <tr>
                    <th scope="col" class="print-table__number">#</th>
                    <th scope="col">Název</th>
                    <th scope="col">Autor</th>
                    <th scope="col" class="print-table__year">Rok vydání</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($books as $index => $book): ?>
                    <tr>
                        <td class="print-table__number"><?= e($index + 1) ?></td>
                        <td><?= e($book['title']) ?></td>
                        <td><?= e($book['author']) ?></td>
                        <td class="print-table__year"><?= e($book['year_published']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
