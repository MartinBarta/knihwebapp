<?php
/**
 * Společný layout všech stránek.
 *
 * @var string $content     obsah konkrétní stránky
 * @var string $currentPath aktuální URL (pro zvýraznění v navigaci)
 * @var string|null $title  titulek stránky
 */
$pageTitle = isset($title) ? $title . ' | Knihovna' : 'Knihovna';
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
</head>
<body>
    <a class="skip-link" href="#obsah">Přeskočit na obsah</a>

    <header class="site-header">
        <a class="site-header__logo" href="/">Knihovna</a>
        <nav class="site-nav" aria-label="Hlavní navigace">
            <a href="/" <?= $currentPath === '/' ? 'aria-current="page"' : '' ?>>Knihy</a>
        </nav>
    </header>

    <main id="obsah" class="site-main">
        <?= $content ?>
    </main>

    <footer class="site-footer">
        <p>Knihovna – evidence knih</p>
    </footer>
</body>
</html>
