<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../services/StokService.php';

$pdo = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec(
    'CREATE TABLE alat (id INTEGER PRIMARY KEY, nama_alat TEXT, jenis TEXT, stok INTEGER, kapasitas TEXT);
     CREATE TABLE penyewaan (id INTEGER PRIMARY KEY, tanggal_ambil TEXT, tanggal_kembali TEXT, status TEXT);
     CREATE TABLE detail_penyewaan (id INTEGER PRIMARY KEY, penyewaan_id INTEGER, alat_id INTEGER, jumlah INTEGER);
     INSERT INTO alat (id,nama_alat,jenis,stok) VALUES (1,"Tenda","shelter",5);
     INSERT INTO penyewaan (id,tanggal_ambil,tanggal_kembali,status) VALUES
       (1,"2026-12-22","2026-12-24","Dipesan"),
       (2,"2026-12-22","2026-12-24","Diambil"),
       (3,"2026-12-22","2026-12-24","Batal");
     INSERT INTO detail_penyewaan (penyewaan_id,alat_id,jumlah) VALUES (1,1,3),(2,1,2),(3,1,5);'
);

$service = new StokService($pdo);
$assert = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};
$assert($service->availability(1, '2026-12-22', '2026-12-24') === 0, 'Overlap Dipesan/Diambil harus mengunci stok.');
$assert($service->availability(1, '2026-12-25', '2026-12-26') === 5, 'Tanggal tidak bertumpang tindih harus tersedia penuh.');
$assert($service->availability(1, '2026-12-21', '2026-12-22') === 0, 'Tanggal akhir termasuk dalam rentang overlap.');
$pdo->exec("UPDATE penyewaan SET status='Batal' WHERE id=2");
$assert($service->availability(1, '2026-12-22', '2026-12-24') === 2, 'Status Batal harus membebaskan stok.');
echo "stock_test: PASS\n";
