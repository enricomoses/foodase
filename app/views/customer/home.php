<?php
declare(strict_types=1);

use App\Core\Config;

/**
 * View Landing Page (Homepage) — FooDase.
 * Fokus pada pengalaman brand, menu unggulan, cerita layanan, dan outlet.
 * Katalog lengkap berada di halaman khusus /menu.
 */

$appName        = (string) Config::get('app.name', 'FooDase');
$placeholderImg = asset('img/placeholder-menu.svg');
$signatureItems = is_array($signatureItems ?? null) ? $signatureItems : [];

/** URL aset hero ber-versi (cache-busting berbasis filemtime). */
$heroAsset = static function (string $file): string {
    $path = PUBLIC_PATH . '/assets/img/hero/' . $file;
    $ver  = is_file($path) ? (string) filemtime($path) : '1';
    return asset('img/hero/' . $file) . '?v=' . $ver;
};
$hasWebp = is_file(PUBLIC_PATH . '/assets/img/hero/panel-1.webp')
    && is_file(PUBLIC_PATH . '/assets/img/hero/f.webp');
?>

<!-- ============================================================
     0. CAFÉ AMBIENT STAGE
     ============================================================ -->
<div id="cafe-stage" aria-hidden="true" role="presentation">
  <div class="cafe-kb-layer cafe-kb-a">
    <picture>
      <?php if ($hasWebp): ?>
      <source type="image/webp" srcset="<?= e($heroAsset('panel-1.webp')) ?>">
      <?php endif; ?>
      <img class="cafe-kb-img" src="<?= e($heroAsset('panel-1.jpg')) ?>"
           width="1376" height="768" alt="" loading="eager" fetchpriority="high" decoding="async">
    </picture>
  </div>
  <div class="cafe-kb-layer cafe-kb-b">
    <picture>
      <?php if ($hasWebp): ?>
      <source type="image/webp" srcset="<?= e($heroAsset('f.webp')) ?>">
      <?php endif; ?>
      <img class="cafe-kb-img" src="<?= e($heroAsset('f.jpg')) ?>"
           width="1024" height="1024" alt="" loading="eager" fetchpriority="low" decoding="async">
    </picture>
  </div>

  <div class="cafe-scrim-left"></div>
  <div class="cafe-vignette"></div>
</div>

<!-- ============================================================
     1. NAVIGATION BAR
     ============================================================ -->
<?php
$isHomeNav = true;
require APP_PATH . '/views/partials/navbar.php';
?>

<!-- ============================================================
     2. HERO — Bottom-left typography over the panorama
     ============================================================ -->
<section class="lp-hero" id="landing-hero">
  <div class="lp-wrap lp-hero-in" id="lp-hero-in">
    <h1 class="lp-title" id="lp-title">
      <span class="ln"><span data-i18n="lp_title_1"><?= e(__('lp_title_1')) ?></span></span>
      <span class="ln"><span><em data-i18n="lp_title_2"><?= e(__('lp_title_2')) ?></em></span></span>
      <span class="ln"><span data-i18n="lp_title_3"><?= e(__('lp_title_3')) ?></span></span>
    </h1>

    <div class="lp-hero-row">
      <p class="lp-lead" data-rv data-i18n="lp_desc">
        <?= e(__('lp_desc')) ?>
      </p>

      <div class="lp-ctas" data-rv>
        <a href="<?= e(url('menu')) ?>" class="lp-btn lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">
          <span data-i18n="lp_tour_cta"><?= e(__('lp_tour_cta')) ?></span>
          <span class="lp-arrow" aria-hidden="true">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" focusable="false">
              <path d="M5 12h14"></path>
              <path d="m13 5 7 7-7 7"></path>
            </svg>
          </span>
        </a>
        <a href="#lp-steps" class="lp-btn lg ghost focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2" id="btn-hero-service" data-i18n="lp_service_cta">
          <?= e(__('lp_service_cta')) ?>
        </a>
      </div>
    </div>
  </div>
</section>

