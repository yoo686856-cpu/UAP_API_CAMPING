<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Penyewaan.php';

final class StokService
{
    public function __construct(private PDO $db) {}

    public function availability(int $alatId, string $tanggalAmbil, string $tanggalKembali): int
    {
        return $this->availabilityExcluding($alatId, $tanggalAmbil, $tanggalKembali, null);
    }

    public function availabilityExcluding(int $alatId, string $tanggalAmbil, string $tanggalKembali, ?int $excludeId): int
    {
        $stock = $this->db->prepare('SELECT stok FROM alat WHERE id=:id');
        $stock->execute(['id' => $alatId]);
        $total = (int) ($stock->fetchColumn() ?: 0);
        $excludeSql = $excludeId === null ? '' : ' AND p.id <> :exclude_id';
        $used = $this->db->prepare(
            "SELECT COALESCE(SUM(d.jumlah),0)
             FROM detail_penyewaan d
             JOIN penyewaan p ON p.id=d.penyewaan_id
             WHERE d.alat_id=:alat_id
               AND p.status IN ('Dipesan','Diambil')
               AND p.tanggal_ambil <= :tanggal_kembali
               AND p.tanggal_kembali >= :tanggal_ambil"
             . $excludeSql
        );
        $params = [
            'alat_id' => $alatId,
            'tanggal_ambil' => $tanggalAmbil,
            'tanggal_kembali' => $tanggalKembali,
        ];
        if ($excludeId !== null) {
            $params['exclude_id'] = $excludeId;
        }
        $used->execute($params);
        return max(0, $total - (int) $used->fetchColumn());
    }

    public function availabilityForRange(string $tanggalAmbil, string $tanggalKembali): array
    {
        $rows = $this->db->query('SELECT id, nama_alat, jenis, stok, kapasitas FROM alat ORDER BY nama_alat')->fetchAll();
        foreach ($rows as &$row) {
            $row['tersedia'] = $this->availability((int) $row['id'], $tanggalAmbil, $tanggalKembali);
        }
        unset($row);
        return $rows;
    }

    public function createTransaction(array $data): int
    {
        $items = $data['items'];
        $ids = array_values(array_unique(array_column($items, 'alat_id')));
        if (!$ids) {
            throw new InvalidArgumentException('Minimal satu alat harus dipilih.');
        }

        sort($ids);

        $this->db->beginTransaction();
        try {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $lock = $this->db->prepare("SELECT id FROM alat WHERE id IN ({$placeholders}) ORDER BY id FOR UPDATE");
            $lock->execute($ids);
            if ($lock->rowCount() !== count($ids)) {
                throw new InvalidArgumentException('Salah satu alat tidak ditemukan.');
            }

            foreach ($items as $item) {
                $available = $this->availability((int) $item['alat_id'], $data['tanggal_ambil'], $data['tanggal_kembali']);
                if ((int) $item['jumlah'] > $available) {
                    throw new InvalidArgumentException('Stok alat tidak mencukupi pada tanggal tersebut.');
                }
            }

            $model = new Penyewaan($this->db);
            $id = $model->insert([
                'kode_transaksi' => transaction_code(),
                'penyewa_id' => $data['penyewa_id'],
                'tanggal_ambil' => $data['tanggal_ambil'],
                'tanggal_kembali' => $data['tanggal_kembali'],
                'status' => 'Dipesan',
            ]);
            foreach ($items as $item) {
                $model->insertDetail($id, (int) $item['alat_id'], (int) $item['jumlah']);
            }
            $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function updateTransaction(int $id, array $data): void
    {
        $items = $data['items'];
        $ids = array_values(array_unique(array_column($items, 'alat_id')));
        if (!$ids) {
            throw new InvalidArgumentException('Minimal satu alat harus dipilih.');
        }
        sort($ids);
        $this->db->beginTransaction();
        try {
            $statusStmt = $this->db->prepare('SELECT status FROM penyewaan WHERE id=:id FOR UPDATE');
            $statusStmt->execute(['id' => $id]);
            $status = $statusStmt->fetchColumn();
            if ($status === false) {
                throw new InvalidArgumentException('Transaksi tidak ditemukan.');
            }
            if ($status !== 'Dipesan') {
                throw new InvalidArgumentException('Transaksi hanya dapat diubah saat berstatus Dipesan.');
            }

            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $lock = $this->db->prepare("SELECT id FROM alat WHERE id IN ({$placeholders}) ORDER BY id FOR UPDATE");
            $lock->execute($ids);
            if ($lock->rowCount() !== count($ids)) {
                throw new InvalidArgumentException('Salah satu alat tidak ditemukan.');
            }
            foreach ($items as $item) {
                $available = $this->availabilityExcluding(
                    (int) $item['alat_id'],
                    $data['tanggal_ambil'],
                    $data['tanggal_kembali'],
                    $id
                );
                if ((int) $item['jumlah'] > $available) {
                    throw new InvalidArgumentException('Stok alat tidak mencukupi pada tanggal tersebut.');
                }
            }

            $model = new Penyewaan($this->db);
            $model->updateData($id, [
                'penyewa_id' => $data['penyewa_id'],
                'tanggal_ambil' => $data['tanggal_ambil'],
                'tanggal_kembali' => $data['tanggal_kembali'],
            ]);
            $model->deleteDetails($id);
            foreach ($items as $item) {
                $model->insertDetail($id, (int) $item['alat_id'], (int) $item['jumlah']);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function changeStatus(int $id, string $status): void
    {
        $allowed = [
            'Dipesan' => ['Diambil', 'Batal'],
            'Diambil' => ['Kembali', 'Batal'],
            'Kembali' => [],
            'Batal' => [],
        ];
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT status FROM penyewaan WHERE id=:id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $current = $stmt->fetchColumn();
            if ($current === false) {
                throw new InvalidArgumentException('Transaksi tidak ditemukan.');
            }
            if (!in_array($status, $allowed[(string) $current] ?? [], true)) {
                throw new InvalidArgumentException('Perubahan status tidak diperbolehkan.');
            }
            $detailStmt = $this->db->prepare('SELECT alat_id FROM detail_penyewaan WHERE penyewaan_id=:id');
            $detailStmt->execute(['id' => $id]);
            $ids = array_values(array_unique($detailStmt->fetchAll(PDO::FETCH_COLUMN)));
            if ($ids) {
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $lock = $this->db->prepare("SELECT id FROM alat WHERE id IN ({$placeholders}) ORDER BY id FOR UPDATE");
                $lock->execute($ids);
            }
            $model = new Penyewaan($this->db);
            $model->setStatus($id, $status);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
