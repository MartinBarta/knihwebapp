<?php
/**
 * Jedno pole formuláře: popisek, nápověda, chybová hláška a samotné pole.
 *
 * Nápověda i chyba jsou s polem propojené přes aria-describedby, takže je
 * čtečka obrazovky přečte spolu s polem. Chybné pole má aria-invalid="true".
 *
 * @var string $name     název pole (a zároveň id)
 * @var string $label
 * @var string $value
 * @var string|null $error
 * @var string|null $hint    nápověda pod popiskem
 * @var bool|null $optional  zobrazí „(nepovinné)“
 *
 * Povinné pole (atribut required) má u popisku červenou hvězdičku. Čtečka
 * obrazovky ji nečte – povinnost oznámí sám atribut required.
 * @var string|null $type    text | textarea | select
 * @var array<string, string>|null $options možnosti pro select (hodnota → text)
 * @var array<string, string|int|bool>|null $attributes další atributy pole (inputmode, maxlength…)
 * @var string|null $modifier třída pro šířku pole (např. form-field--narrow)
 */

$type ??= 'text';
$error ??= null;
$hint ??= null;
$optional ??= false;
$attributes ??= [];
$modifier ??= '';
$required = ($attributes['required'] ?? false) === true;

$describedBy = array_filter([
    $hint !== null ? $name . '-hint' : null,
    $error !== null ? $name . '-error' : null,
]);

$attributeHtml = '';
foreach ($attributes as $attribute => $attributeValue) {
    if ($attributeValue === true) {
        $attributeHtml .= ' ' . e($attribute);
    } elseif ($attributeValue !== false) {
        $attributeHtml .= sprintf(' %s="%s"', e($attribute), e($attributeValue));
    }
}

$commonAttributes = sprintf(
    'id="%1$s" name="%1$s"%2$s%3$s%4$s',
    e($name),
    $describedBy !== [] ? ' aria-describedby="' . e(implode(' ', $describedBy)) . '"' : '',
    $error !== null ? ' aria-invalid="true"' : '',
    $attributeHtml,
);
?>
<div class="form-field <?= e($modifier) ?><?= $error !== null ? ' form-field--error' : '' ?>">
    <label class="form-field__label" for="<?= e($name) ?>">
        <?= e($label) ?>
        <?php if ($required): ?>
            <span class="form-field__required" aria-hidden="true">*</span>
        <?php endif; ?>
        <?php if ($optional): ?>
            <span class="form-field__optional">(nepovinné)</span>
        <?php endif; ?>
    </label>

    <?php if ($hint !== null): ?>
        <p class="form-field__hint" id="<?= e($name) ?>-hint"><?= e($hint) ?></p>
    <?php endif; ?>

    <?php if ($error !== null): ?>
        <p class="form-field__error" id="<?= e($name) ?>-error">
            <span class="visually-hidden">Chyba: </span><?= e($error) ?>
        </p>
    <?php endif; ?>

    <?php if ($type === 'textarea'): ?>
        <textarea class="input input--textarea" <?= $commonAttributes ?>><?= e($value) ?></textarea>
    <?php elseif ($type === 'select'): ?>
        <select class="input input--select" <?= $commonAttributes ?>>
            <?php foreach ($options ?? [] as $optionValue => $optionLabel): ?>
                <option value="<?= e($optionValue) ?>" <?= (string) $optionValue === $value ? 'selected' : '' ?>><?= e($optionLabel) ?></option>
            <?php endforeach; ?>
        </select>
    <?php else: ?>
        <input class="input" type="<?= e($type) ?>" value="<?= e($value) ?>" <?= $commonAttributes ?>>
    <?php endif; ?>
</div>
