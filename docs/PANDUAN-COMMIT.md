# Panduan Commit Goguma Hub Order

Dokumen ini menjadi acuan pembagian file dan urutan commit ke repositori GitHub kelompok. Setiap file hanya dimiliki satu anggota, jadi commit tidak akan saling bentrok.

## Isi paket

| Zip | Pemilik | Isi | Branch | Jumlah file |
| --- | --- | --- | --- | --- |
| `1-Pondasi-Silmy.zip` | Silmy Kaffa Anggita (pemilik repo) | Pondasi: kerangka Laravel, konfigurasi, migration dan seeder, semua model, login, layout, dashboard Staf | `main` | 80 |
| `2-F1-Silmy.zip` | Silmy Kaffa Anggita | F1 Katalog dan Pre-order Batch (UC-01 sampai UC-04) | `feature/f1-katalog` | 9 |
| `3-F2-Nova.zip` | Nova Selvia | F2 Pembayaran QRIS dan Verifikasi (UC-05 sampai UC-08) | `feature/f2-pembayaran` | 4 |
| `4-F3-Angellica.zip` | Angellica Ivana | F3 bagian batch dan rekap produksi (UC-09, UC-10 rekap unit) | `feature/f3-produksi` | 6 |
| `5-F3-Alfarizzi.zip` | Alfarizzi Ramaputra | F3 bagian bahan, resep, status, dan lacak pesanan (UC-10 bahan, UC-11, UC-12) | `feature/f3-produksi` | 8 |
| `6-F4-Audy.zip` | Neng Audy Agustin | F4 Dashboard Penjualan dan Ulasan (UC-13 sampai UC-16) | `feature/f4-dashboard` | 7 |
| `0-ACUAN-lengkap.zip` | Semua | Gabungan seluruh file di atas, untuk dibandingkan setelah semua commit masuk | – | 114 |

Folder `vendor`, `node_modules`, dan file `.env` sengaja tidak disertakan karena tidak boleh masuk GitHub. Masing-masing anggota membuatnya sendiri lewat langkah setup di bawah.

## Urutan commit

1. **Silmy** membuat repositori kosong di GitHub, mengekstrak `1-Pondasi-Silmy.zip` ke folder repo, lalu commit dan push ke `main`. Setelah itu, undang empat anggota lain sebagai collaborator.
2. Anggota lain melakukan clone dan setup (lihat bagian Setup), lalu membuat branch fiturnya dari `main`.
3. Setiap anggota mengekstrak zip miliknya ke **folder utama repo** (sejajar dengan folder `app`, `routes`, `resources`). Isi zip sudah mengikuti struktur folder repo, jadi file langsung masuk ke tempatnya.
4. Commit, push ke branch fitur, lalu buat pull request ke `main`. Satu anggota lain memeriksa dan menyetujui sebelum di-merge.
5. **Angellica sebaiknya merge lebih dulu daripada Alfarizzi**, karena daftar belanja milik Alfarizzi memakai rekap produksi milik Angellica. Angellica dan Alfarizzi boleh memakai satu branch `feature/f3-produksi` atau dua branch terpisah.

F1, F2, dan F4 boleh di-merge dalam urutan apa pun. Menu dan link ke fitur yang belum di-merge otomatis disembunyikan (memakai `Route::has()`), jadi web tetap jalan di setiap tahap. Alur pesanan lengkap baru bisa diuji setelah F1 dan F2 masuk.

## Perintah Git per anggota

```bash
# sekali saja, setelah repo dibuat Silmy
git clone https://github.com/<akun-silmy>/goguma-hub.git
cd goguma-hub

# buat branch fitur (contoh untuk F2)
git checkout -b feature/f2-pembayaran

# ekstrak 3-F2-Nova.zip ke folder ini, lalu
git add .
git status            # pastikan hanya file milikmu yang berubah
git commit -m "feat(F2): tagihan QRIS, unggah bukti bayar, verifikasi pembayaran"
git push -u origin feature/f2-pembayaran
# lalu buka GitHub dan buat Pull Request ke main
```

Kalau ingin riwayat commit lebih rinci, file dalam zip boleh di-commit bertahap (misalnya controller dulu, lalu view), selama semuanya milik sendiri.

## Setup setelah clone

Program membutuhkan **PHP 8.4 atau lebih baru**, Composer, dan MySQL (misalnya XAMPP).