<!-- Scroll hint: hanya tampil saat berada di hero (disembunyikan oleh home.js begitu user scroll) -->
<div class="cafe-hint" id="cafe-hint" role="note">
  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
    <rect x="7" y="2" width="10" height="20" rx="5"></rect>
    <path d="M12 6v4"></path>
  </svg>
  <span>Scroll ke bawah untuk melihat menu unggulan</span>
</div>

<!-- ============================================================
     3. MENU UNGGULAN & SIGNATURE TRACK (Pinned Sticky Scroll)
     ============================================================ -->
<section class="lp-menu" id="lp-menu">
  <div class="lp-sticky" id="lp-sticky">
    <div class="lp-wrap lp-menu-head" data-rv>
      <div>
        <p class="lp-k">&mdash; MENU UNGGULAN</p>
        <h2 class="lp-h2">Yang paling sering dipesan</h2>
      </div>
      <div class="flex items-center gap-4">
        <a href="<?= e(url('menu')) ?>" class="lp-btn sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
          <span data-i18n="lp_nav_catalog"><?= e(__('lp_nav_catalog')) ?></span>
          <span class="lp-arrow" aria-hidden="true">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" focusable="false">
              <path d="M5 12h14"></path>
              <path d="m13 5 7 7-7 7"></path>
            </svg>
          </span>
        </a>
        <div class="lp-progress" id="lp-mprog" title="Progres scroll menu">
          <i id="lp-mprog-bar"></i>
        </div>
      </div>
    </div>

    <div class="lp-track-container" id="lp-track-container">
      <div class="lp-track" id="lp-track">
        <?php foreach ($signatureItems as $sig): ?>
        <a href="<?= e($sig['href']) ?>" class="lp-card <?= !empty($sig['red']) ? 'card-red ' : '' ?>group text-left">
          <div class="lp-card-ph">
            <span class="lp-rank"><?= e($sig['rank']) ?></span>
            <img src="<?= e($sig['image'] ?: $placeholderImg) ?>" alt="<?= e($sig['name']) ?>" width="240" height="240" loading="lazy" decoding="async" onerror="this.src='<?= e($placeholderImg) ?>'">
          </div>
          <div class="lp-card-body">
            <small><?= e($sig['cat']) ?></small>
            <b><?= e($sig['name']) ?></b>
            <span><?= e(rupiah((int) $sig['price'])) ?></span>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- ============================================================
     4. CERITA LAYANAN / PENGALAMAN KAFE
     ============================================================ -->
