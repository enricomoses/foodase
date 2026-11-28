<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\NotFoundException;
use App\Core\Exceptions\ValidationException;
use App\Core\I18n;
use App\Models\Category;
use App\Models\Menu;
use Throwable;

/**
 * Service untuk logika bisnis CRUD menu, upload foto, dan ketersediaan (FR-MENU-01..06, BR-02, BR-13).
 */
final class MenuService
{
    /**
     * @return array{data: array<int, array<string, mixed>>, total: int, page: int, per_page: int, pages: int}
     */
    public static function list(array $filters, bool $translate = true): array
    {
        $result = Menu::list($filters);

        foreach ($result['data'] as &$row) {
            $row = self::formatRow($row, $translate);
        }
        unset($row);

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(int $id, bool $isAdmin = false): array
    {
        $menu = Menu::find($id);
        if (!$menu) {
            throw new NotFoundException('Menu tidak ditemukan.');
        }

        if (!$isAdmin && !(bool) $menu['is_available']) {
            throw new NotFoundException('Menu tidak tersedia.');
        }

        return self::formatRow($menu, true);
    }

    /**
     * Ambil detail menu berdasarkan slug untuk halaman /menu/[slug] dan API.
     * Secara default tetap menampilkan menu yang sedang habis (dengan badge Habis) agar SEO/UX terjaga.
     *
     * @return array<string, mixed>
     */
    public static function detailBySlug(string $slug, bool $allowUnavailable = true): array
    {
        $cleanSlug = strtolower(trim($slug));
        if ($cleanSlug === '' || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $cleanSlug)) {
            throw new NotFoundException('Menu tidak ditemukan.');
        }

        $menu = Menu::findBySlug($cleanSlug);
        if (!$menu) {
            throw new NotFoundException('Menu tidak ditemukan.');
        }

        if (!$allowUnavailable && !(bool) $menu['is_available']) {
            throw new NotFoundException('Menu tidak tersedia.');
        }

        return self::formatRow($menu, true);
    }

    /**
     * Ambil daftar menu terkait dari kategori yang sama.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function related(int $categoryId, int $excludeMenuId, int $limit = 4): array
    {
        $rows = Menu::findRelated($categoryId, $excludeMenuId, $limit);
        foreach ($rows as &$row) {
            $row = self::formatRow($row, true);
        }
        unset($row);

        return $rows;
    }

    /**
     * Ambil peta menu aktif berdasarkan daftar nama (untuk Menu Unggulan homepage).
     *
     * @param string[] $names
     * @return array<string, array<string, mixed>>
     */
    public static function findByNames(array $names): array
    {
        $rows = Menu::findByNames($names);
        foreach ($rows as $name => $row) {
            $rows[$name] = self::formatRow($row, true);
        }

        return $rows;
    }

    /**
     * Hasilkan slug unik berbasis nama menu.
     */
    public static function generateUniqueSlug(string $name, ?int $excludeId = null): string
    {
        $base   = slugify($name);
        $slug   = $base;
        $suffix = 2;

        while (Menu::slugExists($slug, $excludeId)) {
            $slug = $base . '-' . $suffix;
            $suffix++;
        }

        return $slug;
    }

    /**
     * @param array<string, mixed>      $input
     * @param array<string, mixed>|null $imageFile Elemen $_FILES['image'] jika ada
     * @return array<string, mixed>
     */
    public static function create(array $input, ?array $imageFile = null): array
    {
        self::assertCategoryExists((int) $input['category_id']);

        $imageName = null;
        if ($imageFile !== null && !empty($imageFile['name'])) {
            $imageName = UploadService::storeMenuImage($imageFile);
        }

        try {
            $name = trim((string) $input['name']);
            $id   = Menu::create([
                'category_id'  => (int) $input['category_id'],
                'name'         => $name,
                'slug'         => self::generateUniqueSlug($name),
                'description'  => ($input['description'] ?? '') !== '' ? trim((string) $input['description']) : null,
                'price'        => (int) $input['price'],
                'image'        => $imageName,
                'is_available' => isset($input['is_available']) && $input['is_available'] !== '' ? (int) $input['is_available'] : 1,
            ]);

            $created = Menu::find($id);
            if (!$created) {
                throw new AppException('Gagal memuat menu yang baru dibuat.', 500);
            }

            return self::formatRow($created, false);
        } catch (Throwable $e) {
            if ($imageName !== null) {
                UploadService::deleteMenuImage($imageName);
            }
            if ($e instanceof AppException) {
                throw $e;
            }
            log_error($e);
            throw new AppException('Gagal menyimpan menu.', 500);
        }
    }

