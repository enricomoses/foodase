<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Helper terpusat untuk title dan metadata SEO (Open Graph, Twitter Card,
 * canonical URL, robots directive, dan JSON-LD structured data).
 */
final class Seo
{
    /**
     * Format judul halaman secara konsisten:
     * - Homepage (title kosong): "Foodase"
     * - Halaman lain: "Menu | Foodase"
     */
    public static function formatTitle(?string $title = null, ?string $siteName = null): string
    {
        $brand = trim((string) ($siteName ?? Config::get('app.name', 'Foodase')));
        if ($brand === '') {
            $brand = 'Foodase';
        }

        $cleanTitle = trim((string) ($title ?? ''));
        if ($cleanTitle === '' || strcasecmp($cleanTitle, $brand) === 0) {
            return $brand;
        }

        return $cleanTitle . ' | ' . $brand;
    }

    /**
     * Cek apakah URI saat ini termasuk area internal (admin/kasir/auth)
     * yang tidak boleh diindeks oleh mesin pencari.
     */
    public static function isPrivatePath(?string $requestUri = null): bool
    {
        $uri  = $requestUri ?? (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = (string) (parse_url($uri, PHP_URL_PATH) ?: '/');

        $basePath = rtrim((string) Config::get('app.base_url', ''), '/');
        if ($basePath !== '' && str_starts_with($path, $basePath)) {
            $path = substr($path, strlen($basePath)) ?: '/';
        }

        $path = '/' . ltrim($path, '/');

        foreach (['/admin', '/cashier', '/api', '/login.php', '/logout.php', '/cart.php', '/checkout.php', '/orders.php', '/track.php'] as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Susun seluruh payload metadata siap render untuk partial head.php.
     *
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public static function resolve(array $options = []): array
    {
        $siteName = trim((string) Config::get('app.name', 'Foodase'));
        if ($siteName === '') {
            $siteName = 'Foodase';
        }

        $rawTitle    = isset($options['title']) ? trim((string) $options['title']) : '';
        $fullTitle   = self::formatTitle($rawTitle, $siteName);
        $isPrivate   = self::isPrivatePath();
        $defaultRobots = $isPrivate ? 'noindex, nofollow' : 'index, follow, max-image-preview:large, max-snippet:-1';
        $robots      = trim((string) ($options['metaRobots'] ?? $defaultRobots));
        $isIndexable = !str_contains(strtolower($robots), 'noindex');

        $defaultDesc = 'Pesan kopi, minuman segar, dan makanan favorit di ' . $siteName . ' dengan cepat dan praktis.';
        $description = trim((string) ($options['metaDescription'] ?? ''));
        if ($description === '') {
            $description = $defaultDesc;
        }
        $description = self::truncate($description, 160);

        $canonical = '';
        if (!empty($options['canonicalUrl'])) {
            $canonical = full_url((string) $options['canonicalUrl']);
        } elseif ($isIndexable) {
            $reqPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
            $canonical = full_url($reqPath);
        }

        $ogType = trim((string) ($options['ogType'] ?? 'website'));
        if ($ogType === '') {
            $ogType = 'website';
        }

        $rawImage = trim((string) ($options['metaImage'] ?? ''));
        $ogImage  = $rawImage !== ''
            ? full_url($rawImage)
            : full_url(asset('img/placeholder-menu.svg'));

        $localeMap = [
            'id' => 'id_ID',
            'en' => 'en_US',
            'zh' => 'zh_CN',
        ];
        $ogLocale = $localeMap[current_lang()] ?? 'id_ID';

        $jsonLd = [];
        if (isset($options['jsonLd']) && is_array($options['jsonLd'])) {
            $jsonLd = isset($options['jsonLd']['@context'])
                ? [$options['jsonLd']]
                : array_values(array_filter($options['jsonLd'], 'is_array'));
        }

        return [
            'siteName'    => $siteName,
            'title'       => $fullTitle,
            'description' => $description,
            'robots'      => $robots,
            'isIndexable' => $isIndexable,
            'canonical'   => $canonical,
            'ogType'      => $ogType,
            'ogImage'     => $ogImage,
            'ogLocale'    => $ogLocale,
            'jsonLd'      => $jsonLd,
        ];
    }

    /** Potong deskripsi meta secara bersih tanpa memotong kata di tengah. */
    public static function truncate(string $text, int $maxLength = 160): string
    {
        $clean = trim((string) preg_replace('/\s+/', ' ', strip_tags($text)));
        if (mb_strlen($clean) <= $maxLength) {
            return $clean;
        }

        $cut = mb_substr($clean, 0, $maxLength - 1);
        $lastSpace = mb_strrpos($cut, ' ');
        if ($lastSpace !== false && $lastSpace > (int) ($maxLength * 0.6)) {
            $cut = mb_substr($cut, 0, $lastSpace);
        }

        return rtrim($cut, " .,;:-") . '…';
    }
}
