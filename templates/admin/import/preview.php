<?php
/**
 * Náhled nahraného souboru před importem. Nic se zatím neuložilo –
 * uživatel vidí, jak aplikace soubor pochopila, a import potvrdí nebo zruší.
 *
 * @var string $source název nahraného souboru
 * @var list<array{position: int, title: string, author: string, year: string,
 *                 status: string, messages: list<string>}> $rows
 * @var array{new: int, existing: int, invalid: int} $counts
 */

$statusLabels = [
    'new' => 'Nová',
    'existing' => 'Už v evidenci',
    'invalid' => 'Chyba',
];

// Chybějící název nebo autor zobrazíme pomlčkou
$orDash = static fn (string $value): string =>
    $value !== '' ? e($value) : '<span class="import-preview__empty">—</span>';
?>
<nav class="back-nav" aria-label="Navigace zpět">
    <a class="back-link" href="/admin/import"><span aria-hidden="true">←</span> Zpět na import</a>
</nav>

<div class="page-header">
    <div>
        <h1>Náhled importu</h1>
        <p class="page-header__meta">
            Soubor <strong><?= e($source) ?></strong> – zkontrolujte, jak aplikace soubor pochopila.
            Do evidence se zatím nic neuložilo.
        </p>
    </div>
</div>

<section class="import-preview" aria-labelledby="preview-summary-title">
    <h2 class="visually-hidden" id="preview-summary-title">Souhrn</h2>
    <ul class="import-stats">
        <li class="import-stats__item import-stats__item--success">
            <span class="import-stats__number"><?= e($counts['new']) ?></span>
            <span class="import-stats__label">se nahraje</span>
        </li>
        <li class="import-stats__item">
            <span class="import-stats__number"><?= e($counts['existing']) ?></span>
            <span class="import-stats__label">přeskočí se <small>(už v evidenci)</small></span>
        </li>
        <li class="import-stats__item<?= $counts['invalid'] > 0 ? ' import-stats__item--danger' : '' ?>">
            <span class="import-stats__number"><?= e($counts['invalid']) ?></span>
            <span class="import-stats__label">s chybou <small>(nenahraje se)</small></span>
        </li>
    </ul>

    <div class="import-preview__actions">
        <?php if ($counts['new'] > 0): ?>
            <form method="post" action="/admin/import/potvrdit">
                <?= $this->partial('csrf') ?>
                <button class="button button--primary" type="submit" data-busy-text="Importuji…">
                    Importovat <?= e(plural($counts['new'], 'knihu', 'knihy', 'knih')) ?>
                </button>
            </form>
        <?php else: ?>
            <p class="import-preview__nothing">V souboru není žádná nová kniha, kterou by šlo importovat.</p>
        <?php endif; ?>
        <form method="post" action="/admin/import/zrusit">
            <?= $this->partial('csrf') ?>
            <button class="button button--secondary" type="submit">Zrušit</button>
        </form>
    </div>

    <div class="table-wrapper">
        <table class="book-table import-preview__table">
            <caption class="visually-hidden">Knihy v souboru a co se s nimi při importu stane</caption>
            <thead>
                <tr>
                    <th scope="col" class="book-table__year">
                        Č.<span class="visually-hidden"> knihy v souboru</span>
                    </th>
                    <th scope="col">Název</th>
                    <th scope="col">Autor</th>
                    <th scope="col" class="book-table__year">Rok</th>
                    <th scope="col">Stav</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td class="book-table__year"><?= e($row['position']) ?></td>
                        <td class="book-table__title"><?= $orDash($row['title']) ?></td>
                        <td><?= $orDash($row['author']) ?></td>
                        <td class="book-table__year"><?= e($row['year']) ?></td>
                        <td>
                            <span class="status-badge status-badge--<?= e($row['status']) ?>">
                                <?= e($statusLabels[$row['status']]) ?>
                            </span>
                            <?php if ($row['messages'] !== []): ?>
                                <ul class="import-preview__messages">
                                    <?php foreach ($row['messages'] as $message): ?>
                                        <li><?= e($message) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