    /**
     * @param array<string, mixed>      $input
     * @param array<string, mixed>|null $imageFile
     * @return array<string, mixed>
     */
    public static function update(int $id, array $input, ?array $imageFile = null): array
    {
        $existing = Menu::find($id);
        if (!$existing) {
            throw new NotFoundException('Menu tidak ditemukan.');
        }

        self::assertCategoryExists((int) $input['category_id']);

        $newImageName = null;
        if ($imageFile !== null && !empty($imageFile['name'])) {
            $newImageName = UploadService::storeMenuImage($imageFile);
        }

        $newName    = trim((string) $input['name']);
        $updateData = [
            'category_id'  => (int) $input['category_id'],
            'name'         => $newName,
            'description'  => ($input['description'] ?? '') !== '' ? trim((string) $input['description']) : null,
            'price'        => (int) $input['price'],
            'is_available' => isset($input['is_available']) && $input['is_available'] !== '' ? (int) $input['is_available'] : 1,
        ];

        // Perbarui slug hanya bila nama berubah atau slug belum terisi
        if ($newName !== (string) ($existing['name'] ?? '') || empty($existing['slug'])) {
            $updateData['slug'] = self::generateUniqueSlug($newName, $id);
        }

        if ($newImageName !== null) {
            $updateData['image'] = $newImageName;
        }

        try {
            Menu::update($id, $updateData);

            if ($newImageName !== null && !empty($existing['image'])) {
                UploadService::deleteMenuImage((string) $existing['image']);
            }

            $updated = Menu::find($id) ?? $existing;
            return self::formatRow($updated, false);
        } catch (Throwable $e) {
            if ($newImageName !== null) {
                UploadService::deleteMenuImage($newImageName);
            }
            if ($e instanceof AppException) {
                throw $e;
            }
            log_error($e);
            throw new AppException('Gagal memperbarui menu.', 500);
        }
    }

    public static function delete(int $id): void
    {
        if (Menu::find($id) === null) {
            throw new NotFoundException('Menu tidak ditemukan.');
        }

        Menu::softDelete($id);
    }

    public static function toggle(int $id): bool
    {
        $newState = Menu::toggleAvailability($id);
        if ($newState === null) {
            throw new NotFoundException('Menu tidak ditemukan.');
        }

        return $newState;
    }

    private static function assertCategoryExists(int $categoryId): void
    {
        if ($categoryId <= 0 || Category::find($categoryId) === null) {
            throw new ValidationException('Validasi gagal.', [
                'category_id' => 'Kategori tidak ditemukan.',
            ]);
        }
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function formatRow(array $row, bool $translate): array
    {
        $row['id']           = (int) $row['id'];
        $row['category_id']  = (int) $row['category_id'];
        $row['price']        = (int) $row['price'];
        $row['slug']         = !empty($row['slug']) ? (string) $row['slug'] : slugify((string) ($row['name'] ?? 'menu'));
        $row['detail_url']   = menu_url($row['slug']);
        $row['image_url']    = UploadService::imageUrl($row['image'] ?? null);
        $row['is_available'] = (bool) $row['is_available'];

        if ($translate) {
            $origName                    = (string) $row['name'];
            $row['name_original']        = $origName;
            $row['name']                 = I18n::translateMenuName($origName);
            $row['description_original'] = (string) ($row['description'] ?? '');
            $row['description']          = I18n::translateMenuDesc($row['description'] ?? null, $origName);

            if (isset($row['category_name'])) {
                $row['category_name_original'] = (string) $row['category_name'];
                $row['category_name']          = I18n::translateCategory((string) $row['category_name']);
            }
        }

        return $row;
    }
}
