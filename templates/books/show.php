<?php
/**
 * Detail knihy.
 *
 * @var array{id: int, title: string, author: string, year_published: int, annotation: ?string,
 *            rating: ?int, genre: ?string, isbn: ?string, pages: ?int} $book
 * @var string $backUrl odkaz na seznam se zachovaným hledáním a řazením
 */

// Anotace rozdělená na odstavce podle prázdných řádků
$paragraphs = $book['annotation'] !== null && trim($book['annotation']) !== ''
    ? preg_split('/\R{2,}/', trim($book['annotation']))
    : [];
?>
<nav class="back-nav" aria-label="Navigace zpět">
    <a class="back-link" href="<?= e($backUrl) ?>">
        <span aria-hidden="true">←</span> Zpět na seznam knih
    </a>
</nav>

<article class="book-detail">
    <header class="book-detail__header">
        <?php if ($book['genre'] !== null): ?>
            <p class="book-detail__genre"><?= e($book['genre']) ?></p>
        <?php endif; ?>
        <h1><?= e($book['title']) ?></h1>
        <p class="book-detail__author"><?= e($book['author']) ?></p>
        <?= $this->partial('rating', ['rating' => $book['rating']]) ?>
    </header>

    <div class="book-detail__body">
        <section class="book-detail__annotation" aria-labelledby="anotace">
            <h2 id="anotace">Anotace</h2>
            <?php if ($paragraphs === []): ?>
                <p class="text-muted">Anotace k této knize zatím není k dispozici.</p>
            <?php else: ?>
                <?php foreach ($paragraphs as $paragraph): ?>
                    <p><?= nl2br(e($paragraph)) ?></p>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <aside class="book-detail__facts" aria-labelledby="udaje">
            <h2 id="udaje">Údaje o knize</h2>
            <dl>
                <div>
                    <dt>Rok vydání</dt>
                    <dd><?= e($book['year_published']) ?></dd>
                </div>
                <?php if ($book['genre'] !== null): ?>
                    <div>
                        <dt>Žánr</dt>
                        <dd><?= e($book['genre']) ?></dd>
                    </div>
                <?php endif; ?>
                <?php if ($book['pages'] !== null): ?>
                    <div>
                        <dt>Počet stran</dt>
                        <dd><?= e($book['pages']) ?></dd>
                    </div>
                <?php endif; ?>
                <?php if ($book['isbn'] !== null): ?>
                    <div>
                        <dt>ISBN</dt>
                        <dd><?= e($book['isbn']) ?></dd>
                    </div>
                <?php endif; ?>
            </dl>
        </aside>
    </div>
</article>
