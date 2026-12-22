# Dokumentasi REST API

Semua response menggunakan `Content-Type: application/json`.

## Autentikasi

Endpoint dilindungi session petugas. Login melalui `login.php`, kemudian gunakan cookie `camping_session` pada Postman. Endpoint gagal autentikasi memberi status `401`.

## Response umum

Sukses:

```json
{"success":true,"message":"Data berhasil disimpan","data":{}}
```

Gagal:

```json
{"success":false,"message":"Stok alat tidak mencukupi","data":null}
```

## Endpoint

### Data Alat

- `GET /api/alat` — daftar alat; parameter opsional `q`, `jenis`
- `GET /api/alat/{id}` — detail alat
- `POST /api/alat` — tambah alat
- `PUT /api/alat/{id}` — ubah alat
- `DELETE /api/alat/{id}` — hapus alat tanpa riwayat
- `GET /api/alat/ketersediaan?tanggal_ambil=YYYY-MM-DD&tanggal_kembali=YYYY-MM-DD`

Body POST/PUT alat:

```json
{"nama_alat":"Tenda","jenis":"shelter","stok":5,"kapasitas":"4 orang","keterangan":"Tenda dome"}
```

### Data Penyewa

- `GET /api/penyewa?q=...`
- `POST /api/penyewa`
- `PUT /api/penyewa/{id}`

Body:

```json
{"nama":"Budi Santoso","nomor_hp":"081234567890"}
```

### Transaksi

- `GET /api/penyewaan`
- `GET /api/penyewaan/{id}`
- `POST /api/penyewaan`
- `PUT /api/penyewaan/{id}` — ubah transaksi status Dipesan
- `PUT /api/penyewaan/{id}/status`
- `GET /api/penyewaan/terlambat`
- `GET /api/penyewaan/belum-kembali`

Body POST/PUT transaksi:

```json
{
  "penyewa_id": 1,
  "tanggal_ambil": "2026-12-22",
  "tanggal_kembali": "2026-12-24",
  "items": [
    {"alat_id": 1, "jumlah": 1},
    {"alat_id": 4, "jumlah": 2}
  ]
}
```

Body status:

```json
{"status":"Diambil"}
```

Status yang diperbolehkan: `Dipesan -> Diambil/Batal`, `Diambil -> Kembali/Batal`.

### Riwayat

- `GET /api/riwayat/{nomor_hp}`

### AI

- `POST /api/ai/rekomendasi`

Body:

```json
{
  "kebutuhan":"Camping bertiga selama dua malam dan kemungkinan hujan.",
  "jumlah_orang":3,
  "tanggal_ambil":"2026-12-22",
  "tanggal_kembali":"2026-12-24"
}
```

AI hanya mengembalikan rekomendasi yang sudah divalidasi terhadap inventaris dan stok. Jika konfigurasi atau layanan AI gagal, response berstatus `503`.

## Status HTTP

- `200` sukses
- `201` data dibuat
- `400` JSON tidak valid
- `401` belum login
- `404` endpoint/data tidak ditemukan
- `409` konflik penghapusan
- `422` validasi input
- `500` kesalahan internal
- `503` layanan AI/database tidak tersedia
