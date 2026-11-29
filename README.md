# FooDase (FoodEase)

Aplikasi pemesanan makanan dan sistem kasir (*Point of Sale*) berbasis web untuk kafe dan restoran. Dibangun secara native tanpa framework eksternal dengan arsitektur berlapis (*layered architecture*), antarmuka minimalis responsif (*mobile-first*) bergaya *Uber Eats*, serta dukungan multi-bahasa (**Indonesia, English, 中文**).

---

## Daftar Isi

- [Fitur Utama](#fitur-utama)
- [Tech Stack & Arsitektur](#tech-stack--arsitektur)
- [Struktur Direktori](#struktur-direktori)
- [Prasyarat](#prasyarat)
- [Panduan Instalasi](#panduan-instalasi)
- [Manajemen Database (Migrasi & Seeder)](#manajemen-database-migrasi--seeder)
- [Ringkasan Endpoint API](#ringkasan-endpoint-api)
- [Keamanan & Standar Kode](#keamanan--standar-kode)
- [Verifikasi & Pemecahan Masalah](#verifikasi--pemecahan-masalah)

---

## Fitur Utama

### Pelanggan
- **Katalog & Detail Menu:** Penjelajahan menu per kategori, pencarian, status ketersediaan *real-time*, dan halaman detail menu.
- **Keranjang & Checkout:** Pengelolaan keranjang belanja berbasis AJAX dengan kalkulasi harga sepenuhnya divalidasi di sisi server.
- **Pelacakan & Riwayat Pesanan:** Pelacakan status pesanan secara langsung (`/track.php`) dan riwayat pesanan (`/orders.php`).
- **Multi-Bahasa (I18n):** Pengalihan bahasa instan (`id`, `en`, `zh`) untuk antarmuka dan katalog melalui `/api/lang.php`.

### Kasir (*Point of Sale*)
- **Antrean Pesanan:** Pemantauan dan pembaruan status pesanan masuk secara efisien (`/cashier/`).
- **Mode POS (*Walk-in*):** Pembuatan pesanan langsung di kasir (`/cashier/pos.php`).
- **Pembayaran & Void:** Pencatatan pembayaran berbagai metode, pembatalan (*void*) transaksi, serta riwayat transaksi (`/cashier/history.php`).
- **Cetak Struk:** Tampilan struk siap cetak untuk setiap transaksi (`/cashier/receipt.php`).

### Admin
- **Dashboard & Laporan:** Ringkasan performa penjualan, laporan harian, menu terlaris, rincian per metode pembayaran, dan ekspor CSV (`/admin/reports.php`).
- **Manajemen Katalog:** CRUD kategori (`/admin/categories.php`) dan menu lengkap dengan unggah gambar tervalidasi serta *toggle* ketersediaan (`/admin/menus.php`).
- **Manajemen Pesanan & Pengguna:** Pemantauan seluruh pesanan (`/admin/orders.php`) serta pengelolaan akun staf dan reset kata sandi (`/admin/users.php`).

### SEO & Infrastruktur
- Metadata dinamis (`App\Core\Seo`), `public/robots.txt`, dan `public/sitemap.xml.php`.
- *Rate limiting* / *throttling* berbasis file di `storage/cache/throttle/`.

---

## Tech Stack & Arsitektur

| Lapisan | Teknologi |
| :--- | :--- |
| **Backend** | PHP Native `>= 8.1` (`strict_types=1`, PSR-12, Autoloader PSR-4 ringan) |
| **Database** | MySQL / MariaDB via PDO (*Prepared Statements*) |
| **Frontend** | HTML5, Tailwind CSS (CDN), Vanilla JavaScript modular, jQuery `3.7.1` lokal |
| **Web Server** | Apache (XAMPP / LAMP) dengan URL rewrite & proteksi direktori `.htaccess` |

### Alur Permintaan (*Request Lifecycle*)

```text
Browser / AJAX
  └─> public/*.php atau public/api/**   (Entrypoint tipis: bootstrap, role guard)
        └─> app/controllers/            (Baca Request, validasi via Validator, kembalikan Response)
              └─> app/services/         (Logika bisnis & transaksi database)
                    └─> app/models/     (Kueri SQL terisolasi per tabel/agregat)
                          └─> Database  (PDO singleton)
```

---

## Struktur Direktori

```text
foodase/
├── app/
│   ├── config/              # Konfigurasi aplikasi (config.php)
│   ├── controllers/         # Controller (Auth, Category, Lang, Menu, Order, Payment, Receipt, Report, User)
│   ├── core/                # Komponen inti (Auth, Config, Csrf, Database, I18n, Request, Response, Seo, Session, Validator, View, helpers)
│   ├── lang/                # Kamus lokalisasi (id, en, zh) & katalog
│   ├── models/              # Model akses database via PDO
│   ├── services/            # Layer logika bisnis & transaksi DB
│   ├── views/               # Template tampilan (admin, auth, cashier, customer, partials)
│   └── bootstrap.php        # Autoloader, pemuatan .env, error handler, inisialisasi session
├── database/
│   ├── migrations/          # Skema database berurutan (0001_create_users_table.sql .. 0006_create_payments_table.sql)
│   ├── seeders/             # Seeder idempotent (DatabaseSeeder, UserSeeder, CategorySeeder, MenuSeeder)
│   └── migrate.php          # CLI runner migrasi & seeder native PHP
├── docs/                    # Dokumentasi internal proyek
├── public/                  # Document root publik (satu-satunya folder yang diakses browser)
│   ├── admin/               # Halaman portal Admin
│   ├── api/                 # Endpoint JSON API (1 file = 1 aksi)
│   ├── assets/              # CSS, JS (core/ & pages/), gambar, dan vendor lokal (jQuery 3.7.1)
│   ├── cashier/             # Halaman portal Kasir / POS
│   ├── uploads/             # Direktori penyimpanan gambar menu yang diunggah
│   ├── index.php            # Halaman depan / katalog pelanggan
│   ├── robots.txt           # Konfigurasi crawler mesin pencari
│   └── sitemap.xml.php      # Generator sitemap dinamis
├── storage/
│   ├── cache/throttle/      # Penyimpanan state rate limiting
│   └── logs/                # Log error aplikasi (app.log)
├── .editorconfig            # Standar format kode lintas editor
├── .env.example             # Template variabel lingkungan
├── .gitignore               # Daftar file/folder yang diabaikan Git
├── .htaccess                # Aturan rewrite root ke public/
├── AGENTS.md                # Pedoman pengembangan & konvensi repositori
├── prd.md                   # Spesifikasi kebutuhan produk (PRD)
└── README.md                # Dokumentasi utama proyek
```

---

## Prasyarat

- **Web Server:** Apache dengan modul `mod_rewrite` aktif (XAMPP / WampServer / LAMP)
- **PHP:** Versi `8.1` atau lebih baru dengan ekstensi:
  - `pdo_mysql`
  - `fileinfo` (validasi MIME unggahan)
  - `gd` (pemrosesan gambar)
  - `mbstring`
- **Database:** MySQL `8.0+` atau MariaDB `10.4+`

---

## Panduan Instalasi

### 1. Tempatkan Proyek di Web Root

Letakkan direktori proyek di dalam `htdocs` (untuk XAMPP di Windows):

```text
C:\xampp\htdocs\foodase
```

### 2. Konfigurasi Environment (`.env`)

Salin berkas `.env.example` menjadi `.env` di root proyek:

```bash
# PowerShell
Copy-Item .env.example .env

# Bash / macOS / Linux
cp .env.example .env
```

Buka `.env` dan sesuaikan konfigurasi lokal Anda:

```ini
# Application Configuration
APP_NAME=FooDase
APP_ENV=development
APP_DEBUG=true
APP_BASE_URL=/foodase
APP_TIMEZONE=Asia/Jakarta

# Database Configuration
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=foodase
DB_USER=root
DB_PASS=
DB_CHARSET=utf8mb4

# Session Configuration
SESSION_NAME=foodease_session
SESSION_LIFETIME=7200

# Seeder Default Accounts (wajib diisi sebelum menjalankan --seed, min. 8 karakter)
SEED_ADMIN_PASSWORD=ganti_dengan_password_admin_aman
SEED_CASHIER_PASSWORD=ganti_dengan_password_kasir_aman
```

> **Keamanan:** Jangan pernah melakukan *commit* berkas `.env` ke repositori Git.

### 3. Migrasi & Seeding Database

Pastikan layanan **MySQL** sudah berjalan, lalu jalankan perintah berikut dari root proyek:

```bash
php database/migrate.php --fresh --seed
```

Perintah tersebut akan membuat database sesuai `DB_NAME`, menjalankan seluruh file di `database/migrations/` secara berurutan, dan mengisi data awal (akun bawaan, kategori, serta menu).

Akun bawaan yang dibuat oleh `UserSeeder`:
- **Admin:** username `admin` | password sesuai `SEED_ADMIN_PASSWORD` di `.env`
- **Kasir:** username `kasir1` | password sesuai `SEED_CASHIER_PASSWORD` di `.env`

### 4. Jalankan Aplikasi

Nyalakan modul **Apache** dan **MySQL** di panel kontrol XAMPP, lalu buka melalui browser:

- **Katalog Pelanggan:** `http://localhost/foodase/`
- **Portal Kasir / POS:** `http://localhost/foodase/cashier/`
- **Dashboard Admin:** `http://localhost/foodase/admin/`

---

## Manajemen Database (Migrasi & Seeder)

Skema database dikelola sepenuhnya melalui `database/migrations/` sebagai *single source of truth* dengan pelacakan pada tabel `schema_migrations`.

| Perintah | Deskripsi |
| :--- | :--- |
| `php database/migrate.php` | Menjalankan migrasi yang berstatus *pending* |
| `php database/migrate.php --status` | Menampilkan status tabel dan riwayat migrasi (`Ran` / `Pending`) |
| `php database/migrate.php --seed` | Menjalankan seluruh seeder secara *idempotent* |
| `php database/migrate.php --fresh` | Menghapus & membuat ulang database dari nol lalu menjalankan semua migrasi |
| `php database/migrate.php --fresh --seed` | Reset penuh database + jalankan semua migrasi & seeder |
| `php database/migrate.php --help` | Menampilkan bantuan perintah CLI |

> **Konvensi:** Jangan mengubah file migrasi yang sudah dijalankan. Untuk perubahan skema baru, tambahkan file SQL baru dengan nomor urut berikutnya (mis. `0007_...sql`) di `database/migrations/`.

---

## Ringkasan Endpoint API

Seluruh endpoint API berada di bawah `public/api/` dengan pola **1 file = 1 aksi** dan mengembalikan format JSON yang seragam.

| Modul | Prefix Endpoint | Aksi Tersedia |
| :--- | :--- | :--- |
| **Autentikasi** | `/api/auth/` | `login.php`, `logout.php` |
| **Kategori** | `/api/categories/` | `list.php`, `create.php`, `update.php`, `delete.php` |
| **Menu** | `/api/menus/` | `list.php`, `detail.php`, `create.php`, `update.php`, `toggle.php`, `delete.php` |
| **Pesanan** | `/api/orders/` | `list.php`, `detail.php`, `create.php`, `create-pos.php`, `mine.php`, `track.php`, `update-status.php`, `cancel.php` |
| **Pembayaran** | `/api/payments/` | `list.php`, `pay.php`, `void.php` |
| **Laporan** | `/api/reports/` | `summary.php`, `daily.php`, `best-sellers.php`, `by-method.php`, `export.php` |
| **Pengguna** | `/api/users/` | `list.php`, `create.php`, `update.php`, `reset-password.php` |
| **Lokalisasi** | `/api/lang.php` | Ubah preferensi bahasa (`id`, `en`, `zh`) |

---

## Keamanan & Standar Kode

- **SQL Injection Prevention:** Seluruh kueri menggunakan PDO *prepared statements* tanpa penggabungan string input.
- **CSRF Protection:** Token CSRF (`X-CSRF-Token`) wajib disertakan pada setiap permintaan mutasi (`POST`).
- **Role-Based Access Control (RBAC):** Verifikasi peran (`admin`, `cashier`, `customer`) ditegakkan di sisi server pada setiap halaman dan endpoint API.
- **Integritas Harga:** Harga item dan total pembayaran selalu dihitung ulang di sisi server, tidak pernah mempercayai input nominal dari client.
- **Kredensial & Sesi:** Kata sandi di-hash menggunakan `password_hash()` dan diverifikasi dengan `password_verify()`.
- **Keamanan Unggahan:** Validasi tipe MIME asli menggunakan `finfo`, *whitelist* ekstensi, penamaan file acak, dan blokir eksekusi skrip di `public/uploads/.htaccess`.
- **XSS Prevention:** Seluruh output HTML melewati helper `e()`, dan rendering data di JavaScript menggunakan `.text()` / fungsi *escape*.
- **Isolasi Direktori & Logging:** Akses HTTP langsung ke `app/`, `database/`, `docs/`, dan `storage/` diblokir via `.htaccess`. Detail error dicatat di `storage/logs/app.log` sementara respons ke client tetap generik.

---

## Verifikasi & Pemecahan Masalah

### Cek Sintaks PHP Menyeluruh

```powershell
# Windows PowerShell
Get-ChildItem -Path . -Recurse -Filter "*.php" | ForEach-Object { php -l $_.FullName }
```

```bash
# Bash / macOS / Linux
find . -name "*.php" -exec php -l {} \;
```

### Cek Status Database

```bash
php database/migrate.php --status
```

### Log Error

Jika terjadi kesalahan server (*HTTP 500*) atau kegagalan migrasi, periksa log aplikasi di:

```text
storage/logs/app.log
```
