<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/ai.php';

final class AIService
{
    public function recommend(array $payload, array $inventory): array
    {
        $config = ai_config();
        if (!$config['key'] || !$config['model']) {
            $this->log('Konfigurasi AI tidak lengkap.', [
                'key_present' => (bool) $config['key'],
                'model_present' => (bool) $config['model'],
            ]);
            throw new RuntimeException('Konfigurasi AI belum tersedia. Silakan pilih alat secara manual.');
        }
        if (!function_exists('curl_init')) {
            $this->log('Ekstensi PHP cURL tidak tersedia.');
            throw new RuntimeException('Ekstensi PHP cURL tidak tersedia.');
        }

        $system = 'Anda adalah asisten rekomendasi perlengkapan camping. '
            . 'Kembalikan hanya JSON valid dengan struktur: '
            . '{"ringkasan":"string","rekomendasi":[{"alat_id":integer,"nama_alat":"string","jumlah":integer,"alasan":"string"}],"catatan":"string"}. '
            . 'Setiap item rekomendasi wajib memiliki alat_id, nama_alat, jumlah, dan alasan. '
            . 'Gunakan hanya alat_id dan nama_alat yang diberikan. Jangan menyarankan jalur pendakian atau menilai keamanan.';
        $user = json_encode([
            'kebutuhan' => $payload['kebutuhan'],
            'jumlah_orang' => $payload['jumlah_orang'],
            'tanggal_ambil' => $payload['tanggal_ambil'],
            'tanggal_kembali' => $payload['tanggal_kembali'],
            'alat_tersedia' => $inventory,
        ], JSON_UNESCAPED_UNICODE);

        $request = json_encode([
            'model' => $config['model'],
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
            'temperature' => 0.2,
            'response_format' => ['type' => 'json_object'],
        ], JSON_UNESCAPED_UNICODE);
        if ($request === false) {
            $this->log('Gagal membuat JSON request.', ['json_error' => json_last_error_msg()]);
            throw new RuntimeException('Request AI tidak dapat dibuat.');
        }

        $ch = curl_init($config['url']);
        if ($ch === false) {
            $this->log('curl_init gagal.', ['url' => $config['url']]);
            throw new RuntimeException('AI Assistant tidak dapat dihubungi. Silakan pilih alat secara manual.');
        }
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $config['key'],
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => $request,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $config['timeout'],
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);
        $response = curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        if ($response === false) {
            $this->log('cURL gagal.', [
                'http_status' => $http,
                'curl_error' => $error,
            ]);
            throw new RuntimeException('AI Assistant tidak dapat dihubungi. Silakan pilih alat secara manual.');
        }
        if ($http < 200 || $http >= 300) {
            $this->log('API OmniRoute mengembalikan HTTP error.', [
                'http_status' => $http,
                'curl_error' => $error,
                'response' => substr($response, 0, 2000),
            ]);
            throw new RuntimeException('AI Assistant mengembalikan error. Silakan pilih alat secara manual.');
        }
        $body = json_decode($response, true);
        if (!is_array($body)) {
            $this->log('Gagal membaca JSON respons API.', [
                'http_status' => $http,
                'json_error' => json_last_error_msg(),
                'response' => substr($response, 0, 2000),
            ]);
            throw new RuntimeException('Respons AI tidak valid.');
        }
        $content = $body['choices'][0]['message']['content'] ?? null;
        if (!is_string($content)) {
            $this->log('Respons API tidak memiliki content string.', [
                'http_status' => $http,
                'response' => substr($response, 0, 2000),
            ]);
            throw new RuntimeException('Respons AI tidak valid.');
        }
        $content = trim($content);
        if (str_starts_with($content, '```')) {
            $content = preg_replace('/^```(?:json)?\s*/i', '', $content);
            $content = preg_replace('/\s*```$/', '', $content);
        }
        $result = json_decode($content, true);
        if (!is_array($result)) {
            $this->log('Gagal membaca JSON content AI.', [
                'http_status' => $http,
                'json_error' => json_last_error_msg(),
                'content' => substr($content, 0, 2000),
            ]);
            throw new RuntimeException('AI menghasilkan JSON tidak valid.');
        }
        return $this->validateResult($result, $inventory);
    }

    private function validateResult(array $result, array $inventory): array
    {
        if (!isset($result['ringkasan'], $result['rekomendasi'], $result['catatan']) || !is_array($result['rekomendasi'])) {
            throw new RuntimeException('Format rekomendasi AI tidak sesuai.');
        }
        $map = [];
        foreach ($inventory as $item) {
            $map[(int) $item['id']] = $item;
        }
        $validated = [];
        foreach ($result['rekomendasi'] as $item) {
            if (!is_array($item) || !isset($item['alat_id'], $item['jumlah'], $item['alasan'])) {
                throw new RuntimeException('Rekomendasi AI tidak lengkap.');
            }
            $id = (int) $item['alat_id'];
            $jumlah = filter_var($item['jumlah'], FILTER_VALIDATE_INT);
            if (!isset($map[$id]) || $jumlah === false || $jumlah <= 0 || $jumlah > (int) $map[$id]['tersedia']) {
                throw new RuntimeException('Rekomendasi AI berisi alat atau jumlah yang tidak valid.');
            }
            if ((string) ($item['nama_alat'] ?? '') !== (string) $map[$id]['nama_alat']) {
                throw new RuntimeException('Nama alat pada rekomendasi AI tidak sesuai.');
            }
            $validated[] = [
                'alat_id' => $id,
                'nama_alat' => $map[$id]['nama_alat'],
                'kategori' => (string) $map[$id]['jenis'],
                'jumlah' => $jumlah,
                'alasan' => (string) $item['alasan'],
                'tersedia' => (int) $map[$id]['tersedia'],
            ];
        }
        return [
            'ringkasan' => (string) $result['ringkasan'],
            'rekomendasi' => $validated,
            'catatan' => (string) $result['catatan'],
        ];
    }

    private function log(string $message, array $context = []): void
    {
        $details = $context ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
        error_log('AIService: ' . $message . $details);
    }
}