```bash
composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
# buat database kosong bernama goguma_hub di phpMyAdmin, sesuaikan DB_PORT di .env bila perlu
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Akun contoh dari seeder: `staf@gogumahub.id` dan `pemilik@gogumahub.id`, password `password123`.

Setiap kali menarik perubahan terbaru dari `main`, jalankan `git pull` lalu `php artisan migrate`. Kalau ada error tampilan lama, jalankan `php artisan view:clear`.

## Rincian file per anggota

### 1-Pondasi-Silmy — Silmy Kaffa Anggita (pemilik repo)

Pondasi: kerangka Laravel, konfigurasi, migration dan seeder, semua model, login, layout, dashboard Staf. Saran pesan commit: `chore: pondasi Goguma Hub Order (Laravel, migration, model, login, layout)`

- File di folder utama: `.editorconfig`, `.env.example`, `.gitattributes`, `.gitignore`, `.npmrc`, `AGENTS.md`, `CLAUDE.md`, `README.md`, `artisan`, `composer.json`, `composer.lock`, `package.json`, `phpunit.xml`, `vite.config.js`
- `app/Http/Controllers/AuthController.php`
- `app/Http/Controllers/Controller.php`
- `app/Http/Controllers/StaffDashboardController.php`
- `app/Http/Middleware/EnsureRole.php`
- `app/Models/DeliveryArea.php`
- `app/Models/Ingredient.php`
- `app/Models/Order.php`
- `app/Models/OrderItem.php`
- `app/Models/Payment.php`
- `app/Models/PoBatch.php`
- `app/Models/Product.php`
- `app/Models/ProductRecipe.php`
- `app/Models/Review.php`
- `app/Models/User.php`
- `app/Providers/AppServiceProvider.php`
- `app/Services/OrderService.php`
- `bootstrap/` (3 file)
- `config/` (10 file)
- `database/` (10 file)
- `docs/PANDUAN-COMMIT.md` (dokumen ini)
- `public/` (4 file)
- `resources/css/app.css`
- `resources/js/app.js`
- `resources/views/auth/login.blade.php`
- `resources/views/layouts/admin.blade.php`
- `resources/views/layouts/customer.blade.php`
- `resources/views/staff/dashboard.blade.php`
- `routes/console.php`
- `routes/web.php`
- `storage/` (11 file)
- `tests/` (3 file)

### 2-F1-Silmy — Silmy Kaffa Anggita

F1 Katalog dan Pre-order Batch (UC-01 sampai UC-04). Saran pesan commit: `feat(F1): katalog, keranjang, checkout, kelola produk dan area`

- `app/Http/Controllers/CatalogController.php`
- `app/Http/Controllers/ProductController.php`
- `app/Http/Controllers/DeliveryAreaController.php`
- `routes/fitur/f1-katalog.php`
- `resources/views/customer/catalog.blade.php`
- `resources/views/customer/product-detail.blade.php`
- `resources/views/customer/checkout.blade.php`
- `resources/views/staff/products.blade.php`
- `resources/views/staff/delivery-areas.blade.php`

### 3-F2-Nova — Nova Selvia

F2 Pembayaran QRIS dan Verifikasi (UC-05 sampai UC-08). Saran pesan commit: `feat(F2): tagihan QRIS, unggah bukti bayar, verifikasi pembayaran`

- `app/Http/Controllers/PaymentController.php`
- `routes/fitur/f2-pembayaran.php`
- `resources/views/customer/invoice.blade.php`
- `resources/views/staff/payments.blade.php`

### 4-F3-Angellica — Angellica Ivana

F3 bagian batch dan rekap produksi (UC-09, UC-10 rekap unit). Saran pesan commit: `feat(F3): kelola batch PO dan rekap produksi per varian`

- `app/Http/Controllers/BatchController.php`
- `app/Http/Controllers/ProductionController.php`
- `app/Services/ProductionService.php`
- `routes/fitur/f3-batch-produksi.php`
- `resources/views/staff/batches.blade.php`
- `resources/views/staff/production.blade.php`

### 5-F3-Alfarizzi — Alfarizzi Ramaputra

F3 bagian bahan, resep, status, dan lacak pesanan (UC-10 bahan, UC-11, UC-12). Saran pesan commit: `feat(F3): bahan baku, resep, daftar belanja, status dan lacak pesanan`

- `app/Http/Controllers/IngredientController.php`
- `app/Http/Controllers/OrderStatusController.php`
- `app/Http/Controllers/TrackingController.php`
- `app/Services/ShoppingListService.php`
- `routes/fitur/f3-bahan-status.php`
- `resources/views/staff/ingredients.blade.php`
- `resources/views/staff/orders.blade.php`
- `resources/views/customer/tracking.blade.php`

### 6-F4-Audy — Neng Audy Agustin

F4 Dashboard Penjualan dan Ulasan (UC-13 sampai UC-16). Saran pesan commit: `feat(F4): dashboard penjualan, data pelanggan, ulasan, ekspor CSV`

- `app/Http/Controllers/OwnerController.php`
- `app/Http/Controllers/ReviewController.php`
- `routes/fitur/f4-dashboard.php`
- `resources/views/owner/dashboard.blade.php`
- `resources/views/owner/customers.blade.php`
- `resources/views/owner/reviews.blade.php`
- `resources/views/customer/partials/ulasan.blade.php`

## Perubahan dibanding kode awal

- `StaffController` dan `CustomerOrderController` dipecah menjadi controller per fitur. Isi method tidak diubah, hanya dipindahkan.
- Route dipecah ke `routes/fitur/*.php` dan dimuat otomatis oleh `routes/web.php`.
- Halaman "Produksi & Resep" dipecah menjadi **Rekap Produksi** (Angellica, `/staf/produksi`) dan **Bahan & Resep** (Alfarizzi, `/staf/bahan-baku`). `ProductionService` dipecah menjadi `ProductionService` (rekap unit) dan `ShoppingListService` (daftar belanja).
- Form ulasan di halaman Lacak Pesanan dipindah ke `resources/views/customer/partials/ulasan.blade.php` (Audy) dan dipanggil dengan `@includeIf`.
- Foto produk contoh dipindah ke `database/seeders/images/` karena folder `storage/app/public` tidak ikut ke GitHub. Seeder menyalinnya otomatis.
- `.env.example` disesuaikan: MySQL dan `SESSION_DRIVER=file`. Sebelumnya `SESSION_DRIVER=database`, padahal migration tidak membuat tabel `sessions`, sehingga web langsung error setelah clone.
- Perbaikan ukuran tampilan (responsif ponsel, tablet, laptop) dari revisi sebelumnya sudah termasuk.

## Catatan

- Tampilan memakai Tailwind dari CDN, jadi laptop yang dipakai demo harus tersambung ke internet.
- Grafik dashboard Pemilik memakai fungsi `YEARWEEK` milik MySQL, jadi tidak jalan di SQLite.
- Gambar QRIS belum ada. Letakkan di `public/images/qris-goguma.png` (bisa di-commit oleh Nova bersama F2).