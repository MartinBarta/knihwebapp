<?php
/**
 * Veřejný výpis knih s hledáním, řazením a stránkováním.
 *
 * @var list<array{id: int, title: string, author: string, year_published: int}> $books
 * @var App\Repository\BookListQuery $query
 * @var int $total počet knih odpovídajících hledání
 * @var int $pages počet stránek
 */

$from = $query->offset() + 1;
$to = $query->offset() + count($books);
?>
<div class="page-header">
    <div>
        <h1>Seznam knih</h1>
        <?php if ($total > 0): ?>
            <p class="page-header__meta">
                <?php if ($query->isSearching()): ?>
                    Výsledky hledání „<?= e($query->search) ?>“: <?= e(plural($total, 'kniha', 'knihy', 'knih')) ?>
                <?php else: ?>
                    V evidenci je <?= e(plural($total, 'kniha', 'knihy', 'knih')) ?>
                <?php endif; ?>
                <?php if ($pages > 1): ?>
                    · zobrazeno <?= e($from) ?>–<?= e($to) ?>
                <?php endif; ?>
            </p>
        <?php endif; ?>
    </div>

    <?php if ($total > 0): ?>
        <?php // Tiskne se celý seznam (ne jen aktuální stránka), při hledání jen nalezené knihy ?>
        <a class="button button--secondary" href="<?= e($query->url('/tisk')) ?>">
            <svg class="button__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M6 9V2h12v7"/>
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                <path d="M6 14h12v8H6z"/>
            </svg>
            <?= $query->isSearching() ? 'Vytisknout výsledky' : 'Vytisknout seznam' ?>
        </a>
    <?php endif; ?>
</div>

<?php if ($total > 0 || $query->isSearching()): ?>
    <form class="search-form" method="get" action="/" role="search">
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
                <a class="button button--secondary" href="/">Zrušit hledání</a>
            <?php endif; ?>
        </div>
    </form>
<?php endif; ?>

<?php if ($total === 0 && $query->isSearching()): ?>
    <div class="empty-state">
        <p class="empty-state__title">Pro „<?= e($query->search) ?>“ jsme nic nenašli.</p>
        <p>Zkontrolujte překlep nebo zkuste zadat jen část názvu či příjmení autora.</p>
        <p><a href="/">Zobrazit všechny knihy</a></p>
    </div>
<?php elseif ($total === 0): ?>
    <div class="empty-state">
        <p class="empty-state__title">Zatím tu nejsou žádné knihy.</p>
        <p>Jakmile budou knihy přidány do evidence, zobrazí se zde.</p>
    </div>
<?php else: ?>
    <div class="table-wrapper">
        <table class="book-table">
            <thead>
                <tr>
                    <?= $this->partial('sort-header', ['query' => $query, 'sort' => 'nazev', 'label' => 'Název']) ?>
                    <?= $this->partial('sort-header', ['query' => $query, 'sort' => 'autor', 'label' => 'Autor']) ?>
                    <?= $this->partial('sort-header', [
                        'query' => $query, 'sort' => 'rok', 'label' => 'Rok vydání', 'class' => 'book-table__year',
                    ]) ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($books as $book): ?>
                    <tr>
                        <td>
                            <a class="book-table__link" href="<?= e($query->url('/kniha/' . $book['id'])) ?>"><?= e($book['title']) ?></a>
                        </td>
                        <td><?= e($book['author']) ?></td>
                        <td class="book-table__year"><?= e($book['year_published']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?= $this->partial('pagination', ['query' => $query, 'pages' => $pages]) ?>
<?php endif; ?>
