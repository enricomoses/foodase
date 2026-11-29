<?php
declare(strict_types=1);

/**
 * Partial reusable Custom DatePicker (Kalender) FoodEase.
 *
 * Secara otomatis ditingkatkan oleh `public/assets/js/core/datepicker.js` menjadi
 * custom calendar non-native (WAI-ARIA dialog/grid, portal anti-clipping,
 * pilihan hari/bulan/tahun, navigasi keyboard penuh, tombol Hari Ini & Hapus,
 * format tampilan ramah pengguna, serta nilai ISO YYYY-MM-DD standar PHP/MySQL).
 *
 * Contoh penggunaan:
 *   <?= \App\Core\View::partial('datepicker', [
 *       'id'          => 'filter-date-from',
 *       'name'        => 'date_from',
 *       'value'       => date('Y-m-d'),
 *       'min'         => '2024-01-01',
 *       'max'         => date('Y-m-d'),
 *       'placeholder' => 'Pilih tanggal',
 *       'class'       => 'w-full',
 *       'size'        => 'md',      // sm | md | md-lg | lg
 *       'clearable'   => true,
 *   ]) ?>
 */

$id          = isset($id) ? (string) $id : '';
$name        = isset($name) ? (string) $name : '';
$value       = isset($value) ? (string) $value : '';
$min         = isset($min) ? (string) $min : '';
$max         = isset($max) ? (string) $max : '';
$placeholder = isset($placeholder) ? (string) $placeholder : '';
$class       = isset($class) ? trim((string) $class) : 'w-full';
$size        = isset($size) ? (string) $size : 'auto';
$variant     = isset($variant) ? (string) $variant : 'auto';
$clearable   = isset($clearable) ? (bool) $clearable : true;
$disabled    = !empty($disabled);
$required    = !empty($required);
$ariaLabel   = isset($ariaLabel) ? (string) $ariaLabel : '';
$attrs       = isset($attrs) && is_array($attrs) ? $attrs : [];

// Validasi format ISO YYYY-MM-DD agar nilai awal selalu aman
if ($value !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
    $value = '';
}
if ($min !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $min) !== 1) {
    $min = '';
}
if ($max !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $max) !== 1) {
    $max = '';
}
?>
<input
  type="date"
  <?php if ($id !== ''): ?>id="<?= e($id) ?>"<?php endif; ?>
  <?php if ($name !== ''): ?>name="<?= e($name) ?>"<?php endif; ?>
  <?php if ($value !== ''): ?>value="<?= e($value) ?>"<?php endif; ?>
  <?php if ($min !== ''): ?>min="<?= e($min) ?>"<?php endif; ?>
  <?php if ($max !== ''): ?>max="<?= e($max) ?>"<?php endif; ?>
  <?php if ($class !== ''): ?>class="<?= e($class) ?>"<?php endif; ?>
  <?php if ($disabled): ?>disabled<?php endif; ?>
  <?php if ($required): ?>required<?php endif; ?>
  <?php if ($ariaLabel !== ''): ?>aria-label="<?= e($ariaLabel) ?>"<?php endif; ?>
  <?php if ($placeholder !== ''): ?>data-datepicker-placeholder="<?= e($placeholder) ?>"<?php endif; ?>
  <?php if ($size !== '' && $size !== 'auto'): ?>data-datepicker-size="<?= e($size) ?>"<?php endif; ?>
  <?php if ($variant !== '' && $variant !== 'auto'): ?>data-datepicker-variant="<?= e($variant) ?>"<?php endif; ?>
  data-datepicker-clearable="<?= $clearable ? 'true' : 'false' ?>"
  <?php foreach ($attrs as $attrKey => $attrVal): ?>
    <?php if (preg_match('/^[a-zA-Z0-9_-]+$/', (string) $attrKey) === 1): ?>
      <?= e((string) $attrKey) ?>="<?= e((string) $attrVal) ?>"
    <?php endif; ?>
  <?php endforeach; ?>
>
