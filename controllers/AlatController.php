<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Alat.php';

final class AlatController
{
    public function __construct(private PDO $db) {}

    public function validate(array $input): array
    {
        $nama = trim((string) ($input['nama_alat'] ?? ''));
        $jenis = trim((string) ($input['jenis'] ?? ''));
        $stok = filter_var($input['stok'] ?? null, FILTER_VALIDATE_INT);
        if ($nama === '' || $jenis === '' || $stok === false || $stok < 0) {
            throw new InvalidArgumentException('Nama, jenis, dan stok wajib diisi dengan benar.');
        }
        return [
            'nama_alat' => $nama,
            'jenis' => $jenis,
            'stok' => $stok,
            'kapasitas' => trim((string) ($input['kapasitas'] ?? '')) ?: null,
            'keterangan' => trim((string) ($input['keterangan'] ?? '')) ?: null,
        ];
    }

    public function create(array $input): int
    {
        return (new Alat($this->db))->create($this->validate($input));
    }

    public function update(int $id, array $input): bool
    {
        return (new Alat($this->db))->update($id, $this->validate($input));
    }

    public function delete(int $id): bool
    {
        return (new Alat($this->db))->delete($id);
    }
}
