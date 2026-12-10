<?php
/**
 * Veřejný výpis knih.
 *
 * @var list<array{id: int, title: string, author: string, year_published: int}> $books
 */
?>
<div class="page-header">
    <div>
        <h1>Seznam knih</h1>
        <?php if ($books !== []): ?>
            <p class="page-header__meta">V evidenci je <?= e(plural(count($books), 'kniha', 'knihy', 'knih')) ?>.</p>
        <?php endif; ?>
    </div>
</div>

<?php if ($books === []): ?>
    <div class="empty-state">
        <p class="empty-state__title">Zatím tu nejsou žádné knihy.</p>
        <p>Jakmile budou knihy přidány do evidence, zobrazí se zde.</p>
    </div>
<?php else: ?>
    <div class="table-wrapper">
        <table class="book-table">
            <thead>
                <tr>
                    <th scope="col">Název</th>
                    <th scope="col">Autor</th>
                    <th scope="col" class="book-table__year">Rok vydání</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($books as $book): ?>
                    <tr>
                        <td>
                            <a class="book-table__link" href="/kniha/<?= e($book['id']) ?>"><?= e($book['title']) ?></a>
                        </td>
                        <td><?= e($book['author']) ?></td>
                        <td class="book-table__year"><?= e($book['year_published']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
