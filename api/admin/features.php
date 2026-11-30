<?php
/**
 * Master Features JSON API — Admin LilinNawa (PHP Native + MySQL)
 * Supports GET (list) and POST (create/update/toggle/delete) with CSRF & Admin auth.
 */
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Akses ditolak. Silakan login sebagai Admin.']);
    exit;
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($method === 'GET') {
    $features = $pdo->query('SELECT id, name, is_active FROM features ORDER BY id ASC')->fetchAll();
    echo json_encode(['ok' => true, 'features' => $features]);
    exit;
}

if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Metode tidak didukung.']);
    exit;
}

if (!verify_csrf_token()) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Token keamanan (CSRF) tidak valid. Muat ulang halaman.']);
    exit;
}

$raw = file_get_contents('php://input');
$body = json_decode((string)$raw, true);
if (!is_array($body)) {
    $body = $_POST;
}

$action = trim((string)($body['action'] ?? 'create'));

try {
    if ($action === 'create') {
        $name = trim((string)($body['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 80) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Nama fitur wajib diisi (maksimal 80 karakter).']);
            exit;
        }
        $chk = $pdo->prepare('SELECT id, name, is_active FROM features WHERE LOWER(name) = LOWER(?) LIMIT 1');
        $chk->execute([$name]);
        $existing = $chk->fetch();
        if ($existing) {
            if ((int)$existing['is_active'] === 0) {
                $pdo->prepare('UPDATE features SET is_active = 1 WHERE id = ?')->execute([(int)$existing['id']]);
                $existing['is_active'] = 1;
            }
            echo json_encode(['ok' => true, 'feature' => $existing, 'existing' => true]);
            exit;
        }
        $ins = $pdo->prepare('INSERT INTO features (name, is_active, created_at) VALUES (?, 1, NOW())');
        $ins->execute([$name]);
        $newId = (int)$pdo->lastInsertId();
        echo json_encode([
            'ok' => true,
            'feature' => ['id' => $newId, 'name' => $name, 'is_active' => 1],
        ]);
        exit;
    }

    if ($action === 'update') {
        $fid = (int)($body['id'] ?? 0);
        $name = trim((string)($body['name'] ?? ''));
        if ($fid <= 0 || $name === '' || mb_strlen($name) > 80) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Data fitur tidak valid.']);
            exit;
        }
        $pdo->prepare('UPDATE features SET name = ? WHERE id = ?')->execute([$name, $fid]);
        $tids = $pdo->prepare('SELECT template_id FROM template_features WHERE feature_id = ?');
        $tids->execute([$fid]);
        foreach ($tids->fetchAll(PDO::FETCH_COLUMN) as $tid) {
            sync_template_feature_summary((int)$tid);
        }
        echo json_encode(['ok' => true, 'feature' => ['id' => $fid, 'name' => $name]]);
        exit;
    }

    if ($action === 'toggle') {
        $fid = (int)($body['id'] ?? 0);
        if ($fid <= 0) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'ID fitur tidak valid.']);
            exit;
        }
        $pdo->prepare('UPDATE features SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?')->execute([$fid]);
        $tids = $pdo->prepare('SELECT template_id FROM template_features WHERE feature_id = ?');
        $tids->execute([$fid]);
        foreach ($tids->fetchAll(PDO::FETCH_COLUMN) as $tid) {
            sync_template_feature_summary((int)$tid);
        }
        $row = $pdo->prepare('SELECT id, name, is_active FROM features WHERE id = ?');
        $row->execute([$fid]);
        echo json_encode(['ok' => true, 'feature' => $row->fetch()]);
        exit;
    }

    if ($action === 'delete') {
        $fid = (int)($body['id'] ?? 0);
        if ($fid <= 0) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'ID fitur tidak valid.']);
            exit;
        }
        $tids = $pdo->prepare('SELECT template_id FROM template_features WHERE feature_id = ?');
        $tids->execute([$fid]);
        $affected = $tids->fetchAll(PDO::FETCH_COLUMN);

        $pdo->prepare('DELETE FROM template_features WHERE feature_id = ?')->execute([$fid]);
        $pdo->prepare('DELETE FROM features WHERE id = ?')->execute([$fid]);
        foreach ($affected as $tid) {
            sync_template_feature_summary((int)$tid);
        }
        echo json_encode(['ok' => true, 'deleted_id' => $fid]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Aksi tidak dikenali.']);
} catch (Throwable $ex) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Kesalahan server saat memproses fitur.']);
}
