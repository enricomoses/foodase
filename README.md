# FooDase

Aplikasi pemesanan makanan dan sistem kasir (*Point of Sale*) berbasis web untuk kafe dan restoran. Dibangun secara **native tanpa framework** dengan arsitektur berlapis (*MVC + Service Layer*), antarmuka responsif, dan dukungan multi-bahasa (**Indonesia, English, 中文**).

---

## Fitur Utama

- **Pelanggan:** Katalog & detail menu, filter kategori & pencarian, keranjang & checkout berbasis AJAX (kalkulasi harga 100% di server), pelacakan pesanan *real-time* (`/track.php`), riwayat pesanan (`/orders.php`), dan pengalihan bahasa.
- **Kasir (POS):** Antrean & pembaruan status pesanan (`/cashier/`), mode POS *walk-in* (`/cashier/pos.php`), pembayaran tunai/QRIS dengan hitung kembalian otomatis, riwayat transaksi (`/cashier/history.php`), dan cetak struk (`/cashier/receipt.php`).
- **Admin:** Dashboard performa & laporan penjualan dengan ekspor CSV (`/admin/reports.php`), CRUD kategori (`/admin/categories.php`), CRUD menu dengan unggah gambar & *toggle* ketersediaan (`/admin/menus.php`), pemantauan pesanan & *void* pembayaran (`/admin/orders.php`), serta manajemen akun staf (`/admin/users.php`).

---

## Tech Stack & Arsitektur

| Lapisan | Teknologi |
| :--- | :--- |
| **Backend** | PHP Native `>= 8.0` (`strict_types=1`, PSR-12, OOP, Autoloader PSR-4 ringan) |
| **Database** | MySQL `8.0+` / MariaDB `10.4+` via PDO (*Prepared Statements*) |
| **Frontend** | HTML5, Tailwind CSS (CDN), JavaScript modular, jQuery `3.7.1` lokal, AJAX |
| **Web Server** | Apache (`mod_rewrite`, `mod_headers`) |

```text
Browser / AJAX
  └─> public/*.php & public/api/**   (Entrypoint tipis: bootstrap & role guard)
        └─> app/controllers/         (Request, validasi, Response)
              └─> app/services/      (Logika bisnis & transaksi DB)
                    └─> app/models/  (Query SQL PDO terisolasi per tabel)
```

---

## Struktur Direktori

```text
foodase/
├── app/
│   ├── config/          # Konfigurasi aplikasi
│   ├── controllers/     # Controller halaman & API
│   ├── core/            # Auth, Csrf, Database, I18n, Request, Response, Session, Validator, View
│   ├── lang/            # Kamus bahasa (id, en, zh)
│   ├── models/          # Model akses database (PDO)
│   ├── services/        # Logika bisnis & transaksi
│   ├── views/           # Template tampilan (customer, cashier, admin, layouts, partials)
│   └── bootstrap.php    # Autoloader, loader .env, error handler, inisialisasi sesi
├── database/
│   ├── migrations/      # Skema SQL berurutan (0001..0006)
│   ├── seeders/         # Seeder idempotent (User, Category, Menu)
│   └── migrate.php      # CLI runner migrasi & seeder
├── public/              # Document root publik (halaman, api/, assets/, uploads/)
├── storage/             # Log aplikasi (logs/app.log) & rate-limit cache (cache/throttle/)
├── .env.example         # Template konfigurasi environment
└── .htaccess            # Rewrite ke public/ & proteksi file sensitif
```

---

## Instalasi & Menjalankan Lokal

### Prasyarat
- Apache dengan `mod_rewrite` aktif (XAMPP / LAMP)
- PHP `>= 8.0` dengan ekstensi `pdo_mysql`, `fileinfo`, `gd`, `mbstring`
- MySQL `8.0+` atau MariaDB `10.4+`

### Langkah Setup

1. **Salin konfigurasi environment**
   ```powershell
   Copy-Item .env.example .env
   ```
   Sesuaikan kredensial database dan isi `SEED_ADMIN_PASSWORD` serta `SEED_CASHIER_PASSWORD` (minimal 8 karakter) di `.env`.

2. **Jalankan migrasi dan seeder database**
   ```powershell
   php database/migrate.php --fresh --seed
   ```
   Akun bawaan yang dibuat: `admin` dan `kasir1` (password mengikuti `.env`).

3. **Akses aplikasi** (pastikan Apache & MySQL aktif)
   - Pelanggan: `http://localhost/foodase/`
   - Kasir / POS: `http://localhost/foodase/cashier/`
   - Admin: `http://localhost/foodase/admin/`

---

## Manajemen Database

Skema database dikelola lewat `database/migrations/` dengan pelacakan di tabel `schema_migrations`.

| Perintah | Deskripsi |
| :--- | :--- |
| `php database/migrate.php` | Jalankan migrasi yang belum dieksekusi |
| `php database/migrate.php --status` | Lihat status tabel dan riwayat migrasi |
| `php database/migrate.php --seed` | Jalankan seeder secara *idempotent* |
| `php database/migrate.php --fresh --seed` | Reset penuh database, jalankan migrasi & seeder |

**Backup / Export SQL (MySQL XAMPP):**
```powershell
C:\xampp\mysql\bin\mysqldump.exe -u root --databases foodase --add-drop-database --routines --triggers --default-character-set=utf8mb4 --result-file=database\foodase.sql
```

---

## Keamanan

- **SQL Injection:** Seluruh query memakai PDO *prepared statements* (`ATTR_EMULATE_PREPARES = false`).
- **CSRF & Session:** Token `X-CSRF-Token` / `_token` wajib di semua request `POST` (termasuk logout), `session_regenerate_id(true)`, `session.use_strict_mode = 1`, *idle timeout*, Single Active Session, dan login *rate limiting*.
- **RBAC & Integritas Harga:** Guard role (`admin`, `cashier`) ditegakkan di server; subtotal, pajak, dan total selalu dihitung ulang di server.
- **XSS & Upload:** Output HTML lewat `e()`, rendering JS lewat `.text()` / `UI.escape()`, validasi MIME unggahan dengan `finfo`, nama file acak, dan blokir eksekusi skrip di `public/uploads/.htaccess`.
- **Isolasi & Headers:** Akses langsung ke `app/`, `database/`, `storage/`, dan dotfiles diblokir via `.htaccess`; dilengkapi `X-Frame-Options`, `X-Content-Type-Options`, dan `Referrer-Policy`.

---

## Verifikasi & Troubleshooting

- **Cek sintaks PHP:**
  ```powershell
  Get-ChildItem -Path . -Recurse -Filter "*.php" | ForEach-Object { php -l $_.FullName }
  ```
- **Cek log error:** Periksa `storage/logs/app.log` jika terjadi error server (*HTTP 500*) atau kegagalan koneksi database.
- **Konfigurasi Production:** Set `APP_ENV=production`, `APP_DEBUG=false`, isi `APP_SITE_URL`, arahkan DocumentRoot web server langsung ke folder `public/`, gunakan user DB non-root, dan kosongkan `SEED_*_PASSWORD` setelah seeding.