<section class="lp-steps-section" id="lp-steps">
  <div class="lp-wrap lp-steps-grid">
    <!-- Header Kolom Kiri -->
    <div class="lp-steps-lead" data-rv>
      <p class="lp-k">&mdash; CERITA LAYANAN</p>
      <h2 class="lp-h2 text-3xl sm:text-4xl lg:text-5xl font-bold font-ui text-white leading-tight">
        Dari pintu masuk sampai tegukan pertama
      </h2>
      <p class="mt-4 text-sm sm:text-base leading-relaxed text-gray-400 max-w-sm">
        Pengalaman menikmati hidangan dan racikan kopi favorit dengan alur pemesanan yang mudah dan cepat.
      </p>
      <div class="mt-8">
        <a href="<?= e(url('menu')) ?>" class="lp-btn sm lp-nav-cta focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">
          <span data-i18n="lp_tour_cta"><?= e(__('lp_tour_cta')) ?></span>
          <span class="lp-arrow" aria-hidden="true">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" focusable="false">
              <path d="M5 12h14"></path>
              <path d="m13 5 7 7-7 7"></path>
            </svg>
          </span>
        </a>
      </div>
    </div>

    <!-- Timeline Vertikal Kanan -->
    <div class="lp-timeline-wrapper" data-rv>
      <ol class="lp-timeline" id="lp-timeline">
        <div class="lp-timeline-fill" id="lp-timeline-fill"></div>

        <li data-step="1">
          <span class="n">1</span>
          <div class="lp-step-content">
            <small>DATANG</small>
            <b>Disambut &ldquo;Halo Teman <?= e($appName) ?>!&rdquo;</b>
            <p>Begitu pintu terbuka, barista menyapa dan siap membantu kamu memilih.</p>
          </div>
        </li>

        <li data-step="2">
          <span class="n">2</span>
          <div class="lp-step-content">
            <small>PILIH MENU</small>
            <b>Bingung? Tanya rekomendasi</b>
            <p>Lihat katalog menu kami secara lengkap. Barista bisa menyarankan rasa sesuai selera &mdash; manis, kuat, atau tanpa kopi.</p>
          </div>
        </li>

        <li data-step="3">
          <span class="n">3</span>
          <div class="lp-step-content">
            <small>PESAN &amp; BAYAR</small>
            <b>Atur sesuai seleramu</b>
            <p>Pesan langsung dari layar atau di kasir, lalu bayar tunai atau QRIS. Sebutkan kode pesananmu untuk diproses.</p>
          </div>
        </li>

        <li data-step="4">
          <span class="n">4</span>
          <div class="lp-step-content">
            <small>DIRACIK</small>
            <b>Dibuat segar di bar terbuka</b>
            <p>Espresso ditarik saat dipesan dan dicampur susu segar. Kamu bisa melihat prosesnya langsung.</p>
          </div>
        </li>

        <li data-step="5">
          <span class="n">5</span>
          <div class="lp-step-content">
            <small>AMBIL</small>
            <b>Nama dipanggil, siap dinikmati</b>
            <p>Ambil minumanmu di counter pick-up. Jangan lupa ambil sedotan atau tutup cup sesuai kebutuhan.</p>
          </div>
        </li>

        <li data-step="6">
          <span class="n">6</span>
          <div class="lp-step-content">
            <small>NIKMATI</small>
            <b>Duduk santai atau bawa jalan</b>
            <p>Nikmati suasana outlet yang nyaman dengan Wi-Fi kencang, atau bawa cup-mu untuk menemani harimu.</p>
          </div>
        </li>
      </ol>
    </div>
  </div>
</section>

<!-- ============================================================
     5. OUTLETS & STATS SECTION
     ============================================================ -->
<section class="lp-outlets-section" id="lp-outlets">
  <div class="lp-wrap">
    <div class="lp-outlets-grid">
      <div class="lp-outlets-left" data-rv>
        <p class="lp-k">&mdash; DALAM ANGKA</p>
        <h2 class="lp-h2 lp-outlets-title">
          Ada outlet <?= e($appName) ?><br>di dekat kamu.
        </h2>
        <div class="mt-8">
          <a href="<?= e(url('menu')) ?>" class="lp-btn-outlet-pill">
            <span data-i18n="cart_btn_explore"><?= e(__('cart_btn_explore')) ?></span>
            <span class="lp-arrow" aria-hidden="true">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" focusable="false">
              <path d="M5 12h14"></path>
              <path d="m13 5 7 7-7 7"></path>
            </svg>
          </span>
          </a>
        </div>
      </div>

      <div class="lp-outlets-right" data-rv>
        <div class="lp-outlets-stats" id="lp-outlets-stats">
          <div class="lp-outlet-stat">
            <b class="lp-counter" data-target="111">0</b>
            <span>Outlet</span>
          </div>
          <div class="lp-outlet-stat">
            <b class="lp-counter" data-target="36">0</b>
            <span>Kota</span>
          </div>
          <div class="lp-outlet-stat">
            <b class="lp-counter" data-target="103">0</b>
            <span>Menu</span>
          </div>
        </div>

        <div class="lp-city-pills">
          <span class="lp-city-pill">Jakarta Selatan</span>
          <span class="lp-city-pill">Bekasi</span>
          <span class="lp-city-pill">Jakarta Timur</span>
          <span class="lp-city-pill">Jakarta Barat</span>
          <span class="lp-city-pill">Tangerang</span>
          <span class="lp-city-pill">Jakarta Pusat</span>
          <span class="lp-city-pill">Bandung</span>
          <span class="lp-city-pill">Kab. Bekasi</span>
          <span class="lp-city-pill">Tangerang Selatan</span>
          <span class="lp-city-pill">Depok</span>
          <span class="lp-city-pill lp-city-more">+26</span>
        </div>
      </div>
    </div>
  </div>
</section>
