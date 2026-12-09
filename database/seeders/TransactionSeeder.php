<?php
declare(strict_types=1);

namespace Database\Seeders;

use App\Core\Config;
use App\Services\OrderService;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use RuntimeException;

/**
 * Seeder data transaksi operasional kafe (`orders`, `order_details`, `payments`).
 *
 * Fitur & standar:
 * - Idempotent: aman dijalankan berulang kali melalui `--seed` tanpa duplikasi.
 * - Integritas akuntansi penuh: subtotal, biaya layanan, PPN, total, dan kembalian
 *   dihitung memakai `OrderService::calculateTotals()` sesuai konfigurasi aktif.
 * - Rentang waktu dinamis 14 hari terakhir hingga hari ini agar dashboard, laporan
 *   harian/mingguan/bulanan, antrean kasir, dan riwayat pembayaran langsung terisi.
 * - Aman untuk produksi: otomatis dilewati bila `APP_ENV=production`.
 */
final class TransactionSeeder
{
    /**
     * Jalankan seeder transaksi secara idempotent.
     *
     * @return array{orders: int, order_details: int, payments: int}
     */
    public static function run(PDO $pdo): array
    {
        if (strtolower((string) Config::get('app.env', 'development')) === 'production') {
            return [
                'orders'        => 0,
                'order_details' => 0,
                'payments'      => 0,
            ];
        }

        $menus = self::loadMenus($pdo);
        $staff = self::loadStaff($pdo);

        if (empty($menus['list'])) {
            throw new RuntimeException('Data menu belum tersedia. Jalankan MenuSeeder terlebih dahulu.');
        }

        $timezone    = new DateTimeZone((string) Config::get('app.timezone', 'Asia/Jakarta'));
        $now         = new DateTimeImmutable('now', $timezone);
        $orderPrefix = (string) Config::get('order.code_prefix', 'FE');

        $blueprints = array_merge(
            self::historicalBlueprints(),
            self::todayBlueprints()
        );

        $findOrderStmt = $pdo->prepare(
            'SELECT id FROM orders WHERE order_code = :order_code LIMIT 1'
        );

        $findPaymentStmt = $pdo->prepare(
            'SELECT id FROM payments WHERE payment_code = :payment_code LIMIT 1'
        );

        $insertOrderStmt = $pdo->prepare(
            'INSERT INTO orders
               (order_code, customer_name, order_type, table_number, notes, source,
                status, payment_status, subtotal, service_fee, tax, total,
                cancel_reason, cancelled_by, created_by, created_at, updated_at)
             VALUES
               (:order_code, :customer_name, :order_type, :table_number, :notes, :source,
                :status, :payment_status, :subtotal, :service_fee, :tax, :total,
                :cancel_reason, :cancelled_by, :created_by, :created_at, :updated_at)'
        );

        $insertDetailStmt = $pdo->prepare(
            'INSERT INTO order_details
               (order_id, menu_id, menu_name, price, qty, subtotal)
             VALUES
               (:order_id, :menu_id, :menu_name, :price, :qty, :subtotal)'
        );

        $insertPaymentStmt = $pdo->prepare(
            'INSERT INTO payments
               (payment_code, order_id, method, total, amount_paid, change_amount,
                status, cashier_id, paid_at, voided_at, voided_by, void_reason)
             VALUES
               (:payment_code, :order_id, :method, :total, :amount_paid, :change_amount,
                :status, :cashier_id, :paid_at, :voided_at, :voided_by, :void_reason)'
        );

        $orderSeqByDate   = [];
        $paymentSeqByDate = [];

        $counts = [
            'orders'        => 0,
            'order_details' => 0,
            'payments'      => 0,
        ];

        foreach ($blueprints as $idx => $bp) {
            $createdAt = self::resolveCreatedAt($now, $bp);
            $ymd       = $createdAt->format('ymd');

            $orderSeqByDate[$ymd] = ($orderSeqByDate[$ymd] ?? 0) + 1;
            $orderCode            = sprintf('%s-%s-%03d', $orderPrefix, $ymd, $orderSeqByDate[$ymd]);

            $hasPayment  = $bp['payment_status'] === 'paid';
            $paymentCode = null;
            if ($hasPayment) {
                $paymentSeqByDate[$ymd] = ($paymentSeqByDate[$ymd] ?? 0) + 1;
                $paymentCode            = sprintf('PAY-%s-%03d', $ymd, $paymentSeqByDate[$ymd]);
            }

            // Idempotency: lewati jika order_code sudah ada di database
            $findOrderStmt->execute([':order_code' => $orderCode]);
            if ($findOrderStmt->fetchColumn() !== false) {
                continue;
            }

            // Susun detail item dari katalog menu aktual di database
            $resolvedItems = [];
            $subtotal      = 0;
            foreach ($bp['items'] as $itemIdx => [$menuName, $qty]) {
                $menu = $menus['by_name'][$menuName]
                    ?? $menus['list'][($idx + $itemIdx) % count($menus['list'])];

                $price        = (int) $menu['price'];
                $lineSubtotal = $price * $qty;
                $subtotal    += $lineSubtotal;

                $resolvedItems[] = [
                    'menu_id'   => (int) $menu['id'],
                    'menu_name' => (string) $menu['name'],
                    'price'     => $price,
                    'qty'       => $qty,
                    'subtotal'  => $lineSubtotal,
                ];
            }

            $pricing   = OrderService::calculateTotals($subtotal);
            $cashierId = $staff['cashiers'][$idx % count($staff['cashiers'])];
            $adminId   = $staff['admins'][$idx % count($staff['admins'])];

            $createdBy   = $bp['source'] === 'cashier' ? $cashierId : null;
            $tableNumber = $bp['order_type'] === 'dine_in' ? $bp['table_number'] : null;

            $isVoided      = ($bp['payment_record_status'] ?? null) === 'void';
            $isCancelled   = $bp['status'] === 'cancelled';
            $cancelReason  = $bp['cancel_reason'] ?? null;
            $cancelledBy   = null;
            if ($isCancelled) {
                $cancelledBy = $isVoided ? $adminId : $cashierId;
            }

            $paidAt    = null;
            $voidedAt  = null;
            $updatedAt = $createdAt;

            if ($hasPayment) {
                $payDelayMin = 1 + ($idx % 3);
                $paidAt      = self::clampToNow($createdAt->add(new DateInterval("PT{$payDelayMin}M")), $now);

                if ($isVoided) {
                    $voidDelayMin = 6 + ($idx % 5);
                    $voidedAt     = self::clampToNow($paidAt->add(new DateInterval("PT{$voidDelayMin}M")), $now);
                    $updatedAt    = $voidedAt;
                } elseif ($bp['status'] === 'completed') {
                    $prepMin   = 8 + ($idx % 9);
                    $updatedAt = self::clampToNow($paidAt->add(new DateInterval("PT{$prepMin}M")), $now);
                } elseif ($bp['status'] === 'ready') {
                    $prepMin   = 5 + ($idx % 4);
                    $updatedAt = self::clampToNow($paidAt->add(new DateInterval("PT{$prepMin}M")), $now);
                } else {
                    $updatedAt = $paidAt;
                }
            } elseif ($isCancelled) {
                $cancelMin = 4 + ($idx % 5);
                $updatedAt = self::clampToNow($createdAt->add(new DateInterval("PT{$cancelMin}M")), $now);
            }

            $insertOrderStmt->execute([
                ':order_code'     => $orderCode,
                ':customer_name'  => $bp['customer_name'],
                ':order_type'     => $bp['order_type'],
                ':table_number'   => $tableNumber,
                ':notes'          => $bp['notes'],
                ':source'         => $bp['source'],
                ':status'         => $bp['status'],
                ':payment_status' => $bp['payment_status'],
                ':subtotal'       => $pricing['subtotal'],
                ':service_fee'    => $pricing['service_fee'],
                ':tax'            => $pricing['tax'],
                ':total'          => $pricing['total'],
                ':cancel_reason'  => $cancelReason,
                ':cancelled_by'   => $cancelledBy,
                ':created_by'     => $createdBy,
                ':created_at'     => $createdAt->format('Y-m-d H:i:s'),
                ':updated_at'     => $updatedAt->format('Y-m-d H:i:s'),
            ]);

            $orderId = (int) $pdo->lastInsertId();
            $counts['orders']++;

            foreach ($resolvedItems as $item) {
                $insertDetailStmt->execute([
                    ':order_id'  => $orderId,
                    ':menu_id'   => $item['menu_id'],
                    ':menu_name' => $item['menu_name'],
                    ':price'     => $item['price'],
                    ':qty'       => $item['qty'],
                    ':subtotal'  => $item['subtotal'],
                ]);
                $counts['order_details']++;
            }

            if ($hasPayment && $paymentCode !== null && $paidAt !== null) {
                $findPaymentStmt->execute([':payment_code' => $paymentCode]);
                if ($findPaymentStmt->fetchColumn() === false) {
                    $method = (string) ($bp['method'] ?? 'qris');
                    $total  = $pricing['total'];

                    if ($method === 'cash') {
                        $amountPaid   = self::computeCashTender($total, $idx);
                        $changeAmount = $amountPaid - $total;
                    } else {
                        $amountPaid   = $total;
                        $changeAmount = 0;
                    }

                    $insertPaymentStmt->execute([
                        ':payment_code'  => $paymentCode,
                        ':order_id'      => $orderId,
                        ':method'        => $method,
                        ':total'         => $total,
                        ':amount_paid'   => $amountPaid,
                        ':change_amount' => $changeAmount,
                        ':status'        => $isVoided ? 'void' : 'paid',
                        ':cashier_id'    => $cashierId,
                        ':paid_at'       => $paidAt->format('Y-m-d H:i:s'),
                        ':voided_at'     => $voidedAt?->format('Y-m-d H:i:s'),
                        ':voided_by'     => $isVoided ? $adminId : null,
                        ':void_reason'   => $isVoided ? $cancelReason : null,
                    ]);
                    $counts['payments']++;
                }
            }
        }

        return $counts;
    }

