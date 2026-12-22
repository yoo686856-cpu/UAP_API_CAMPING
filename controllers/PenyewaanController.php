<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Penyewaan.php';
require_once __DIR__ . '/../services/StokService.php';

final class PenyewaanController
{
    public function __construct(private PDO $db) {}

    public function create(array $input): int
    {
        $data = $this->validateInput($input);
        return (new StokService($this->db))->createTransaction($data);
    }

    public function update(int $id, array $input): void
    {
        $data = $this->validateInput($input);
        (new StokService($this->db))->updateTransaction($id, $data);
    }

    private function validateInput(array $input): array
    {
        $penyewaId = filter_var($input['penyewa_id'] ?? null, FILTER_VALIDATE_INT);
        $ambil = (string) ($input['tanggal_ambil'] ?? '');
        $kembali = (string) ($input['tanggal_kembali'] ?? '');
        $items = $input['items'] ?? [];
        if ($penyewaId === false || $penyewaId <= 0 || !$this->validDate($ambil) || !$this->validDate($kembali) || $ambil > $kembali) {
            throw new InvalidArgumentException('Data tanggal atau penyewa tidak valid.');
        }
        if (!is_array($items) || !$items) {
            throw new InvalidArgumentException('Minimal satu alat harus dipilih.');
        }
        $clean = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                throw new InvalidArgumentException('Alat dan jumlah harus valid.');
            }
            $alatId = filter_var($item['alat_id'] ?? null, FILTER_VALIDATE_INT);
            $jumlah = filter_var($item['jumlah'] ?? null, FILTER_VALIDATE_INT);
            if ($alatId === false || $alatId <= 0 || $jumlah === false || $jumlah <= 0) {
                throw new InvalidArgumentException('Alat dan jumlah harus valid.');
            }
            $key = (string) $alatId;
            $clean[$key] = [
                'alat_id' => $alatId,
                'jumlah' => ($clean[$key]['jumlah'] ?? 0) + $jumlah,
            ];
        }
        return [
            'penyewa_id' => $penyewaId,
            'tanggal_ambil' => $ambil,
            'tanggal_kembali' => $kembali,
            'items' => array_values($clean),
        ];
    }

    public function changeStatus(int $id, string $status): void
    {
        if (!in_array($status, ['Diambil', 'Kembali', 'Batal'], true)) {
            throw new InvalidArgumentException('Status tidak valid.');
        }
        (new StokService($this->db))->changeStatus($id, $status);
    }

    private function validDate(string $date): bool
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }
}
