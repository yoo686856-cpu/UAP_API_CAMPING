<?php
declare(strict_types=1);

final class Penyewaan
{
    public function __construct(private PDO $db) {}

    public function all(): array
    {
        return $this->db->query(
            'SELECT p.*, s.nama AS nama_penyewa, s.nomor_hp
             FROM penyewaan p JOIN penyewa s ON s.id=p.penyewa_id
             ORDER BY p.created_at DESC'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, s.nama AS nama_penyewa, s.nomor_hp
             FROM penyewaan p JOIN penyewa s ON s.id=p.penyewa_id WHERE p.id=:id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $details = $this->db->prepare(
            'SELECT d.id, d.alat_id, d.jumlah, a.nama_alat, a.jenis
             FROM detail_penyewaan d JOIN alat a ON a.id=d.alat_id
             WHERE d.penyewaan_id=:id ORDER BY d.id'
        );
        $details->execute(['id' => $id]);
        $row['detail'] = $details->fetchAll();
        return $row;
    }

    public function active(): array
    {
        $stmt = $this->db->prepare(
            "SELECT p.*, s.nama AS nama_penyewa, s.nomor_hp,
                    CASE WHEN p.tanggal_kembali < :today THEN 1 ELSE 0 END AS terlambat
             FROM penyewaan p JOIN penyewa s ON s.id=p.penyewa_id
             WHERE p.status IN ('Dipesan','Diambil')
             ORDER BY (p.tanggal_kembali < :today_order) DESC,
                      p.tanggal_kembali ASC, p.id ASC"
        );
        $stmt->execute(['today' => today_jakarta(), 'today_order' => today_jakarta()]);
        return $stmt->fetchAll();
    }

    public function overdue(): array
    {
        $stmt = $this->db->prepare(
            "SELECT p.*, s.nama AS nama_penyewa, s.nomor_hp
             FROM penyewaan p JOIN penyewa s ON s.id=p.penyewa_id
             WHERE p.status IN ('Dipesan','Diambil') AND p.tanggal_kembali < :today
             ORDER BY p.tanggal_kembali ASC"
        );
        $stmt->execute(['today' => today_jakarta()]);
        return $stmt->fetchAll();
    }

    public function insert(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO penyewaan (kode_transaksi, penyewa_id, tanggal_ambil, tanggal_kembali, status)
             VALUES (:kode_transaksi,:penyewa_id,:tanggal_ambil,:tanggal_kembali,:status)'
        );
        $stmt->execute($data);
        return (int) $this->db->lastInsertId();
    }

    public function insertDetail(int $penyewaanId, int $alatId, int $jumlah): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO detail_penyewaan (penyewaan_id, alat_id, jumlah) VALUES (:penyewaan_id,:alat_id,:jumlah)'
        );
        $stmt->execute(['penyewaan_id' => $penyewaanId, 'alat_id' => $alatId, 'jumlah' => $jumlah]);
    }

    public function updateData(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE penyewaan SET penyewa_id=:penyewa_id, tanggal_ambil=:tanggal_ambil, tanggal_kembali=:tanggal_kembali WHERE id=:id'
        );
        return $stmt->execute([...$data, 'id' => $id]);
    }

    public function deleteDetails(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM detail_penyewaan WHERE penyewaan_id=:id');
        $stmt->execute(['id' => $id]);
    }

    public function setStatus(int $id, string $status): bool
    {
        $stmt = $this->db->prepare('UPDATE penyewaan SET status=:status WHERE id=:id');
        return $stmt->execute(['status' => $status, 'id' => $id]);
    }
}
