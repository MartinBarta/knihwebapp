<?php
/**
 * Záhlaví sloupce, podle kterého lze řadit. Kliknutím se řadí vzestupně,
 * dalším kliknutím sestupně. aria-sort sdělí aktuální řazení čtečkám obrazovky.
 *
 * @var App\Repository\BookListQuery $query
 * @var string $sort  klíč řazení (nazev, autor, rok)
 * @var string $label text záhlaví
 * @var string|null $class
 * @var string|null $path stránka výpisu (/ nebo /admin), výchozí /
 */

$path ??= '/';
$isActive = $query->sort === $sort;
$isDescending = $isActive && $query->direction === 'sestupne';
$ariaSort = $isActive ? ($isDescending ? 'descending' : 'ascending') : null;
$nextLabel = $isActive && !$isDescending ? 'sestupně' : 'vzestupně';
?>
<th scope="col" class="<?= e($class ?? '') ?>"<?= $ariaSort ? ' aria-sort="' . $ariaSort . '"' : '' ?>>
    <a class="sort-link<?= $isActive ? ' sort-link--active' : '' ?>"
       href="<?= e($query->withSort($sort)->url($path)) ?>"
       title="Seřadit <?= e($nextLabel) ?>">
        <?= e($label) ?>
        <span class="sort-link__icon" aria-hidden="true"><?= $isActive ? ($isDescending ? '↓' : '↑') : '↕' ?></span>
    </a>
</th>
