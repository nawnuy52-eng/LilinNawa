<?php
/**
 * Koneksi Database MySQL & Base URL — LilinNawa Digital Invitation (PHP Native + XAMPP)
 * Mendukung XAMPP / Laragon / cPanel / MySQL 8+ & MariaDB 10.4+
 *
 * Impor database lengkap dari: migrations/lilinawa_xampp_php.sql
 */

date_default_timezone_set('Asia/Jakarta');

if (!defined('LILINNAWA_ROOT')) {
    define('LILINNAWA_ROOT', dirname(__DIR__));
}

if (!defined('BASE_URL')) {
    $envBase = getenv('LILINNAWA_BASE_URL');
    if ($envBase !== false && $envBase !== '') {
        define('BASE_URL', rtrim($envBase, '/'));
    } else {
        $docRoot = str_replace('\\', '/', rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\'));
        $appRoot = str_replace('\\', '/', rtrim(LILINNAWA_ROOT, '/\\'));
        if ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) {
            $rel = substr($appRoot, strlen($docRoot));
            define('BASE_URL', rtrim($rel, '/'));
        } else {
            define('BASE_URL', '/LILINNAWA');
        }
    }
}

$db_host = getenv('DB_HOST') ?: '127.0.0.1';
$db_port = (int) (getenv('DB_PORT') ?: 3306);
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$db_name = getenv('DB_NAME') ?: 'lilinawa_db';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name, $db_port);
    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '+07:00'");
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    error_log('LilinNawa MySQLi connection error: ' . $e->getMessage());
    exit('Koneksi database gagal. Pastikan Apache & MySQL di XAMPP aktif, lalu impor file migrations/lilinawa_xampp_php.sql ke phpMyAdmin.');
}

try {
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $db_host, $db_port, $db_name);
    $pdo = new PDO($dsn, $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '+07:00'");
} catch (PDOException $e) {
    http_response_code(500);
    error_log('LilinNawa PDO connection error: ' . $e->getMessage());
    exit('Koneksi PDO gagal. Pastikan database lilinawa_db sudah dibuat di phpMyAdmin.');
}
