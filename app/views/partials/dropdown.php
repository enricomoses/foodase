<?php
declare(strict_types=1);

/**
 * Partial reusable Custom Dropdown FoodEase.
 *
 * Secara otomatis ditingkatkan oleh `public/assets/js/core/dropdown.js` menjadi
 * custom dropdown non-native (WAI-ARIA combobox/listbox, portal anti-clipping,
 * pencarian opsional, navigasi keyboard penuh, dan sinkronisasi FormData).
 *
 * Contoh penggunaan:
 *   <?= View::partial('dropdown', [
 *       'id'          => 'select-type',
 *       'name'        => 'type',
 *       'selected'    => '',
 *       'class'       => 'w-full',
 *       'size'        => 'md',        // sm | md | md-lg | lg
 *       'searchable'  => 'auto',      // 'auto' | true | false
 *       'options'     => [
 *           ''         => 'Semua Tipe',
 *           'dine_in'  => 'Makan di tempat',
 *           'takeaway' => 'Bawa pulang',
 *       ],
 *   ]) ?>
 */

$id                = isset($id) ? (string) $id : '';
$name              = isset($name) ? (string) $name : '';
$selected          = isset($selected) ? (string) $selected : '';
$placeholder       = isset($placeholder) ? (string) $placeholder : '';
$placeholderI18n   = isset($placeholderI18n) ? (string) $placeholderI18n : '';
$options           = isset($options) && is_array($options) ? $options : [];
$class             = isset($class) ? trim((string) $class) : 'w-full';
$size              = isset($size) ? (string) $size : 'auto';
$variant           = isset($variant) ? (string) $variant : 'auto';
$searchable        = $searchable ?? 'auto';
$searchPlaceholder = isset($searchPlaceholder) ? (string) $searchPlaceholder : '';
$emptyText         = isset($emptyText) ? (string) $emptyText : '';
$disabled          = !empty($disabled);
$required          = !empty($required);
$ariaLabel         = isset($ariaLabel) ? (string) $ariaLabel : '';
$attrs             = isset($attrs) && is_array($attrs) ? $attrs : [];

$searchableAttr = is_bool($searchable)
    ? ($searchable ? 'true' : 'false')
    : (string) $searchable;

$renderOption = static function (string $val, string $label, string $selectedVal, bool $optDisabled = false, string $hint = '', string $i18nKey = ''): string {
    $html = '<option value="' . e($val) . '"';
    if ($selectedVal !== '' && $selectedVal === $val) {
        $html .= ' selected';
    }
    if ($optDisabled) {
        $html .= ' disabled';
    }
    if ($hint !== '') {
        $html .= ' data-hint="' . e($hint) . '"';
    }
    if ($i18nKey !== '') {
        $html .= ' data-i18n="' . e($i18nKey) . '"';
    }
    $html .= '>' . e($label) . '</option>';
    return $html;
};
?>
<select
  <?php if ($id !== ''): ?>id="<?= e($id) ?>"<?php endif; ?>
  <?php if ($name !== ''): ?>name="<?= e($name) ?>"<?php endif; ?>
  <?php if ($class !== ''): ?>class="<?= e($class) ?>"<?php endif; ?>
  <?php if ($disabled): ?>disabled<?php endif; ?>
  <?php if ($required): ?>required<?php endif; ?>
  <?php if ($ariaLabel !== ''): ?>aria-label="<?= e($ariaLabel) ?>"<?php endif; ?>
  <?php if ($size !== '' && $size !== 'auto'): ?>data-dropdown-size="<?= e($size) ?>"<?php endif; ?>
  <?php if ($variant !== '' && $variant !== 'auto'): ?>data-dropdown-variant="<?= e($variant) ?>"<?php endif; ?>
  <?php if ($searchableAttr !== '' && $searchableAttr !== 'auto'): ?>data-dropdown-search="<?= e($searchableAttr) ?>"<?php endif; ?>
  <?php if ($searchPlaceholder !== ''): ?>data-dropdown-search-placeholder="<?= e($searchPlaceholder) ?>"<?php endif; ?>
  <?php if ($emptyText !== ''): ?>data-dropdown-empty="<?= e($emptyText) ?>"<?php endif; ?>
  <?php foreach ($attrs as $attrKey => $attrVal): ?>
    <?php if (preg_match('/^[a-zA-Z0-9_-]+$/', (string) $attrKey) === 1): ?>
      <?= e((string) $attrKey) ?>="<?= e((string) $attrVal) ?>"
    <?php endif; ?>
  <?php endforeach; ?>
>
  <?php if ($placeholder !== ''): ?>
    <option
      value=""
      disabled
      <?= $selected === '' ? 'selected' : '' ?>
      <?php if ($placeholderI18n !== ''): ?>data-i18n="<?= e($placeholderI18n) ?>"<?php endif; ?>
    ><?= e($placeholder) ?></option>
  <?php endif; ?>

  <?php foreach ($options as $key => $item): ?>
    <?php if (is_array($item) && isset($item['group'], $item['options']) && is_array($item['options'])): ?>
      <optgroup label="<?= e((string) $item['group']) ?>">
        <?php foreach ($item['options'] as $subKey => $subItem): ?>
          <?php if (is_array($subItem)): ?>
            <?= $renderOption(
                (string) ($subItem['value'] ?? $subKey),
                (string) ($subItem['label'] ?? ''),
                $selected,
                !empty($subItem['disabled']),
                (string) ($subItem['hint'] ?? ''),
                (string) ($subItem['i18n'] ?? '')
            ) ?>
          <?php else: ?>
            <?= $renderOption((string) $subKey, (string) $subItem, $selected) ?>
          <?php endif; ?>
        <?php endforeach; ?>
      </optgroup>
    <?php elseif (is_array($item)): ?>
      <?= $renderOption(
          (string) ($item['value'] ?? $key),
          (string) ($item['label'] ?? ''),
          $selected,
          !empty($item['disabled']),
          (string) ($item['hint'] ?? ''),
          (string) ($item['i18n'] ?? '')
      ) ?>
    <?php else: ?>
      <?= $renderOption((string) $key, (string) $item, $selected) ?>
    <?php endif; ?>
  <?php endforeach; ?>
</select>
