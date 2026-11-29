<?php
declare(strict_types=1);

/**
 * Partial input password + Caps Lock warning + strength meter + 4 checklist keamanan.
 * Variabel: $prefix ('create' | 'reset'), $inputId (string).
 */
$prefix  = (string) ($prefix ?? 'create');
$inputId = (string) ($inputId ?? $prefix . '-password');
?>
<div class="pt-1 space-y-3">
  <div>
    <label for="<?= e($inputId) ?>" class="block text-xs font-medium text-[#BCBCB6] mb-1.5">
      Password Baru <span class="text-danger">*</span>
    </label>
    <div class="relative">
      <input
        type="password"
        id="<?= e($inputId) ?>"
        name="password"
        required
        placeholder="Masukkan password baru"
        class="fe-admin-input h-11 w-full px-3.5 pr-11"
      >
      <button
        type="button"
        class="btn-toggle-pw absolute right-2 top-1/2 -translate-y-1/2 h-8 w-8 rounded-md flex items-center justify-center text-subtle hover:text-ink hover:bg-white/[0.06] focus:outline-none cursor-pointer transition-colors"
        data-target="#<?= e($inputId) ?>"
        title="Tampilkan / Sembunyikan Password"
      >
        <span class="icon-eye"><?= icon('eye', 'h-4 w-4') ?></span>
        <span class="icon-eye-off hidden"><?= icon('eye-off', 'h-4 w-4') ?></span>
      </button>
    </div>
  </div>

  <div id="<?= e($prefix) ?>-caps-warning" class="hidden flex items-center gap-2 text-xs font-medium text-[#FBBF24] bg-amber-500/10 rounded-lg px-3 py-2 border border-amber-500/25">
    <?= icon('alert-circle', 'h-3.5 w-3.5 shrink-0') ?>
    <span>Caps Lock sedang aktif</span>
  </div>

  <div class="space-y-1.5">
    <div class="flex items-center justify-between text-xs">
      <span class="font-medium text-subtle">Kekuatan Password</span>
      <span id="<?= e($prefix) ?>-strength-label" class="font-mono font-semibold text-subtle">-</span>
    </div>
    <div class="grid grid-cols-4 gap-1.5 h-1.5">
      <div id="<?= e($prefix) ?>-bar-1" class="h-full rounded-full fe-progress-track transition-colors"></div>
      <div id="<?= e($prefix) ?>-bar-2" class="h-full rounded-full fe-progress-track transition-colors"></div>
      <div id="<?= e($prefix) ?>-bar-3" class="h-full rounded-full fe-progress-track transition-colors"></div>
      <div id="<?= e($prefix) ?>-bar-4" class="h-full rounded-full fe-progress-track transition-colors"></div>
    </div>
  </div>

  <div class="rounded-xl bg-[#151512] p-3.5 border border-white/[0.07] space-y-2 text-xs">
    <p class="font-mono font-semibold text-[#BCBCB6] text-[10.5px] uppercase tracking-wider">Persyaratan Keamanan</p>
    <ul class="space-y-1.5">
      <?php
      $reqs = [
          'length'    => 'Minimal 8 karakter',
          'uppercase' => 'Minimal 1 huruf besar (A-Z)',
          'number'    => 'Minimal 1 angka (0-9)',
          'special'   => 'Minimal 1 karakter khusus (!@#$%^&*...)',
      ];
      foreach ($reqs as $key => $label):
      ?>
      <li id="<?= e($prefix) ?>-req-<?= e($key) ?>" class="flex items-center gap-2 text-subtle transition-colors">
        <span class="req-icon flex h-4 w-4 shrink-0 items-center justify-center rounded border border-white/15 bg-white/[0.04] text-subtle">
          <?= icon('minus', 'h-2.5 w-2.5') ?>
        </span>
        <span><?= e($label) ?></span>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>

  <p id="error-<?= e($prefix) ?>-password" class="hidden text-xs font-medium text-danger"></p>
</div>
