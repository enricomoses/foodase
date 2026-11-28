<?php
declare(strict_types=1);

namespace Database\Seeders;

use PDO;
use RuntimeException;

/**
 * Seeder katalog menu kafe (45 item Kopi Nusa dengan gambar, badge, & serving_tag).
 */
final class MenuSeeder
{
    /**
     * Jalankan seeder menu secara idempotent.
     *
     * @return int Jumlah menu yang diproses.
     */
    public static function run(PDO $pdo): int
    {
        $categoryMap = self::loadCategoryMap($pdo);
        $menus       = self::menuCatalog();

        $findStmt = $pdo->prepare(
            'SELECT id FROM menus WHERE name = :name AND deleted_at IS NULL LIMIT 1'
        );

        $insertStmt = $pdo->prepare(
            'INSERT INTO menus (category_id, name, slug, description, price, image, badge, serving_tag, is_available)
             VALUES (:category_id, :name, :slug, :description, :price, :image, :badge, :serving_tag, :is_available)'
        );

        // Gunakan COALESCE(NULLIF(image, ''), :image) agar upload foto kustom admin
        // tidak tertimpa saat --seed dijalankan ulang tanpa --fresh.
        $updateStmt = $pdo->prepare(
            'UPDATE menus
             SET category_id  = :category_id,
                 slug         = :slug,
                 description  = :description,
                 price        = :price,
                 image        = COALESCE(NULLIF(image, \'\'), :image),
                 badge        = :badge,
                 serving_tag  = :serving_tag,
                 is_available = :is_available
             WHERE id = :id'
        );

        $usedSlugs = [];
        $count     = 0;
        foreach ($menus as $item) {
            $catName = $item['category'];
            if (!isset($categoryMap[$catName])) {
                throw new RuntimeException("Kategori '{$catName}' tidak ditemukan saat seeding menu.");
            }

            $categoryId = $categoryMap[$catName];
            $baseSlug   = slugify($item['name']);
            $slug       = $baseSlug;
            $suffix     = 2;
            while (isset($usedSlugs[$slug])) {
                $slug = $baseSlug . '-' . $suffix;
                $suffix++;
            }
            $usedSlugs[$slug] = true;

            $findStmt->execute([':name' => $item['name']]);
            $existingId = $findStmt->fetchColumn();

            if ($existingId !== false) {
                $updateStmt->execute([
                    ':id'           => (int) $existingId,
                    ':category_id'  => $categoryId,
                    ':slug'         => $slug,
                    ':description'  => $item['description'],
                    ':price'        => $item['price'],
                    ':image'        => $item['image'],
                    ':badge'        => $item['badge'],
                    ':serving_tag'  => $item['serving_tag'],
                    ':is_available' => $item['is_available'],
                ]);
            } else {
                $insertStmt->execute([
                    ':category_id'  => $categoryId,
                    ':name'         => $item['name'],
                    ':slug'         => $slug,
                    ':description'  => $item['description'],
                    ':price'        => $item['price'],
                    ':image'        => $item['image'],
                    ':badge'        => $item['badge'],
                    ':serving_tag'  => $item['serving_tag'],
                    ':is_available' => $item['is_available'],
                ]);
            }

            $count++;
        }

        return $count;
    }

    /**
     * Ambil peta nama kategori => ID dari database.
     *
     * @return array<string, int>
     */
    private static function loadCategoryMap(PDO $pdo): array
    {
        $rows = $pdo->query('SELECT id, name FROM categories')->fetchAll(PDO::FETCH_ASSOC);
        $map  = [];

        foreach ($rows as $row) {
            $map[(string) $row['name']] = (int) $row['id'];
        }

        return $map;
    }

    /**
     * Daftar katalog menu awal Kopi Nusa.
     *
     * Setiap item menggunakan URL gambar Wikimedia Commons yang unik dan sesuai
     * dengan nama menunya (panjang <= 255 karakter agar sesuai kolom menus.image).
     *
     * @return array<int, array{category: string, name: string, description: string, price: int, image: string, badge: ?string, serving_tag: string, is_available: int}>
     */
    private static function menuCatalog(): array
    {
        return [
            // ---- KOPI SUSU ----
            [
                'category'     => 'Kopi Susu',
                'name'         => 'Es Kopi Susu Regular',
                'description'  => 'Espresso Robusta dengan gula aren asli, creamy dan manis alami.',
                'price'        => 22000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/fb/Es_Kopi_Susu_Gula_Aren.jpg/960px-Es_Kopi_Susu_Gula_Aren.jpg',
                'badge'        => 'Best Seller',
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],
            [
                'category'     => 'Kopi Susu',
                'name'         => 'Es Kopi Susu Premium',
                'description'  => 'Espresso Arabica single origin dengan gula aren pilihan, lebih fruity & complex.',
                'price'        => 25000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/f2/Iced_latte_-_Trading_Post_Coffee_Roasters_2024-06-21.jpg/960px-Iced_latte_-_Trading_Post_Coffee_Roasters_2024-06-21.jpg',
                'badge'        => 'Best Seller',
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],
            [
                'category'     => 'Kopi Susu',
                'name'         => 'Premium Gula Jawa',
                'description'  => 'Espresso Arabica dengan gula jawa asli, aroma karamel khas nusantara.',
                'price'        => 25000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/5/54/Es_kopi_susu_kekinian_di_Yogyakarta%2C_Indonesia.jpg/960px-Es_kopi_susu_kekinian_di_Yogyakarta%2C_Indonesia.jpg',
                'badge'        => 'Recommended',
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],
            [
                'category'     => 'Kopi Susu',
                'name'         => 'Kopi Susu Butterscotch',
                'description'  => 'Espresso lembut dengan butterscotch caramel yang manis legit.',
                'price'        => 29000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/0/02/Caramel_Latte_Macchiato.jpg/960px-Caramel_Latte_Macchiato.jpg',
                'badge'        => null,
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],
            [
                'category'     => 'Kopi Susu',
                'name'         => 'Americano',
                'description'  => 'Espresso panjang on the rock, pahit seimbang dengan after-taste yang bersih.',
                'price'        => 29500,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/5/5a/A_cup_of_Americano_in_Lano_Coffee_%28Palembang%2C_SS%29.jpg/960px-A_cup_of_Americano_in_Lano_Coffee_%28Palembang%2C_SS%29.jpg',
                'badge'        => null,
                'serving_tag'  => 'Hot',
                'is_available' => 1,
            ],
            [
                'category'     => 'Kopi Susu',
                'name'         => 'Liquid Jefferson',
                'description'  => 'Espresso on the rock dengan palm sugar & secret recipe kami.',
                'price'        => 33000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/f8/Espresso_freddo.jpg/960px-Espresso_freddo.jpg',
                'badge'        => null,
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],
            [
                'category'     => 'Kopi Susu',
                'name'         => 'Latte',
                'description'  => 'Espresso lembut dengan susu steamed micro-foam pilihan.',
                'price'        => 32000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/9/9f/Caffe_Latte_cup.jpg/960px-Caffe_Latte_cup.jpg',
                'badge'        => null,
                'serving_tag'  => 'Hot',
                'is_available' => 1,
            ],
            [
                'category'     => 'Kopi Susu',
                'name'         => 'Cappuccino',
                'description'  => 'Espresso dengan susu dan foam tebal, klasik dan memuaskan.',
                'price'        => 30000,
                'image'        => 'https://upload.wikimedia.org/wikipedia/commons/9/9a/Cappuccino_topped_with_dry_milk_foam%2C_as_being_served_at_Bakeshop%2C_Prague.jpg',
                'badge'        => null,
                'serving_tag'  => 'Hot',
                'is_available' => 1,
            ],
            [
                'category'     => 'Kopi Susu',
                'name'         => 'Vietnam Drip',
                'description'  => 'Kopi tetes gaya Vietnam perlahan dengan susu kental manis di bawahnya.',
                'price'        => 28000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/c/c1/Vietnamese_Iced_Coffee_Ba_Chi_Canteen.jpg/960px-Vietnamese_Iced_Coffee_Ba_Chi_Canteen.jpg',
                'badge'        => null,
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],

            // ---- COLD BREW ----
            [
                'category'     => 'Cold Brew',
                'name'         => 'Classic Cold Brew',
                'description'  => 'Kopi hitam direndam 12 jam dalam air dingin, smooth dan tidak pahit sama sekali.',
                'price'        => 32000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/d/df/Cold_Brew_Coffee.jpg/960px-Cold_Brew_Coffee.jpg',
                'badge'        => 'Best Seller',
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],
            [
                'category'     => 'Cold Brew',
                'name'         => 'Cold Brew Milk',
                'description'  => 'Cold brew dicampur susu segar, lembut dan refreshing.',
                'price'        => 35000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/3/3d/Iced_coffee_%28with_special_milk%29.jpg/960px-Iced_coffee_%28with_special_milk%29.jpg',
                'badge'        => null,
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],
            [
                'category'     => 'Cold Brew',
                'name'         => 'Cold Brew Oat',
                'description'  => 'Cold brew premium dengan oat milk, creamy tanpa dairy.',
                'price'        => 38000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/1/15/Oat_Milk_Latte.jpg/960px-Oat_Milk_Latte.jpg',
                'badge'        => null,
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],
            [
                'category'     => 'Cold Brew',
                'name'         => 'Nitro Cold Brew',
                'description'  => 'Cold brew dengan nitrogen, tekstur creamy bak draft beer tanpa alkohol.',
                'price'        => 40000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/6/67/Nitro_cold_brew_taps.jpg/960px-Nitro_cold_brew_taps.jpg',
                'badge'        => 'Signature',
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],

            // ---- SMOOTH SERIES ----
            [
                'category'     => 'Smooth Series',
                'name'         => 'Smooth Pistachio',
                'description'  => 'Es kopi susu dengan pasta pistachio Italia, kaya dan nutty.',
                'price'        => 36000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/c/c2/Pistachio_Latte.jpg/960px-Pistachio_Latte.jpg',
                'badge'        => 'Best Seller',
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],
            [
                'category'     => 'Smooth Series',
                'name'         => 'Smooth Caramel',
                'description'  => 'Smooth blend dengan caramel butterscotch yang kaya dan lembut.',
                'price'        => 36000,
                'image'        => 'https://upload.wikimedia.org/wikipedia/commons/0/09/Starbucks_caramel_flan_frappuccino.jpg',
                'badge'        => null,
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],
            [
                'category'     => 'Smooth Series',
                'name'         => 'Smooth Tiramisu',
                'description'  => 'Es kopi dengan banana tiramisu cream, indulgent dan creamy.',
                'price'        => 36000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/4/42/Dolce_Tiramis%C3%B9_monoporzione.jpg/960px-Dolce_Tiramis%C3%B9_monoporzione.jpg',
                'badge'        => null,
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],
            [
                'category'     => 'Smooth Series',
                'name'         => 'Magic Cheese Cream',
                'description'  => 'Kopi dengan magic cheese cream yang asin-manis, unik dan adiktif.',
                'price'        => 32000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/9/94/Einsp%C3%A4nner_Kaffee.jpg/960px-Einsp%C3%A4nner_Kaffee.jpg',
                'badge'        => 'Signature',
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],
            [
                'category'     => 'Smooth Series',
                'name'         => 'Magic Coffee Cream',
                'description'  => 'Kopi dengan whipped coffee cream berlapis, bisa diaduk sendiri.',
                'price'        => 32000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/1/19/Homemade_Dalgona_Coffee_-_Odisha.jpg/960px-Homemade_Dalgona_Coffee_-_Odisha.jpg',
                'badge'        => null,
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],
            [
                'category'     => 'Smooth Series',
                'name'         => 'Magic Tiramisu Cream',
                'description'  => 'Kopi dengan tiramisu cream lembut di atasnya, dessert dalam satu gelas.',
                'price'        => 32000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/2/27/Iced_Coffee_Cream_Latte_-_CK_Bistro_2024-06-23.jpg/960px-Iced_Coffee_Cream_Latte_-_CK_Bistro_2024-06-23.jpg',
                'badge'        => null,
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],

            // ---- NON-KOPI ----
            [
                'category'     => 'Non-Kopi',
                'name'         => 'Matcha Latte',
                'description'  => 'Matcha ceremonial grade digiling halus, dikocok lalu disajikan dengan susu segar.',
                'price'        => 28000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/5/51/Iced_Hojicha_Latte_and_Iced_Matcha_Latte_-_Rawlab_Juice_%26_Tea_2025-07-12.jpg/960px-Iced_Hojicha_Latte_and_Iced_Matcha_Latte_-_Rawlab_Juice_%26_Tea_2025-07-12.jpg',
                'badge'        => 'Best Seller',
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],
            [
                'category'     => 'Non-Kopi',
                'name'         => 'Taro Latte',
                'description'  => 'Taro ungu asli dengan susu segar, manis dan cantik.',
                'price'        => 28000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/a/a3/Taro_flavored_milk_tea.jpg/960px-Taro_flavored_milk_tea.jpg',
                'badge'        => null,
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],
            [
                'category'     => 'Non-Kopi',
                'name'         => 'Iced Chocolate',
                'description'  => 'Cokelat pekat premium dengan susu creamy dan es batu kristal.',
                'price'        => 28000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/2/23/Chocolate_milk.JPG/960px-Chocolate_milk.JPG',
                'badge'        => null,
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],
            [
                'category'     => 'Non-Kopi',
                'name'         => 'Classic Milk Tea',
                'description'  => 'Teh hitam Ceylon dengan susu fresh, manis dan aromatic.',
                'price'        => 25000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/9/9b/Fresh_Milk_Tea_1.jpg/960px-Fresh_Milk_Tea_1.jpg',
                'badge'        => null,
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],
            [
                'category'     => 'Non-Kopi',
                'name'         => 'Aromatic Milk Tea',
                'description'  => 'Teh blend aromatik pilihan dengan susu segar yang kaya.',
                'price'        => 32000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/9/96/Chai_Latte_-_The_Flour_Pot_Bakery_2026-05-20.jpg/960px-Chai_Latte_-_The_Flour_Pot_Bakery_2026-05-20.jpg',
                'badge'        => 'Recommended',
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],
            [
                'category'     => 'Non-Kopi',
                'name'         => 'Thai Milk Tea',
                'description'  => 'Teh hitam khas Thailand dengan susu evaporasi creamy.',
                'price'        => 27000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/9/92/Thai_iced_tea_in_a_typical_tall_glass.jpg/960px-Thai_iced_tea_in_a_typical_tall_glass.jpg',
                'badge'        => null,
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],
            [
                'category'     => 'Non-Kopi',
                'name'         => 'Blue Pea Lemonade',
                'description'  => 'Bunga telang biru segar dengan perasan lemon, berubah warna saat dituang.',
                'price'        => 30000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/b/b7/Butterfly-pea_flower_tea_1.jpg/960px-Butterfly-pea_flower_tea_1.jpg',
                'badge'        => null,
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],
            [
                'category'     => 'Non-Kopi',
                'name'         => 'Strawberry Yogurt',
                'description'  => 'Yogurt plain dengan stroberi segar, asam segar dan sehat.',
                'price'        => 28000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/5/5d/Strawberry_smoothie_with_yogurt.jpg/960px-Strawberry_smoothie_with_yogurt.jpg',
                'badge'        => null,
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],
            [
                'category'     => 'Non-Kopi',
                'name'         => 'Lemon Mint Cooler',
                'description'  => 'Air lemon, daun mint segar, dan soda yang sangat menyegarkan.',
                'price'        => 22000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/9/94/Mint_lemonade.jpg/960px-Mint_lemonade.jpg',
                'badge'        => null,
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],
            [
                'category'     => 'Non-Kopi',
                'name'         => 'Air Kelapa Muda',
                'description'  => 'Kelapa muda segar langsung dari buahnya, alami dan electrolyte-rich.',
                'price'        => 20000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/2/2a/Es_Kelapa_Muda.JPG/960px-Es_Kelapa_Muda.JPG',
                'badge'        => null,
                'serving_tag'  => 'Iced',
                'is_available' => 1,
            ],

            // ---- MAKANAN ----
            [
                'category'     => 'Makanan',
                'name'         => 'Chicken Katsu Rice',
                'description'  => 'Ayam goreng tepung Jepang renyah dengan nasi dan saus katsu.',
                'price'        => 42000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/2/2d/Chicken_katsu_curry_rice_-_Korpan.jpg/960px-Chicken_katsu_curry_rice_-_Korpan.jpg',
                'badge'        => 'Best Seller',
                'serving_tag'  => 'Dish',
                'is_available' => 1,
            ],
            [
                'category'     => 'Makanan',
                'name'         => 'Ayam Geprek Rice Bowl',
                'description'  => 'Ayam geprek sambal bawang pedas dengan nasi hangat.',
                'price'        => 38000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/5/5c/Ayam_Geprek_Uyat.jpg/960px-Ayam_Geprek_Uyat.jpg',
                'badge'        => null,
                'serving_tag'  => 'Dish',
                'is_available' => 1,
            ],
            [
                'category'     => 'Makanan',
                'name'         => 'Nasi Goreng Kampung',
                'description'  => 'Nasi goreng tradisional dengan telur, acar, dan kerupuk.',
                'price'        => 32000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/4/4d/YosriNasiGorengKampung.jpg/960px-YosriNasiGorengKampung.jpg',
                'badge'        => null,
                'serving_tag'  => 'Dish',
                'is_available' => 1,
            ],
            [
                'category'     => 'Makanan',
                'name'         => 'Pasta Carbonara',
                'description'  => 'Pasta creamy ala Italia dengan bacon, telur, dan parmesan.',
                'price'        => 45000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/3/33/Espaguetis_carbonara.jpg/960px-Espaguetis_carbonara.jpg',
                'badge'        => 'Recommended',
                'serving_tag'  => 'Dish',
                'is_available' => 1,
            ],
            [
                'category'     => 'Makanan',
                'name'         => 'Chicken Sandwich',
                'description'  => 'Ayam panggang dengan selada, tomat, keju, dan saus sriracha mayo.',
                'price'        => 38000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/0/03/Grilled_Chicken_Sandwich_from_McDonald%27s_Dongzhimenwai_Store_%2820191222163031%29.jpg/960px-Grilled_Chicken_Sandwich_from_McDonald%27s_Dongzhimenwai_Store_%2820191222163031%29.jpg',
                'badge'        => null,
                'serving_tag'  => 'Dish',
                'is_available' => 1,
            ],
            [
                'category'     => 'Makanan',
                'name'         => 'Nasi Uduk Ayam',
                'description'  => 'Nasi uduk gurih dengan ayam goreng, lalapan, dan sambal terasi.',
                'price'        => 35000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/9/98/Nasi_Uduk_Box.jpg/960px-Nasi_Uduk_Box.jpg',
                'badge'        => null,
                'serving_tag'  => 'Dish',
                'is_available' => 1,
            ],
            [
                'category'     => 'Makanan',
                'name'         => 'Club Sandwich',
                'description'  => 'Sandwich tiga lapis dengan ayam, telur, dan sayuran segar.',
                'price'        => 40000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/9/91/Club_Sandwich_Toast_and_Tea.jpg/960px-Club_Sandwich_Toast_and_Tea.jpg',
                'badge'        => null,
                'serving_tag'  => 'Dish',
                'is_available' => 1,
            ],
            [
                'category'     => 'Makanan',
                'name'         => 'Mie Goreng Spesial',
                'description'  => 'Mie goreng dengan telur, sayuran, bakso, dan bumbu rahasia.',
                'price'        => 28000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/f0/Mi_Goreng_GM.jpg/960px-Mi_Goreng_GM.jpg',
                'badge'        => null,
                'serving_tag'  => 'Dish',
                'is_available' => 1,
            ],

            // ---- CAMILAN & ROTI ----
            [
                'category'     => 'Camilan & Roti',
                'name'         => 'Fudgy Brownie',
                'description'  => 'Brownies fudgy extra moist dengan chocolate chips, dense dan cokelat banget.',
                'price'        => 28000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/fa/Chocolate_Brownie_Fudge_Cake_-_Costa_Coffee_2026-11-01.jpg/960px-Chocolate_Brownie_Fudge_Cake_-_Costa_Coffee_2026-11-01.jpg',
                'badge'        => 'Best Seller',
                'serving_tag'  => 'Snack',
                'is_available' => 1,
            ],
            [
                'category'     => 'Camilan & Roti',
                'name'         => 'Croissant Butter',
                'description'  => 'Croissant mentega berlapis-lapis, fresh from oven setiap pagi.',
                'price'        => 20000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/7/7f/Recipe_croissant_hk_DIY.jpg/960px-Recipe_croissant_hk_DIY.jpg',
                'badge'        => null,
                'serving_tag'  => 'Snack',
                'is_available' => 1,
            ],
            [
                'category'     => 'Camilan & Roti',
                'name'         => 'Roti Bakar Coklat Keju',
                'description'  => 'Roti bakar tebal dengan spread coklat dan keju melt yang melimpah.',
                'price'        => 22000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/f9/Roti_Bakar_Rumahan.jpg/960px-Roti_Bakar_Rumahan.jpg',
                'badge'        => null,
                'serving_tag'  => 'Snack',
                'is_available' => 1,
            ],
            [
                'category'     => 'Camilan & Roti',
                'name'         => 'Churros Cinnamon',
                'description'  => 'Churros goreng renyah taburan kayu manis dengan saus coklat dark.',
                'price'        => 25000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/e/e6/Chocolate_con_churros_en_La_Giralda.jpg/960px-Chocolate_con_churros_en_La_Giralda.jpg',
                'badge'        => null,
                'serving_tag'  => 'Snack',
                'is_available' => 1,
            ],
            [
                'category'     => 'Camilan & Roti',
                'name'         => 'Kentang Wedges',
                'description'  => 'Irisan kentang panggang bumbu herbs dengan saus aioli.',
                'price'        => 24000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/1/1b/Potato_wedges_%28164510%29.jpg/960px-Potato_wedges_%28164510%29.jpg',
                'badge'        => null,
                'serving_tag'  => 'Snack',
                'is_available' => 1,
            ],
            [
                'category'     => 'Camilan & Roti',
                'name'         => 'Dimsum Ayam (3 pcs)',
                'description'  => 'Dimsum ayam kukus lembut dengan chili oil dan soy sauce.',
                'price'        => 25000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/f1/Homemade_style_pork_shumai_in_Hong_Kong.jpg/960px-Homemade_style_pork_shumai_in_Hong_Kong.jpg',
                'badge'        => null,
                'serving_tag'  => 'Snack',
                'is_available' => 1,
            ],
            [
                'category'     => 'Camilan & Roti',
                'name'         => 'Onion Rings',
                'description'  => 'Cincin bawang garing crispy dengan saus sriracha mayo.',
                'price'        => 22000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/4/41/Onion_Rings_-_Gourmet_Burger_Kitchen_2023-10-03.jpg/960px-Onion_Rings_-_Gourmet_Burger_Kitchen_2023-10-03.jpg',
                'badge'        => null,
                'serving_tag'  => 'Snack',
                'is_available' => 1,
            ],
            [
                'category'     => 'Camilan & Roti',
                'name'         => 'Waffle Original',
                'description'  => 'Waffle renyah di luar lembut di dalam, dengan maple syrup dan butter.',
                'price'        => 30000,
                'image'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/0/07/Waffle_with_maple_syrup_-_San_Francisco%2C_CA.jpg/960px-Waffle_with_maple_syrup_-_San_Francisco%2C_CA.jpg',
                'badge'        => null,
                'serving_tag'  => 'Snack',
                'is_available' => 1,
            ],
        ];
    }
}