    /**
     * Muat seluruh menu aktif dari database untuk menjaga referensi ID & harga aktual.
     *
     * @return array{by_name: array<string, array{id: int, name: string, price: int}>, list: array<int, array{id: int, name: string, price: int}>}
     */
    private static function loadMenus(PDO $pdo): array
    {
        $rows = $pdo->query(
            'SELECT id, name, price FROM menus WHERE deleted_at IS NULL ORDER BY id ASC'
        )->fetchAll(PDO::FETCH_ASSOC);

        $byName = [];
        $list   = [];
        foreach ($rows as $row) {
            $entry = [
                'id'    => (int) $row['id'],
                'name'  => (string) $row['name'],
                'price' => (int) $row['price'],
            ];
            $byName[$entry['name']] = $entry;
            $list[]                 = $entry;
        }

        return ['by_name' => $byName, 'list' => $list];
    }

    /**
     * Muat daftar ID staf aktif berdasarkan role (`admin` dan `cashier`).
     *
     * @return array{admins: array<int, int>, cashiers: array<int, int>}
     */
    private static function loadStaff(PDO $pdo): array
    {
        $rows = $pdo->query(
            'SELECT id, role FROM users WHERE is_active = 1 ORDER BY id ASC'
        )->fetchAll(PDO::FETCH_ASSOC);

        $admins   = [];
        $cashiers = [];

        foreach ($rows as $row) {
            if ($row['role'] === 'admin') {
                $admins[] = (int) $row['id'];
            } else {
                $cashiers[] = (int) $row['id'];
            }
        }

        if (empty($admins) && empty($cashiers)) {
            throw new RuntimeException('Akun staf belum tersedia. Jalankan UserSeeder terlebih dahulu.');
        }

        if (empty($cashiers)) {
            $cashiers = $admins;
        }
        if (empty($admins)) {
            $admins = $cashiers;
        }

        return ['admins' => $admins, 'cashiers' => $cashiers];
    }

