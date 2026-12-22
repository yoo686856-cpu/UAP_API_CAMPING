<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../controllers/AlatController.php';
require_once __DIR__ . '/../controllers/PenyewaController.php';
require_once __DIR__ . '/../controllers/PenyewaanController.php';
require_once __DIR__ . '/../controllers/RiwayatController.php';
require_once __DIR__ . '/../controllers/AIController.php';
require_once __DIR__ . '/../models/Alat.php';
require_once __DIR__ . '/../models/Penyewa.php';
require_once __DIR__ . '/../models/Penyewaan.php';
require_once __DIR__ . '/../services/StokService.php';

header('Content-Type: application/json; charset=utf-8');
AuthMiddleware::requireApi();

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$path = trim((string) ($_SERVER['PATH_INFO'] ?? ''), '/');
if ($path === '' && isset($_GET['path'])) {
    $path = trim((string) $_GET['path'], '/');
}
if ($path === '') {
    $uri = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '';
    $marker = '/api/';
    $pos = strpos($uri, $marker);
    if ($pos !== false) {
        $path = trim(substr($uri, $pos + strlen($marker)), '/');
    }
}
$segments = array_values(array_filter(explode('/', $path), fn($p) => $p !== ''));
$segments = array_map('rawurldecode', $segments);
$body = [];
if (in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
    $raw = file_get_contents('php://input');
    if ($raw !== '' && $raw !== false) {
        $body = json_decode($raw, true);
        if (!is_array($body)) {
            json_response(['success' => false, 'message' => 'JSON request tidak valid.', 'data' => null], 400);
        }
    }
}

