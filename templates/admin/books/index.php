<?php
/**
 * Administrace – přehled knih s hledáním, řazením, stránkováním a mazáním.
 *
 * @var list<array{id: int, title: string, author: string, year_published: int, rating: ?int, created_at: string}> $books
 * @var App\Repository\BookListQuery $query
 * @var int $total
 * @var int $pages
 */

$from = $query->offset() + 1;
$to = $query->offset() + count($books);
?>
<div class="page-header">
    <div>
        <h1>Správa knih</h1>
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
    </div>

    <div class="page-header__actions">
        <a class="button button--secondary" href="/admin/import">Importovat knihy</a>
        <a class="button button--primary" href="/admin/knihy/nova">
            <span aria-hidden="true">+</span> Přidat knihu
        </a>
    </div>
</div>

<?php if ($total > 0 || $query->isSearching()): ?>
    <?= $this->partial('search-form', ['query' => $query, 'path' => '/admin']) ?>
<?php endif; ?>

<?php if ($total === 0 && $query->isSearching()): ?>
    <div class="empty-state">
        <p class="empty-state__title">Pro „<?= e($query->search) ?>“ jsme nic nenašli.</p>
        <p><a href="/admin">Zobrazit všechny knihy</a></p>
    </div>
<?php elseif ($total === 0): ?>
    <div class="empty-state">
        <p class="empty-state__title">V evidenci zatím nejsou žádné knihy.</p>
        <p>
            <a href="/admin/knihy/nova">Přidejte první knihu</a>
            nebo <a href="/admin/import">nahrajte připravené knihy</a> jedním kliknutím.
        </p>
    </div>
<?php else: ?>
    <div class="table-wrapper">
        <table class="book-table book-table--admin">
            <thead>
                <tr>
                    <?= $this->partial('sort-header', ['query' => $query, 'path' => '/admin', 'sort' => 'nazev', 'label' => 'Název']) ?>
                    <?= $this->partial('sort-header', [
                        'query' => $query, 'path' => '/admin', 'sort' => 'autor', 'label' => 'Autor', 'class' => 'book-table__author',
                    ]) ?>
                    <?= $this->partial('sort-header', [
                        'query' => $query, 'path' => '/admin', 'sort' => 'rok', 'label' => 'Rok', 'class' => 'book-table__year',
                    ]) ?>
                    <th scope="col" class="book-table__optional-md">Hodnocení</th>
                    <th scope="col" class="book-table__optional-lg">Přidáno</th>
                    <th scope="col" class="book-table__actions"><span class="visually-hidden">Akce</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($books as $book): ?>
                    <tr>
                        <td class="book-table__title">
                            <?= e($book['title']) ?>
                            <?php // Na telefonu je sloupec Autor skrytý – autor se ukáže pod názvem ?>
                            <span class="book-table__author-inline"><?= e($book['author']) ?></span>
                        </td>
                        <td class="book-table__author"><?= e($book['author']) ?></td>
                        <td class="book-table__year"><?= e($book['year_published']) ?></td>
                        <td class="book-table__nowrap book-table__optional-md">
                            <?= $this->partial('rating', ['rating' => $book['rating'], 'compact' => true]) ?>
                        </td>
                        <td class="book-table__nowrap book-table__optional-lg">
                            <time datetime="<?= e(date('Y-m-d', strtotime($book['created_at']))) ?>">
                                <?= e(date('j. n. Y', strtotime($book['created_at']))) ?>
                            </time>
                        </td>
                        <td class="book-table__actions">
                            <div class="row-actions">
                                <a class="row-actions__link" href="/kniha/<?= e($book['id']) ?>">
                                    Zobrazit<span class="visually-hidden"> knihu <?= e($book['title']) ?></span>
                                </a>
                                <form method="post" action="<?= e($query->url('/admin/knihy/' . $book['id'] . '/smazat')) ?>"
                                      data-confirm="Opravdu chcete smazat knihu „<?= e($book['title']) ?>“? Tuto akci nelze vrátit.">
                                    <?= $this->partial('csrf') ?>
                                    <button class="row-actions__delete" type="submit">
                                        Smazat<span class="visually-hidden"> knihu <?= e($book['title']) ?></span>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?= $this->partial('pagination', ['query' => $query, 'pages' => $pages, 'path' => '/admin']) ?>
<?php endif; ?>
