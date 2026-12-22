# Sistem Penyewaan Alat Camping

Aplikasi PHP Native + MySQL untuk petugas toko penyewaan alat camping, dengan kontrol stok berdasarkan rentang tanggal, riwayat penyewa, REST API, dan integrasi AI OmniRoute.

## Persyaratan

- PHP 8.1 atau lebih baru dengan ekstensi PDO MySQL dan cURL
- MySQL/MariaDB (XAMPP direkomendasikan)
- Apache dengan `mod_rewrite` aktif untuk URL `/api/...`
- Browser modern

## Menjalankan di XAMPP

1. Copy folder proyek ke `C:\xampp\htdocs\UAP_API_CAMPING`.
2. Jalankan Apache dan MySQL dari XAMPP Control Panel.
3. Buka phpMyAdmin, impor `database/db_camping.sql`.
4. Salin `.env.example` menjadi `.env`.
5. Sesuaikan `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, dan `DB_PASS`.
6. Buka `http://localhost/UAP_API_CAMPING/`.

## Akun demo

- Username: `petugas`
- Password: `demo123`

Password demo hanya untuk pengujian lokal dan sudah disimpan dengan `password_hash()`.

## Konfigurasi AI

Isi `.env` dengan nilai yang diberikan saat ujian:

```env
OMNI_API_URL=https://omni.ib-center.com/v1/chat/completions
OMNI_API_KEY=...
OMNI_MODEL=...
OMNI_TIMEOUT=30
```

API key tidak pernah dikirim ke browser. Jika AI gagal atau konfigurasi belum ada, penyewaan manual tetap tersedia.

## Struktur penting

- `config/` konfigurasi PDO, aplikasi, dan AI
- `models/` akses database
- `controllers/` validasi dan alur penggunaan
- `services/StokService.php` kontrol stok atomik dan lock
- `services/AIService.php` integrasi cURL dan validasi JSON AI
- `pages/` seluruh halaman petugas
- `api/index.php` REST API JSON
- `database/db_camping.sql` schema dan data demo

## Pengujian

Jalankan pemeriksaan sintaks:

```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }
```

Jalankan pengujian stok berbasis SQLite:

```powershell
php tests\stock_test.php
```

Pengujian stok mencakup overlap inklusif, rentang tidak bertumpang tindih, dan pembebasan stok oleh status Batal.

## Catatan integritas

- Status `Dipesan` dan `Diambil` mengunci stok.
- Status `Kembali` dan `Batal` tidak mengunci stok.
- Pemeriksaan dan penyimpanan transaksi dijalankan dalam database transaction dengan `SELECT ... FOR UPDATE`.
- Riwayat transaksi batal dan selesai tidak dihapus.
- Alat yang memiliki riwayat tidak dapat dihapus permanen.