try {
    $pdo = db();
    $resource = $segments[0] ?? '';
    $second = $segments[1] ?? '';
    $third = $segments[2] ?? '';

    if ($resource === 'alat' && $method === 'GET' && $second === 'ketersediaan') {
        $ambil = (string) ($_GET['tanggal_ambil'] ?? '');
        $kembali = (string) ($_GET['tanggal_kembali'] ?? '');
        if (!$ambil || !$kembali || $ambil > $kembali) {
            throw new InvalidArgumentException('Tanggal ketersediaan tidak valid.');
        }
        json_response(['success' => true, 'message' => 'Ketersediaan berhasil dihitung.', 'data' => (new StokService($pdo))->availabilityForRange($ambil, $kembali)]);
    }
    if ($resource === 'alat' && $method === 'GET' && $second === '') {
        json_response(['success' => true, 'message' => 'Data alat ditemukan.', 'data' => (new Alat($pdo))->all($_GET['q'] ?? null, $_GET['jenis'] ?? null)]);
    }
    if ($resource === 'alat' && $method === 'GET' && ctype_digit($second)) {
        $data = (new Alat($pdo))->find((int) $second);
        if (!$data) {
            json_response(['success' => false, 'message' => 'Alat tidak ditemukan.', 'data' => null], 404);
        }
        json_response(['success' => true, 'message' => 'Detail alat ditemukan.', 'data' => $data]);
    }
    if ($resource === 'alat' && $method === 'POST') {
        $id = (new AlatController($pdo))->create($body);
        json_response(['success' => true, 'message' => 'Data berhasil disimpan.', 'data' => ['id' => $id]], 201);
    }
    if ($resource === 'alat' && $method === 'PUT' && ctype_digit($second)) {
        (new AlatController($pdo))->update((int) $second, $body);
        json_response(['success' => true, 'message' => 'Data berhasil diperbarui.', 'data' => null]);
    }
    if ($resource === 'alat' && $method === 'DELETE' && ctype_digit($second)) {
        if (!(new AlatController($pdo))->delete((int) $second)) {
            json_response(['success' => false, 'message' => 'Alat tidak dapat dihapus karena memiliki riwayat.', 'data' => null], 409);
        }
        json_response(['success' => true, 'message' => 'Alat berhasil dihapus.', 'data' => null]);
    }

    if ($resource === 'penyewa' && $method === 'GET' && $second === '') {
        json_response(['success' => true, 'message' => 'Data penyewa ditemukan.', 'data' => (new Penyewa($pdo))->all($_GET['q'] ?? null)]);
    }
    if ($resource === 'penyewa' && $method === 'POST') {
        $id = (new PenyewaController($pdo))->create($body);
        json_response(['success' => true, 'message' => 'Data berhasil disimpan.', 'data' => ['id' => $id]], 201);
    }
    if ($resource === 'penyewa' && $method === 'PUT' && ctype_digit($second)) {
        (new PenyewaController($pdo))->update((int) $second, $body);
        json_response(['success' => true, 'message' => 'Data berhasil diperbarui.', 'data' => null]);
    }

    if ($resource === 'penyewaan' && $method === 'GET' && $second === 'terlambat') {
        json_response(['success' => true, 'message' => 'Daftar keterlambatan ditemukan.', 'data' => (new Penyewaan($pdo))->overdue()]);
    }
    if ($resource === 'penyewaan' && $method === 'GET' && $second === 'belum-kembali') {
        json_response(['success' => true, 'message' => 'Daftar alat belum kembali ditemukan.', 'data' => (new Penyewaan($pdo))->active()]);
    }
    if ($resource === 'penyewaan' && $method === 'GET' && $second === '') {
        json_response(['success' => true, 'message' => 'Data transaksi ditemukan.', 'data' => (new Penyewaan($pdo))->all()]);
    }
    if ($resource === 'penyewaan' && $method === 'GET' && ctype_digit($second)) {
        $data = (new Penyewaan($pdo))->find((int) $second);
        if (!$data) {
            json_response(['success' => false, 'message' => 'Transaksi tidak ditemukan.', 'data' => null], 404);
        }
        json_response(['success' => true, 'message' => 'Detail transaksi ditemukan.', 'data' => $data]);
    }
    if ($resource === 'penyewaan' && $method === 'POST') {
        $id = (new PenyewaanController($pdo))->create($body);
        json_response(['success' => true, 'message' => 'Transaksi berhasil disimpan.', 'data' => ['id' => $id]], 201);
    }
    if ($resource === 'penyewaan' && $method === 'PUT' && ctype_digit($second) && $third === '') {
        (new PenyewaanController($pdo))->update((int) $second, $body);
        json_response(['success' => true, 'message' => 'Transaksi berhasil diperbarui.', 'data' => null]);
    }
    if ($resource === 'penyewaan' && $method === 'PUT' && ctype_digit($second) && $third === 'status') {
        (new PenyewaanController($pdo))->changeStatus((int) $second, (string) ($body['status'] ?? ''));
        json_response(['success' => true, 'message' => 'Status berhasil diperbarui.', 'data' => null]);
    }

    if ($resource === 'riwayat' && $method === 'GET' && $second !== '') {
        $data = (new RiwayatController($pdo))->get($second);
        if (!$data) {
            json_response(['success' => false, 'message' => 'Riwayat tidak ditemukan.', 'data' => null], 404);
        }
        json_response(['success' => true, 'message' => 'Riwayat ditemukan.', 'data' => $data]);
    }
    if ($resource === 'ai' && $second === 'rekomendasi' && $method === 'POST') {
        $data = (new AIController($pdo))->recommend($body);
        json_response(['success' => true, 'message' => 'Rekomendasi berhasil divalidasi.', 'data' => $data]);
    }

    json_response(['success' => false, 'message' => 'Endpoint tidak ditemukan.', 'data' => null], 404);
} catch (InvalidArgumentException $e) {
    json_response(['success' => false, 'message' => $e->getMessage(), 'data' => null], 422);
} catch (RuntimeException $e) {
    error_log($e->getMessage());
    json_response(['success' => false, 'message' => 'Layanan tidak tersedia.', 'data' => null], 503);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['success' => false, 'message' => 'Permintaan gagal diproses.', 'data' => null], 500);
}
