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
    <link rel="icon" href="<?= e(asset('favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body>
    <a class="skip-link" href="#obsah">Přeskočit na obsah</a>

    <header class="site-header">
        <div class="container site-header__inner">
            <a class="site-header__logo" href="/">
                <svg class="site-header__logo-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 19.5V5a2 2 0 0 1 2-2h14v16H6.5a2.5 2.5 0 0 0 0 5H20"/>
                    <path d="M9 7h7"/>
                </svg>
                Knihovna
            </a>
            <nav class="site-nav" aria-label="Hlavní navigace">
                <a href="/" <?= $currentPath === '/' ? 'aria-current="page"' : '' ?>>Knihy</a>
            </nav>
        </div>
    </header>

    <main id="obsah" class="site-main">
        <div class="container">
            <?= $content ?>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container">
            <p>Knihovna – evidence knih</p>
        </div>
    </footer>
</body>
</html>
