<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Penyewa.php';

final class RiwayatController
{
    public function __construct(private PDO $db) {}

    public function get(string $phone): array
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        $history = (new Penyewa($this->db))->history($phone);
        if (!$history) {
            return [];
        }
        $rows = $history['rows'];
        $transactions = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $transactions[$id] ??= [
                'id' => $id,
                'kode_transaksi' => $row['kode_transaksi'],
                'tanggal_ambil' => $row['tanggal_ambil'],
                'tanggal_kembali' => $row['tanggal_kembali'],
                'status' => $row['status'],
                'alat' => [],
            ];
            $transactions[$id]['alat'][] = [
                'nama_alat' => $row['nama_alat'],
                'jumlah' => (int) $row['jumlah'],
            ];
        }
        $data = array_values($transactions);
        return [
            'penyewa' => $history['penyewa'],
            'transaksi' => $data,
            'total_penyewaan' => count($data),
            'total_batal' => count(array_filter($data, fn($t) => $t['status'] === 'Batal')),
            'total_terlambat' => count(array_filter(
                $data,
                fn($t) => in_array($t['status'], ['Dipesan', 'Diambil'], true)
                    && $t['tanggal_kembali'] < today_jakarta()
            )),
        ];
    }
}
