<?php
declare(strict_types=1);

require_once __DIR__ . '/../services/AIService.php';
require_once __DIR__ . '/../services/StokService.php';

final class AIController
{
    public function __construct(private PDO $db) {}

    public function recommend(array $input): array
    {
        $kebutuhan = trim((string) ($input['kebutuhan'] ?? ''));
        $jumlahInput = $input['jumlah_orang'] ?? null;
        $jumlah = $jumlahInput === null || $jumlahInput === ''
            ? 1
            : filter_var($jumlahInput, FILTER_VALIDATE_INT);
        if ($jumlah === false && preg_match('/(\d+)\s*(?:orang|peserta)/iu', $kebutuhan, $match)) {
            $jumlah = (int) $match[1];
        }
        $ambil = (string) ($input['tanggal_ambil'] ?? '');
        $kembali = (string) ($input['tanggal_kembali'] ?? '');
        if ($kebutuhan === '' || $jumlah === false || $jumlah <= 0
            || !$this->validDate($ambil) || !$this->validDate($kembali) || $ambil > $kembali) {
            throw new InvalidArgumentException('Kebutuhan, jumlah orang, dan tanggal harus valid.');
        }
        $inventory = (new StokService($this->db))->availabilityForRange($ambil, $kembali);
        return (new AIService())->recommend([
            'kebutuhan' => $kebutuhan,
            'jumlah_orang' => $jumlah,
            'tanggal_ambil' => $ambil,
            'tanggal_kembali' => $kembali,
        ], $inventory);
    }

    private function validDate(string $date): bool
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }
}
