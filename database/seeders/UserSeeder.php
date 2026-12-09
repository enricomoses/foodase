<?php
declare(strict_types=1);

namespace Database\Seeders;

use PDO;
use RuntimeException;

/**
 * Seeder akun pengguna default (admin dan kasir).
 *
 * Password dibaca dari environment variable (.env) agar tidak ada kredensial
 * yang tersimpan secara hardcoded di source code / repository publik.
 */
final class UserSeeder
{
    private const MIN_PASSWORD_LENGTH = 8;

    /**
     * Jalankan seeder akun pengguna secara idempotent.
     *
     * @return int Jumlah baris yang diproses.
     */
    public static function run(PDO $pdo): int
    {
        $adminPassword   = self::requireEnvPassword('SEED_ADMIN_PASSWORD');
        $cashierPassword = self::requireEnvPassword('SEED_CASHIER_PASSWORD');

        $users = [
            ['Raka Pratama',   'admin',  $adminPassword,   'admin',   1],
            ['Nadia Putri',    'kasir1', $cashierPassword, 'cashier', 1],
            ['Dimas Saputra',  'kasir2', $cashierPassword, 'cashier', 1],
            ['Siti Rahmawati', 'kasir3', $cashierPassword, 'cashier', 1],
        ];

        // INSERT IGNORE agar menjalankan ulang --seed tidak menimpa password custom yang sudah diubah
        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO users (name, username, password_hash, role, is_active)
             VALUES (:name, :username, :password_hash, :role, :is_active)'
        );

        $count = 0;
        foreach ($users as [$name, $username, $password, $role, $isActive]) {
            $stmt->execute([
                ':name'          => $name,
                ':username'      => $username,
                ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
                ':role'          => $role,
                ':is_active'     => $isActive,
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * Ambil password dari environment variable dengan validasi fail-fast.
     */
    private static function requireEnvPassword(string $envKey): string
    {
        $value = trim((string) env($envKey, ''));
        if ($value === '') {
            throw new RuntimeException(
                "Environment variable {$envKey} belum diatur. "
                . "Tambahkan {$envKey} di file .env sebelum menjalankan seeder."
            );
        }

        if (strlen($value) < self::MIN_PASSWORD_LENGTH) {
            throw new RuntimeException(
                "Environment variable {$envKey} minimal harus " . self::MIN_PASSWORD_LENGTH . " karakter."
            );
        }

        return $value;
    }
}
