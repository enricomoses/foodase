<?php
declare(strict_types=1);

use App\Core\Config;

/** Ambil nilai environment variable dengan fallback. */
function env(string $key, mixed $default = null): mixed
{
    $val = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($val === false || $val === null || $val === '') {
        return $default;
    }
    return match (strtolower((string) $val)) {
        'true', '(true)'   => true,
        'false', '(false)' => false,
        'null', '(null)'   => null,
        'empty', '(empty)' => '',
        default            => $val,
    };
}

/** Escape output HTML. Wajib dipakai untuk semua data dinamis. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL absolut-path ke halaman/endpoint, mis. url('login.php'). */
function url(string $path = ''): string
{
    return rtrim((string) Config::get('app.base_url', ''), '/') . '/' . ltrim($path, '/');
}

/** URL absolut lengkap (dengan scheme & host) untuk SEO (canonical, OG, sitemap). */
function full_url(string $path = ''): string
{
    if (preg_match('#^https?://#i', $path) === 1) {
        return $path;
    }

    $siteUrl = trim((string) Config::get('app.site_url', ''));
    if ($siteUrl !== '') {
        $origin = rtrim($siteUrl, '/');
    } else {
        $https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
            || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);
        $scheme = $https ? 'https' : 'http';
        $host   = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $origin = $scheme . '://' . $host;
    }

    $basePath = rtrim((string) Config::get('app.base_url', ''), '/');
    $trimmed  = ltrim($path, '/');

    if ($basePath !== '' && str_starts_with('/' . $trimmed, $basePath . '/')) {
        return $origin . '/' . $trimmed;
    }

    return $origin . $basePath . '/' . $trimmed;
}

/** URL ke file di public/assets, mis. asset('css/app.css'). */
function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

/** Format Rupiah: 25000 -> "Rp 25.000". */
function rupiah(int|float $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

/** Ambil CSRF token saat ini. */
function csrf_token(): string
{
    return \App\Core\Csrf::token();
}

/** Buat elemen input hidden berisi token CSRF untuk form HTML. */
function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

/** Ambil nilai input lama dari sesi. */
function old(string $key, mixed $default = null): mixed
{
    $old = \App\Core\Session::get('_old_input');
    if (is_array($old) && array_key_exists($key, $old)) {
        return $old[$key];
    }
    return $default;
}

/** Tulis pesan error ke storage/logs/app.log. */
function log_error(string|\Throwable $message): void
{
    $logDir = defined('STORAGE_PATH') ? STORAGE_PATH . '/logs' : dirname(__DIR__, 2) . '/storage/logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0777, true);
    }

    $text = ($message instanceof \Throwable)
        ? get_class($message) . ': ' . $message->getMessage() . ' in ' . $message->getFile() . ':' . $message->getLine() . "\n" . $message->getTraceAsString()
        : (string) $message;

    $time = date('Y-m-d H:i:s');
    $line = "[{$time}] [ERROR] {$text}\n";

    @file_put_contents($logDir . '/app.log', $line, FILE_APPEND | LOCK_EX);
}

/** Terjemahkan teks berdasarkan bahasa aktif (id, en, zh). */
function __(string $key, array $replace = [], ?string $lang = null): string
{
    return \App\Core\I18n::get($key, $replace, $lang);
}

/** Ambil kode bahasa aktif saat ini ('id', 'en', 'zh'). */
function current_lang(): string
{
    return \App\Core\I18n::getLang();
}

/** Terjemahkan nama menu kafe. */
function translate_menu(string $name, ?string $lang = null): string
{
    return \App\Core\I18n::translateMenuName($name, $lang);
}

/** Terjemahkan deskripsi menu kafe. */
function translate_menu_desc(?string $desc, string $name, ?string $lang = null): string
{
    return \App\Core\I18n::translateMenuDesc($desc, $name, $lang);
}

/** Terjemahkan nama kategori menu kafe. */
function translate_category(string $name, ?string $lang = null): string
{
    return \App\Core\I18n::translateCategory($name, $lang);
}

/** Ubah string menjadi URL-safe slug (lowercase ASCII, dipisah tanda hubung). */
function slugify(string $text): string
{
    $text = trim($text);
    if ($text === '') {
        return 'menu';
    }

    if (function_exists('iconv')) {
        $trans = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if ($trans !== false && $trans !== '') {
            $text = $trans;
        }
    }

    $text = strtolower($text);
    $text = (string) preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');

    if ($text === '') {
        return 'menu';
    }

    return substr($text, 0, 120);
}

/** Buat URL kanonis halaman detail menu: /menu/[slug]. */
function menu_url(string $slug): string
{
    return url('menu/' . rawurlencode(trim($slug, '/')));
}
