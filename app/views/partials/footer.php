<?php
declare(strict_types=1);

use App\Core\Config;

$appName = (string) Config::get('app.name', 'FooDase');
?>
<footer id="lp-contact" class="fe-footer mt-auto" aria-label="Footer <?= e($appName) ?>">
  <div class="fe-footer-inner mx-auto w-full max-w-[1440px] px-4 sm:px-8 lg:px-12 xl:px-16 2xl:px-20">
    <!-- Grid Utama Footer -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-10 lg:gap-8 py-12 sm:py-16">

      <!-- Kolom 1: Brand, Deskripsi & Sosial Media -->
      <div class="sm:col-span-2 lg:col-span-4 space-y-5">
        <a href="<?= e(url()) ?>" class="lp-logo inline-flex items-center focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 rounded-lg" aria-label="<?= e($appName) ?>">
          <span class="lp-logo-text"><?= e($appName) ?></span>
        </a>

        <p class="text-sm text-[#93938D] leading-relaxed max-w-sm">
          Racikan kopi segar, minuman pilihan, dan sajian kafe hangat yang disiapkan langsung saat dipesan. Pesan cepat dari layar tanpa antre.
        </p>

        <div class="flex items-center gap-2 text-xs text-[#BCBCB6]">
          <svg class="h-4 w-4 text-[#93938D] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="9"></circle>
            <polyline points="12 7 12 12 15 15"></polyline>
          </svg>
          <span>Buka Setiap Hari, 07.00 &ndash; 22.00 WIB</span>
        </div>

        <!-- Ikon Sosial Media -->
        <div class="pt-1">
          <p class="text-[11px] font-mono uppercase tracking-widest text-[#93938D] mb-3">Ikuti Kami</p>
          <div class="flex items-center flex-wrap gap-2.5">
            <a
              href="https://instagram.com/foodase.id"
              target="_blank"
              rel="noopener noreferrer"
              class="fe-social-btn"
              aria-label="Instagram <?= e($appName) ?>"
              title="Instagram"
            >
              <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
                <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
                <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
              </svg>
            </a>

            <a
              href="https://tiktok.com/@foodase.id"
              target="_blank"
              rel="noopener noreferrer"
              class="fe-social-btn"
              aria-label="TikTok <?= e($appName) ?>"
              title="TikTok"
            >
              <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5"></path>
              </svg>
            </a>

            <a
              href="https://wa.me/6281234567890"
              target="_blank"
              rel="noopener noreferrer"
              class="fe-social-btn"
              aria-label="WhatsApp <?= e($appName) ?>"
              title="WhatsApp"
            >
              <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
              </svg>
            </a>

            <a
              href="https://x.com/foodase_id"
              target="_blank"
              rel="noopener noreferrer"
              class="fe-social-btn"
              aria-label="X <?= e($appName) ?>"
              title="X (Twitter)"
            >
              <svg class="h-[16px] w-[16px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M4 4l16 16"></path>
                <path d="M20 4L4 20"></path>
              </svg>
            </a>

            <a
              href="https://youtube.com/@foodase"
              target="_blank"
              rel="noopener noreferrer"
              class="fe-social-btn"
              aria-label="YouTube <?= e($appName) ?>"
              title="YouTube"
            >
              <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"></path>
                <polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02"></polygon>
              </svg>
            </a>
          </div>
        </div>
      </div>

      <!-- Kolom 2: Navigasi -->
      <div class="lg:col-span-2 space-y-4">
        <h3 class="fe-footer-heading">Eksplorasi</h3>
        <ul class="space-y-2.5 text-sm">
          <li>
            <a href="<?= e(url()) ?>" class="fe-footer-link" data-i18n="nav_home"><?= e(__('nav_home')) ?></a>
          </li>
          <li>
            <a href="<?= e(url('menu')) ?>" class="fe-footer-link" data-i18n="lp_nav_catalog"><?= e(__('lp_nav_catalog')) ?></a>
          </li>
          <li>
            <a href="<?= e(url('index.php#lp-menu')) ?>" class="fe-footer-link" data-i18n="nav_menu"><?= e(__('nav_menu')) ?></a>
          </li>
          <li>
            <a href="<?= e(url('index.php#lp-steps')) ?>" class="fe-footer-link" data-i18n="lp_nav_service"><?= e(__('lp_nav_service')) ?></a>
          </li>
          <li>
            <a href="<?= e(url('index.php#lp-outlets')) ?>" class="fe-footer-link" data-i18n="lp_nav_outlet"><?= e(__('lp_nav_outlet')) ?></a>
          </li>
        </ul>
      </div>

      <!-- Kolom 3: Layanan Pelanggan -->
      <div class="lg:col-span-3 space-y-4">
        <h3 class="fe-footer-heading">Layanan</h3>
        <ul class="space-y-2.5 text-sm">
          <li>
            <a href="<?= e(url('menu')) ?>" class="fe-footer-link">Pesan Online</a>
          </li>
          <li>
            <a href="<?= e(url('cart.php')) ?>" class="fe-footer-link" data-i18n="nav_cart"><?= e(__('nav_cart')) ?></a>
          </li>
          <li>
            <a href="<?= e(url('orders.php')) ?>" class="fe-footer-link" data-i18n="nav_track"><?= e(__('nav_track')) ?></a>
          </li>
          <li>
            <a href="<?= e(url('login.php')) ?>" class="fe-footer-link">Portal Staf &amp; Kasir</a>
          </li>
        </ul>
      </div>

      <!-- Kolom 4: Kontak & Lokasi -->
      <div class="sm:col-span-2 lg:col-span-3 space-y-4">
        <h3 class="fe-footer-heading">Hubungi Kami</h3>
        <ul class="space-y-3 text-sm text-[#93938D]">
          <li class="flex items-start gap-2.5">
            <svg class="h-4 w-4 text-[#93C5FD] shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
              <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
              <circle cx="12" cy="10" r="3"></circle>
            </svg>
            <span class="leading-relaxed">Jl. Senopati No. 48, Kebayoran Baru, Jakarta Selatan 12190</span>
          </li>
          <li class="flex items-center gap-2.5">
            <svg class="h-4 w-4 text-[#93C5FD] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
              <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
              <polyline points="22,6 12,13 2,6"></polyline>
            </svg>
            <a href="mailto:halo@foodase.id" class="fe-footer-link">halo@foodase.id</a>
          </li>
          <li class="flex items-center gap-2.5">
            <svg class="h-4 w-4 text-[#93C5FD] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
              <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
            </svg>
            <a href="tel:+622155501848" class="fe-footer-link font-mono text-xs">+62 21 5550 1848</a>
          </li>
        </ul>
      </div>
    </div>

    <!-- Bottom Bar -->
    <div class="border-t border-white/[0.08] py-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-[#93938D]">
      <p class="text-center sm:text-left">
        &copy; <?= date('Y') ?> <span class="text-[#FBFBFA] font-medium"><?= e($appName) ?></span> - All rights reserved.
      </p>

      <div class="flex items-center flex-wrap justify-center gap-2">
        <span class="text-[11px] font-mono uppercase tracking-wider text-[#93938D]">Pembayaran:</span>
        <span class="px-2.5 py-1 rounded-full bg-[#1A1A17] border border-white/10 font-mono text-[11px] text-[#BCBCB6]">QRIS</span>
        <span class="px-2.5 py-1 rounded-full bg-[#1A1A17] border border-white/10 font-mono text-[11px] text-[#BCBCB6]">Tunai</span>
      </div>
    </div>
  </div>
</footer>
