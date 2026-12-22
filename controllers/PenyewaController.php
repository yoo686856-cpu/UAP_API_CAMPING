<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Penyewa.php';

final class PenyewaController
{
    public function __construct(private PDO $db) {}

    public function validate(array $input): array
    {
        $nama = trim((string) ($input['nama'] ?? ''));
        $phone = preg_replace('/[^0-9]/', '', (string) ($input['nomor_hp'] ?? ''));
        if ($nama === '' || !validate_phone($phone)) {
            throw new InvalidArgumentException('Nama dan nomor HP harus valid.');
        }
        return ['nama' => $nama, 'nomor_hp' => $phone];
    }

    public function create(array $input): int
    {
        return (new Penyewa($this->db))->create($this->validate($input));
    }

    public function update(int $id, array $input): bool
    {
        return (new Penyewa($this->db))->update($id, $this->validate($input));
    }
}