    /**
     * Hitung timestamp pembuatan pesanan yang realistis.
     * - Data historis: hari ke-N sebelumnya pada jam operasional kafe.
     * - Data hari ini: mundur beberapa menit dari waktu sekarang dan dijaga agar tetap di tanggal hari ini.
     *
     * @param array<string, mixed> $blueprint
     */
    private static function resolveCreatedAt(DateTimeImmutable $now, array $blueprint): DateTimeImmutable
    {
        $daysAgo = (int) ($blueprint['days_ago'] ?? 0);

        if ($daysAgo > 0) {
            $time = (string) ($blueprint['time'] ?? '12:00:00');
            return $now
                ->sub(new DateInterval("P{$daysAgo}D"))
                ->modify($time);
        }

        $minutesAgo = max(1, (int) ($blueprint['minutes_ago'] ?? 10));
        $candidate  = $now->sub(new DateInterval("PT{$minutesAgo}M"));
        $startOfDay = $now->setTime(0, 5, 0);

        if ($candidate->format('Y-m-d') !== $now->format('Y-m-d')) {
            return $startOfDay;
        }

        return $candidate;
    }

    /**
     * Pastikan timestamp turunan tidak melampaui waktu saat ini.
     */
    private static function clampToNow(DateTimeImmutable $dt, DateTimeImmutable $now): DateTimeImmutable
    {
        return $dt > $now ? $now : $dt;
    }

