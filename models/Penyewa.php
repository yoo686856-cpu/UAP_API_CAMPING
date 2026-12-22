<?php
declare(strict_types=1);

final class Penyewa
{
    public function __construct(private PDO $db) {}

    public function all(?string $search = null): array
    {
        $sql = 'SELECT id, nama, nomor_hp FROM penyewa';
        $params = [];
        if ($search !== null && $search !== '') {
            $sql .= ' WHERE nama LIKE :search OR nomor_hp LIKE :phone';
            $params = ['search' => '%' . $search . '%', 'phone' => '%' . $search . '%'];
        }
        $sql .= ' ORDER BY nama';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM penyewa WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByPhone(string $phone): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM penyewa WHERE nomor_hp = :phone LIMIT 1');
        $stmt->execute(['phone' => $phone]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare('INSERT INTO penyewa (nama, nomor_hp) VALUES (:nama,:nomor_hp)');
        $stmt->execute($data);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare('UPDATE penyewa SET nama=:nama, nomor_hp=:nomor_hp WHERE id=:id');
        return $stmt->execute([...$data, 'id' => $id]);
    }

    public function history(string $phone): array
    {
        $penyewa = $this->findByPhone($phone);
        if (!$penyewa) {
            return [];
        }
        $stmt = $this->db->prepare(
            'SELECT p.id, p.kode_transaksi, p.tanggal_ambil, p.tanggal_kembali, p.status,
                    a.nama_alat, d.jumlah
             FROM penyewaan p
             JOIN detail_penyewaan d ON d.penyewaan_id=p.id
             JOIN alat a ON a.id=d.alat_id
             WHERE p.penyewa_id=:id
             ORDER BY p.created_at DESC, p.id DESC'
        );
        $stmt->execute(['id' => $penyewa['id']]);
        return ['penyewa' => $penyewa, 'rows' => $stmt->fetchAll()];
    }
}
