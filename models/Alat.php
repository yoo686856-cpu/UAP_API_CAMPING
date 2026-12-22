<?php
declare(strict_types=1);

final class Alat
{
    public function __construct(private PDO $db) {}

    public function all(?string $search = null, ?string $jenis = null): array
    {
        $sql = 'SELECT id, nama_alat, jenis, stok, kapasitas, keterangan FROM alat WHERE 1=1';
        $params = [];
        if ($search !== null && $search !== '') {
            $sql .= ' AND nama_alat LIKE :search';
            $params['search'] = '%' . $search . '%';
        }
        if ($jenis !== null && $jenis !== '') {
            $sql .= ' AND jenis = :jenis';
            $params['jenis'] = $jenis;
        }
        $sql .= ' ORDER BY nama_alat';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM alat WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function jenis(): array
    {
        return $this->db->query('SELECT DISTINCT jenis FROM alat ORDER BY jenis')->fetchAll(PDO::FETCH_COLUMN);
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO alat (nama_alat, jenis, stok, kapasitas, keterangan) VALUES (:nama_alat,:jenis,:stok,:kapasitas,:keterangan)'
        );
        $stmt->execute($data);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE alat SET nama_alat=:nama_alat, jenis=:jenis, stok=:stok, kapasitas=:kapasitas, keterangan=:keterangan WHERE id=:id'
        );
        return $stmt->execute([...$data, 'id' => $id]);
    }

    public function delete(int $id): bool
    {
        $check = $this->db->prepare('SELECT 1 FROM detail_penyewaan WHERE alat_id = :id LIMIT 1');
        $check->execute(['id' => $id]);
        if ($check->fetch()) {
            return false;
        }
        $stmt = $this->db->prepare('DELETE FROM alat WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() === 1;
    }
}