    /**
     * Hitung nominal uang tunai yang wajar sesuai pecahan Rupiah Indonesia.
     */
    private static function computeCashTender(int $total, int $seedIndex): int
    {
        if ($seedIndex % 4 === 0) {
            // Pembayaran mendekati pas (kelipatan Rp 5.000)
            return (int) (ceil($total / 5000) * 5000);
        }

        if ($seedIndex % 3 === 0) {
            // Pembayaran kelipatan Rp 10.000
            return (int) (ceil($total / 10000) * 10000);
        }

        // Pembayaran memakai lembar Rp 50.000 / Rp 100.000
        $step = $total <= 100000 ? 50000 : 100000;
        return (int) (ceil($total / $step) * $step);
    }

    /**
     * Blueprint 36 transaksi historis (13 hari lalu s.d. kemarin).
     *
     * @return array<int, array<string, mixed>>
     */
    private static function historicalBlueprints(): array
    {
        return [
            // ---- 13 hari lalu ----
            [
                'days_ago' => 13, 'time' => '09:12:00',
                'customer_name' => 'Budi Santoso', 'order_type' => 'dine_in', 'table_number' => 4,
                'notes' => 'Less sugar, es sedikit', 'source' => 'online',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'qris',
                'items' => [['Es Kopi Susu Regular', 2], ['Croissant Butter', 1]],
            ],
            [
                'days_ago' => 13, 'time' => '12:34:00',
                'customer_name' => 'Rina Wijaya', 'order_type' => 'dine_in', 'table_number' => 7,
                'notes' => null, 'source' => 'cashier',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'cash',
                'items' => [['Chicken Katsu Rice', 1], ['Matcha Latte', 1], ['Fudgy Brownie', 1]],
            ],

            // ---- 12 hari lalu ----
            [
                'days_ago' => 12, 'time' => '10:05:00',
                'customer_name' => 'Andi Pratama', 'order_type' => 'takeaway', 'table_number' => null,
                'notes' => 'Sedotan kertas dipisah', 'source' => 'online',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'qris',
                'items' => [['Classic Cold Brew', 1], ['Es Kopi Susu Premium', 1]],
            ],
            [
                'days_ago' => 12, 'time' => '13:18:00',
                'customer_name' => 'Dewi Lestari', 'order_type' => 'dine_in', 'table_number' => 2,
                'notes' => 'Sambal dipisah', 'source' => 'cashier',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'cash',
                'items' => [['Ayam Geprek Rice Bowl', 2], ['Lemon Mint Cooler', 2]],
            ],
            [
                'days_ago' => 12, 'time' => '16:45:00',
                'customer_name' => 'Fajar Nugroho', 'order_type' => 'dine_in', 'table_number' => 11,
                'notes' => null, 'source' => 'online',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'qris',
                'items' => [['Smooth Pistachio', 1], ['Roti Bakar Coklat Keju', 1]],
            ],

            // ---- 11 hari lalu ----
            [
                'days_ago' => 11, 'time' => '08:48:00',
                'customer_name' => 'Hendra Kusuma', 'order_type' => 'takeaway', 'table_number' => null,
                'notes' => 'Tanpa gula tambahan', 'source' => 'cashier',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'cash',
                'items' => [['Americano', 2], ['Croissant Butter', 2]],
            ],
            [
                'days_ago' => 11, 'time' => '12:50:00',
                'customer_name' => 'Putri Maharani', 'order_type' => 'dine_in', 'table_number' => 5,
                'notes' => null, 'source' => 'online',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'qris',
                'items' => [['Pasta Carbonara', 1], ['Thai Milk Tea', 1], ['Kentang Wedges', 1]],
            ],

            // ---- 10 hari lalu ----
            [
                'days_ago' => 10, 'time' => '11:22:00',
                'customer_name' => 'Rizky Ramadhan', 'order_type' => 'dine_in', 'table_number' => 9,
                'notes' => 'Tidak pedas', 'source' => 'online',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'qris',
                'items' => [['Nasi Goreng Kampung', 1], ['Es Kopi Susu Regular', 1]],
            ],
            [
                'days_ago' => 10, 'time' => '14:15:00',
                'customer_name' => 'Maya Sari', 'order_type' => 'takeaway', 'table_number' => null,
                'notes' => null, 'source' => 'online',
                'status' => 'cancelled', 'payment_status' => 'unpaid',
                'cancel_reason' => 'Pelanggan membatalkan pesanan sebelum pembayaran karena ada keperluan mendadak',
                'items' => [['Taro Latte', 1], ['Churros Cinnamon', 1]],
            ],
            [
                'days_ago' => 10, 'time' => '17:30:00',
                'customer_name' => 'Bagus Setiawan', 'order_type' => 'dine_in', 'table_number' => 14,
                'notes' => null, 'source' => 'cashier',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'cash',
                'items' => [['Nitro Cold Brew', 1], ['Magic Cheese Cream', 1], ['Dimsum Ayam (3 pcs)', 2]],
            ],

            // ---- 9 hari lalu ----
            [
                'days_ago' => 9, 'time' => '09:40:00',
                'customer_name' => 'Intan Puspita', 'order_type' => 'dine_in', 'table_number' => 3,
                'notes' => 'Hangat saja, jangan terlalu panas', 'source' => 'online',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'qris',
                'items' => [['Latte', 1], ['Cappuccino', 1], ['Waffle Original', 1]],
            ],
            [
                'days_ago' => 9, 'time' => '13:05:00',
                'customer_name' => 'Reza Mahendra', 'order_type' => 'dine_in', 'table_number' => 8,
                'notes' => null, 'source' => 'cashier',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'cash',
                'items' => [['Club Sandwich', 1], ['Cold Brew Oat', 1], ['Onion Rings', 1]],
            ],
            [
                'days_ago' => 9, 'time' => '19:10:00',
                'customer_name' => 'Larasati Putri', 'order_type' => 'takeaway', 'table_number' => null,
                'notes' => 'Bungkus terpisah untuk minuman', 'source' => 'online',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'qris',
                'items' => [['Iced Chocolate', 2], ['Fudgy Brownie', 2]],
            ],

            // ---- 8 hari lalu ----
            [
                'days_ago' => 8, 'time' => '10:30:00',
                'customer_name' => 'Yoga Prakoso', 'order_type' => 'takeaway', 'table_number' => null,
                'notes' => null, 'source' => 'cashier',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'cash',
                'items' => [['Premium Gula Jawa', 2], ['Vietnam Drip', 1]],
            ],
            [
                'days_ago' => 8, 'time' => '15:20:00',
                'customer_name' => 'Nadia Permata', 'order_type' => 'dine_in', 'table_number' => 6,
                'notes' => 'Tambahan gula aren dipisah', 'source' => 'online',
                'status' => 'cancelled', 'payment_status' => 'paid', 'method' => 'qris',
                'payment_record_status' => 'void',
                'cancel_reason' => 'Kesalahan input pesanan oleh kasir, transaksi dibuat ulang pada struk berikutnya',
                'items' => [['Smooth Tiramisu', 1], ['Croissant Butter', 1]],
            ],
            [
                'days_ago' => 8, 'time' => '15:35:00',
                'customer_name' => 'Nadia Permata', 'order_type' => 'dine_in', 'table_number' => 6,
                'notes' => 'Tambahan gula aren dipisah', 'source' => 'cashier',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'qris',
                'items' => [['Smooth Caramel', 1], ['Croissant Butter', 1], ['Matcha Latte', 1]],
            ],

            // ---- 7 hari lalu ----
            [
                'days_ago' => 7, 'time' => '09:05:00',
                'customer_name' => 'Arif Hidayat', 'order_type' => 'dine_in', 'table_number' => 1,
                'notes' => null, 'source' => 'cashier',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'cash',
                'items' => [['Es Kopi Susu Regular', 3], ['Roti Bakar Coklat Keju', 2]],
            ],
            [
                'days_ago' => 7, 'time' => '12:42:00',
                'customer_name' => 'Ayu Kartika', 'order_type' => 'dine_in', 'table_number' => 10,
                'notes' => 'Level pedas sedang', 'source' => 'online',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'qris',
                'items' => [['Nasi Uduk Ayam', 1], ['Chicken Sandwich', 1], ['Blue Pea Lemonade', 2]],
            ],
            [
                'days_ago' => 7, 'time' => '18:20:00',
                'customer_name' => 'Taufik Ismail', 'order_type' => 'takeaway', 'table_number' => null,
                'notes' => null, 'source' => 'online',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'qris',
                'items' => [['Mie Goreng Spesial', 2], ['Air Kelapa Muda', 2]],
            ],

            // ---- 6 hari lalu ----
            [
                'days_ago' => 6, 'time' => '10:15:00',
                'customer_name' => 'Wulan Anggraini', 'order_type' => 'dine_in', 'table_number' => 12,
                'notes' => 'Tanpa es batu', 'source' => 'online',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'qris',
                'items' => [['Aromatic Milk Tea', 1], ['Strawberry Yogurt', 1], ['Churros Cinnamon', 1]],
            ],
            [
                'days_ago' => 6, 'time' => '14:40:00',
                'customer_name' => 'Bayu Adi', 'order_type' => 'dine_in', 'table_number' => 4,
                'notes' => null, 'source' => 'cashier',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'cash',
                'items' => [['Chicken Katsu Rice', 2], ['Es Kopi Susu Premium', 2]],
            ],

            // ---- 5 hari lalu ----
            [
                'days_ago' => 5, 'time' => '09:50:00',
                'customer_name' => 'Nisa Aulia', 'order_type' => 'takeaway', 'table_number' => null,
                'notes' => 'Minta tisu ekstra', 'source' => 'online',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'qris',
                'items' => [['Kopi Susu Butterscotch', 1], ['Magic Coffee Cream', 1], ['Fudgy Brownie', 1]],
            ],
            [
                'days_ago' => 5, 'time' => '13:10:00',
                'customer_name' => 'Galih Permana', 'order_type' => 'dine_in', 'table_number' => 15,
                'notes' => null, 'source' => 'cashier',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'cash',
                'items' => [['Pasta Carbonara', 2], ['Classic Cold Brew', 2], ['Kentang Wedges', 1]],
            ],
            [
                'days_ago' => 5, 'time' => '17:05:00',
                'customer_name' => 'Salsa Bila', 'order_type' => 'dine_in', 'table_number' => 3,
                'notes' => 'Less ice', 'source' => 'online',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'qris',
                'items' => [['Matcha Latte', 2], ['Waffle Original', 1]],
            ],

            // ---- 4 hari lalu ----
            [
                'days_ago' => 4, 'time' => '11:18:00',
                'customer_name' => 'Farhan Hakim', 'order_type' => 'dine_in', 'table_number' => 7,
                'notes' => null, 'source' => 'online',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'qris',
                'items' => [['Ayam Geprek Rice Bowl', 1], ['Es Kopi Susu Regular', 1], ['Dimsum Ayam (3 pcs)', 1]],
            ],
            [
                'days_ago' => 4, 'time' => '16:12:00',
                'customer_name' => 'Vina Oktaviani', 'order_type' => 'takeaway', 'table_number' => null,
                'notes' => null, 'source' => 'cashier',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'cash',
                'items' => [['Liquid Jefferson', 1], ['Cold Brew Milk', 1], ['Croissant Butter', 2]],
            ],

            // ---- 3 hari lalu ----
            [
                'days_ago' => 3, 'time' => '08:55:00',
                'customer_name' => 'Ilham Akbar', 'order_type' => 'takeaway', 'table_number' => null,
                'notes' => 'Kopi panas tolong double sleeve', 'source' => 'cashier',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'cash',
                'items' => [['Cappuccino', 2], ['Americano', 1], ['Croissant Butter', 1]],
            ],
            [
                'days_ago' => 3, 'time' => '12:25:00',
                'customer_name' => 'Rani Kusumawati', 'order_type' => 'dine_in', 'table_number' => 5,
                'notes' => null, 'source' => 'online',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'qris',
                'items' => [['Chicken Katsu Rice', 1], ['Nasi Goreng Kampung', 1], ['Classic Milk Tea', 2]],
            ],
            [
                'days_ago' => 3, 'time' => '18:45:00',
                'customer_name' => 'Kevin Saputra', 'order_type' => 'dine_in', 'table_number' => 16,
                'notes' => null, 'source' => 'online',
                'status' => 'cancelled', 'payment_status' => 'paid', 'method' => 'cash',
                'payment_record_status' => 'void',
                'cancel_reason' => 'Stok bahan utama habis setelah pembayaran diproses, dana dikembalikan penuh',
                'items' => [['Nitro Cold Brew', 2], ['Pasta Carbonara', 1]],
            ],

            // ---- 2 hari lalu ----
            [
                'days_ago' => 2, 'time' => '10:08:00',
                'customer_name' => 'Dinda Amelia', 'order_type' => 'dine_in', 'table_number' => 2,
                'notes' => 'Less sugar', 'source' => 'online',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'qris',
                'items' => [['Es Kopi Susu Premium', 2], ['Smooth Pistachio', 1], ['Fudgy Brownie', 2]],
            ],
            [
                'days_ago' => 2, 'time' => '13:40:00',
                'customer_name' => 'Rendy Kurniawan', 'order_type' => 'dine_in', 'table_number' => 9,
                'notes' => null, 'source' => 'cashier',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'cash',
                'items' => [['Club Sandwich', 2], ['Magic Tiramisu Cream', 1], ['Lemon Mint Cooler', 1]],
            ],
            [
                'days_ago' => 2, 'time' => '19:22:00',
                'customer_name' => 'Shinta Dewi', 'order_type' => 'takeaway', 'table_number' => null,
                'notes' => 'Tanpa bawang goreng', 'source' => 'online',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'qris',
                'items' => [['Mie Goreng Spesial', 1], ['Thai Milk Tea', 1], ['Onion Rings', 1]],
            ],

            // ---- 1 hari lalu (Kemarin) ----
            [
                'days_ago' => 1, 'time' => '09:30:00',
                'customer_name' => 'Eko Prasetyo', 'order_type' => 'dine_in', 'table_number' => 4,
                'notes' => null, 'source' => 'cashier',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'cash',
                'items' => [['Es Kopi Susu Regular', 2], ['Premium Gula Jawa', 1], ['Roti Bakar Coklat Keju', 1]],
            ],
            [
                'days_ago' => 1, 'time' => '12:55:00',
                'customer_name' => 'Ratna Sari', 'order_type' => 'dine_in', 'table_number' => 8,
                'notes' => 'Saus katsu dipisah', 'source' => 'online',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'qris',
                'items' => [['Chicken Katsu Rice', 2], ['Matcha Latte', 1], ['Classic Cold Brew', 1]],
            ],
            [
                'days_ago' => 1, 'time' => '15:10:00',
                'customer_name' => 'Dedi Mulyadi', 'order_type' => 'takeaway', 'table_number' => null,
                'notes' => null, 'source' => 'online',
                'status' => 'cancelled', 'payment_status' => 'unpaid',
                'cancel_reason' => 'Pelanggan mengganti pesanan menjadi makan di tempat dengan kode baru',
                'items' => [['Es Kopi Susu Regular', 1]],
            ],
            [
                'days_ago' => 1, 'time' => '17:45:00',
                'customer_name' => 'Tiara Rahma', 'order_type' => 'dine_in', 'table_number' => 11,
                'notes' => null, 'source' => 'online',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'qris',
                'items' => [['Smooth Pistachio', 2], ['Churros Cinnamon', 1], ['Kentang Wedges', 1]],
            ],
        ];
    }

