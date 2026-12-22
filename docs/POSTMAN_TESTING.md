# Panduan Pengujian Postman

## Persiapan

1. Jalankan Apache dan MySQL.
2. Import `database/db_camping.sql`.
3. Buka `http://localhost/UAP_API_CAMPING/login.php`.
4. Login dengan `petugas` / `demo123`.
5. Di Postman, gunakan cookie `camping_session` dari browser atau gunakan Postman Cookie Jar.
6. Gunakan base URL `http://localhost/UAP_API_CAMPING`.

Header untuk semua request JSON:

```http
Content-Type: application/json
Accept: application/json
```

## Urutan uji minimum

1. `GET /api/alat`
2. `GET /api/alat/ketersediaan?tanggal_ambil=2026-12-22&tanggal_kembali=2026-12-24`
3. `POST /api/penyewa`
4. `POST /api/penyewaan`
5. `GET /api/penyewaan/{id}`
6. `PUT /api/penyewaan/{id}/status`
7. `GET /api/penyewaan/belum-kembali`
8. `GET /api/riwayat/081234567890`
9. `POST /api/ai/rekomendasi`

## Contoh request transaksi

```http
POST /api/penyewaan
```

```json
{
  "penyewa_id": 1,
  "tanggal_ambil": "2026-12-22",
  "tanggal_kembali": "2026-12-24",
  "items": [{"alat_id": 1, "jumlah": 3}]
}
```

Sukses berstatus `201`. Uji ulang dengan jumlah melebihi stok untuk memastikan response `422`.

## Pengujian status

Gunakan:

```json
{"status":"Diambil"}
```

lalu:

```json
{"status":"Kembali"}
```

Pastikan transaksi Kembali tidak muncul pada `/api/penyewaan/belum-kembali`.

## Pengujian AI

Tanpa `OMNI_API_KEY` atau `OMNI_MODEL`, endpoint memberi `503` dan aplikasi manual tetap berfungsi. Dengan konfigurasi valid, uji JSON valid, ID tidak dikenal, jumlah melebihi stok, dan timeout.