    /**
     * Blueprint 9 transaksi hari ini (mencakup seluruh status aktif untuk antrean kasir & laporan harian).
     *
     * @return array<int, array<string, mixed>>
     */
    private static function todayBlueprints(): array
    {
        return [
            [
                'days_ago' => 0, 'minutes_ago' => 195,
                'customer_name' => 'Wahyu Hidayat', 'order_type' => 'takeaway', 'table_number' => null,
                'notes' => 'Less ice', 'source' => 'cashier',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'cash',
                'items' => [['Es Kopi Susu Regular', 2], ['Croissant Butter', 2]],
            ],
            [
                'days_ago' => 0, 'minutes_ago' => 150,
                'customer_name' => 'Aulia Rahman', 'order_type' => 'dine_in', 'table_number' => 3,
                'notes' => null, 'source' => 'online',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'qris',
                'items' => [['Chicken Katsu Rice', 1], ['Es Kopi Susu Premium', 1], ['Fudgy Brownie', 1]],
            ],
            [
                'days_ago' => 0, 'minutes_ago' => 105,
                'customer_name' => 'Surya Darmawan', 'order_type' => 'dine_in', 'table_number' => 6,
                'notes' => 'Sambal dipisah', 'source' => 'cashier',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'cash',
                'items' => [['Ayam Geprek Rice Bowl', 1], ['Classic Cold Brew', 1]],
            ],
            [
                'days_ago' => 0, 'minutes_ago' => 72,
                'customer_name' => 'Melisa Gunawan', 'order_type' => 'takeaway', 'table_number' => null,
                'notes' => null, 'source' => 'online',
                'status' => 'completed', 'payment_status' => 'paid', 'method' => 'qris',
                'items' => [['Matcha Latte', 2], ['Dimsum Ayam (3 pcs)', 1]],
            ],
            [
                'days_ago' => 0, 'minutes_ago' => 54,
                'customer_name' => 'Rizal Fahmi', 'order_type' => 'takeaway', 'table_number' => null,
                'notes' => null, 'source' => 'online',
                'status' => 'cancelled', 'payment_status' => 'unpaid',
                'cancel_reason' => 'Pelanggan tidak jadi memesan karena waktu tunggu penuh',
                'items' => [['Taro Latte', 1]],
            ],
            [
                'days_ago' => 0, 'minutes_ago' => 28,
                'customer_name' => 'Nabila Azzahra', 'order_type' => 'dine_in', 'table_number' => 10,
                'notes' => 'Tanpa es untuk matcha', 'source' => 'online',
                'status' => 'ready', 'payment_status' => 'paid', 'method' => 'qris',
                'items' => [['Pasta Carbonara', 1], ['Matcha Latte', 1], ['Waffle Original', 1]],
            ],
            [
                'days_ago' => 0, 'minutes_ago' => 16,
                'customer_name' => 'Gilang Ramadhan', 'order_type' => 'dine_in', 'table_number' => 5,
                'notes' => 'Less sugar', 'source' => 'cashier',
                'status' => 'processing', 'payment_status' => 'paid', 'method' => 'cash',
                'items' => [['Es Kopi Susu Premium', 2], ['Kentang Wedges', 1]],
            ],
            [
                'days_ago' => 0, 'minutes_ago' => 9,
                'customer_name' => 'Clara Wijaya', 'order_type' => 'dine_in', 'table_number' => 12,
                'notes' => 'Es sedikit, minta sedotan kertas', 'source' => 'online',
                'status' => 'pending', 'payment_status' => 'unpaid',
                'items' => [['Smooth Pistachio', 1], ['Chicken Sandwich', 1]],
            ],
            [
                'days_ago' => 0, 'minutes_ago' => 4,
                'customer_name' => 'Bima Sakti', 'order_type' => 'takeaway', 'table_number' => null,
                'notes' => null, 'source' => 'online',
                'status' => 'pending', 'payment_status' => 'unpaid',
                'items' => [['Es Kopi Susu Regular', 1], ['Roti Bakar Coklat Keju', 1]],
            ],
        ];
    }
}
