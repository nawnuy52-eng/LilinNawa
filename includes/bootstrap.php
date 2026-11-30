<?php
/**
 * Core Bootstrap & Helper Library — LilinNawa Digital Invitation (PHP Native + MySQL)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 86400,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

require_once dirname(__DIR__) . '/config/koneksi.php';

function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function app_url(string $path = ''): string {
    if ($path === '') {
        return BASE_URL !== '' ? BASE_URL : '/';
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    $clean = '/' . ltrim($path, '/');
    return BASE_URL . $clean;
}

function redirect_to(string $path): void {
    header('Location: ' . app_url($path));
    exit;
}

function redirect(string $path): void {
    if (preg_match('#^https?://#i', $path)) {
        header('Location: ' . $path);
    } elseif (strpos($path, '/') === 0) {
        header('Location: ' . app_url($path));
    } else {
        header('Location: ' . $path);
    }
    exit;
}

function set_flash(string $type, string $message): void {
    $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array {
    if (empty($_SESSION['_flash']) || !is_array($_SESSION['_flash'])) {
        return null;
    }
    $flash = $_SESSION['_flash'];
    unset($_SESSION['_flash']);
    return $flash;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }
    return (string)$_SESSION['csrf_token'];
}

function generate_csrf_token(): string {
    return csrf_token();
}

function verify_csrf_token(): bool {
    $expected = (string)($_SESSION['csrf_token'] ?? '');
    $provided = (string)($_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if ($expected === '' || $provided === '') {
        return false;
    }
    return hash_equals($expected, $provided);
}

function require_csrf_or_die(): void {
    if (!verify_csrf_token()) {
        http_response_code(403);
        exit('Forbidden: Token keamanan (CSRF) tidak valid. Silakan muat ulang halaman dan coba lagi.');
    }
}

function hash_user_password(string $plain): string {
    return password_hash($plain, PASSWORD_BCRYPT, ['cost' => 10]);
}

function verify_user_password(string $plain, string $stored): bool {
    if ($stored === '') {
        return false;
    }
    if (password_verify($plain, $stored)) {
        return true;
    }
    if (preg_match('/^[a-f0-9]{32}$/i', $stored) && hash_equals(strtolower($stored), md5($plain))) {
        return true;
    }
    return false;
}

function normalize_phone_digits(?string $phone): string {
    $digits = preg_replace('/\D+/', '', (string)($phone ?? ''));
    return $digits ?: '';
}

function clean_digits(?string $value): string {
    return normalize_phone_digits($value);
}

function normalize_phone_room_id(?string $phone): string {
    $digits = normalize_phone_digits($phone);
    return 'room-' . ($digits !== '' ? $digits : 'guest');
}

function normalize_room_id(?string $phone): string {
    return normalize_phone_room_id($phone);
}

function format_wa_international(?string $phone): string {
    $digits = normalize_phone_digits($phone);
    if (strpos($digits, '0') === 0) {
        $digits = '62' . substr($digits, 1);
    } elseif ($digits !== '' && strpos($digits, '62') !== 0) {
        $digits = '62' . $digits;
    }
    return $digits;
}

function nl2br_safe(?string $text): string {
    return nl2br(e($text));
}

function whatsapp_link(?string $phone, string $text = ''): string {
    $digits = format_wa_international($phone);
    $url = 'https://wa.me/' . $digits;
    if ($text !== '') {
        $url .= '?text=' . rawurlencode($text);
    }
    return $url;
}

function safe_http_url(?string $raw): string {
    $trimmed = trim((string)($raw ?? ''));
    if ($trimmed === '') {
        return '';
    }
    if (strpos($trimmed, 'uploads/') === 0 || strpos($trimmed, 'assets/') === 0 || strpos($trimmed, 'PV/') === 0) {
        return app_url('/' . $trimmed);
    }
    if (strpos($trimmed, '/uploads/') === 0 || strpos($trimmed, '/assets/') === 0 || strpos($trimmed, '/PV/') === 0) {
        return app_url($trimmed);
    }
    $parsed = parse_url($trimmed);
    if ($parsed && isset($parsed['scheme']) && in_array(strtolower($parsed['scheme']), ['http', 'https'], true)) {
        return $trimmed;
    }
    return '';
}

function is_valid_http_url(?string $raw): bool {
    $trimmed = trim((string)($raw ?? ''));
    if ($trimmed === '') {
        return false;
    }
    $parsed = parse_url($trimmed);
    return $parsed !== false && isset($parsed['scheme'], $parsed['host'])
        && in_array(strtolower($parsed['scheme']), ['http', 'https'], true);
}

function resolve_template_image_url(?string $imagePath): string {
    $trimmed = trim((string)($imagePath ?? ''));
    if ($trimmed === '') {
        return 'https://images.unsplash.com/photo-1519225421980-715cb0215aed?w=600&auto=format&fit=crop&q=80';
    }
    if (preg_match('#^https?://#i', $trimmed)) {
        return $trimmed;
    }
    return app_url('/' . ltrim($trimmed, '/'));
}

function format_rupiah($value): string {
    $num = (int)round((float)($value ?? 0));
    return 'Rp ' . number_format($num, 0, ',', '.');
}

function format_date_long(?string $dateStr): string {
    if (!$dateStr) return '-';
    $ts = strtotime($dateStr);
    if (!$ts) return $dateStr;
    $months = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return date('d', $ts) . ' ' . $months[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

function format_date_short(?string $dateStr): string {
    if (!$dateStr) return '-';
    $ts = strtotime($dateStr);
    if (!$ts) return $dateStr;
    $months = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    return date('d', $ts) . ' ' . $months[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

function format_dmy(?string $dateStr): string {
    if (!$dateStr) return '-';
    $ts = strtotime($dateStr);
    return $ts ? date('d/m/Y', $ts) : $dateStr;
}

function format_time_hm(?string $dateStr): string {
    if (!$dateStr) return '';
    $ts = strtotime($dateStr);
    return $ts ? date('H:i', $ts) : '';
}

function require_customer(): array {
    global $pdo;
    if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'customer') {
        redirect_to('/Login/Login.php');
    }
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? AND role = ? LIMIT 1');
    $stmt->execute([(int)$_SESSION['user_id'], 'customer']);
    $user = $stmt->fetch();
    if (!$user) {
        session_destroy();
        redirect_to('/Login/Login.php');
    }
    $_SESSION['name'] = $user['name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['phone'] = $user['phone'];
    return $user;
}

function require_admin(): array {
    global $pdo;
    if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
        redirect_to('/Login/Login.php');
    }
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? AND role = ? LIMIT 1');
    $stmt->execute([(int)$_SESSION['user_id'], 'admin']);
    $user = $stmt->fetch();
    if (!$user) {
        session_destroy();
        redirect_to('/Login/Login.php');
    }
    $_SESSION['name'] = $user['name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['phone'] = $user['phone'];
    return $user;
}

function get_store_settings(): array {
    global $pdo;
    $row = $pdo->query('SELECT * FROM store_settings ORDER BY id ASC LIMIT 1')->fetch();
    if (!$row) {
        return [
            'id' => 1,
            'store_name' => 'LilinNawa Digital Invitation',
            'tagline' => 'Digital Wedding & Event Invitation',
            'phone_whatsapp' => '081252200386',
            'email_official' => 'admin@lilinawa.com',
            'address_studio' => 'Bandung, Jawa Barat',
            'instagram' => '@lilinawa.digital',
            'tiktok' => '@lilinawa.id',
            'bank_name' => 'BCA',
            'bank_account_no' => '8691522003',
            'bank_account_holder' => 'LilinNawa Digital Studio',
            'bank_mandiri_no' => '',
            'bank_bri_no' => '',
            'qris_image_url' => '',
            'qris_active' => 1,
            'operational_status' => 'buka',
            'operational_hours_weekday' => '09:00 - 21:00 WIB',
            'operational_hours_weekend' => '10:00 - 18:00 WIB',
            'est_process_time' => '1.4 Hari (24 - 48 Jam)',
            'announcement_message' => '',
        ];
    }
    return $row;
}

function get_custom_service_settings(): array {
    global $pdo;
    $row = $pdo->query('SELECT * FROM custom_service_settings ORDER BY id ASC LIMIT 1')->fetch();
    if (!$row) {
        return [
            'id' => 1,
            'is_open' => 1,
            'official_whatsapp' => '081252200386',
            'consultation_info' => 'Konsultasi dilakukan melalui WhatsApp resmi LilinNawa dan Chat Website (Inbox CS).',
            'estimated_work_time' => '3 - 5 Hari Kerja setelah pembayaran lunas diverifikasi',
            'revision_policy' => 'Kuota revisi disepakati tertulis di dalam Penawaran Harga resmi.',
            'payment_policy' => 'Full Payment (100%) setelah pelanggan menyetujui penawaran harga.',
            'refund_policy' => 'Refund 100% sebelum pengerjaan dimulai; evaluasi Admin jika pengerjaan sudah berjalan.',
            'additional_customer_info' => 'Estimasi biaya fitur bersifat gambaran awal. Harga final ditetapkan Admin setelah konsultasi.',
        ];
    }
    return $row;
}

function get_user_sidebar_counts(int $userId, string $phone): array {
    global $pdo;
    $roomId = normalize_phone_room_id($phone);
    $st1 = $pdo->prepare("SELECT COUNT(*) FROM inbox_messages WHERE room_id = ? AND sender_role = 'admin' AND is_read = 0");
    $st1->execute([$roomId]);
    $unreadChat = (int)$st1->fetchColumn();

    $st2 = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE recipient_role = 'customer' AND user_id = ? AND is_read = 0");
    $st2->execute([$userId]);
    $unreadNotif = (int)$st2->fetchColumn();

    return [
        'unread_user_chat' => $unreadChat,
        'unread_user_notifications' => $unreadNotif,
        'unread_chat' => $unreadChat,
        'unread_notif' => $unreadNotif,
    ];
}

function get_admin_sidebar_counts(): array {
    global $pdo;
    $newOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('pilih_template','konsultasi','data_terkirim') AND status != 'dibatalkan'")->fetchColumn();
    $pendingCustom = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE type = 'custom' AND status NOT IN ('selesai','dibatalkan')")->fetchColumn();
    $unrepliedReviews = (int)$pdo->query("SELECT COUNT(*) FROM reviews WHERE admin_reply IS NULL OR admin_reply = ''")->fetchColumn();
    $unreadChats = (int)$pdo->query("SELECT COUNT(*) FROM inbox_messages WHERE sender_role = 'customer' AND is_read = 0")->fetchColumn();
    $unreadNotif = (int)$pdo->query("SELECT COUNT(*) FROM notifications WHERE recipient_role = 'admin' AND is_read = 0")->fetchColumn();

    return [
        'new_orders_count' => $newOrders,
        'pending_custom_count' => $pendingCustom,
        'unreplied_reviews_count' => $unrepliedReviews,
        'unread_chats_count' => $unreadChats,
        'unread_admin_notifications' => $unreadNotif,
    ];
}

function create_notification(
    string $recipientRole,
    ?int $userId,
    string $type,
    string $title,
    string $message,
    string $targetUrl = '',
    ?int $orderId = null
): void {
    global $pdo;
    $validTypes = ['order', 'payment', 'refund', 'custom', 'chat', 'review', 'system'];
    if (!in_array($type, $validTypes, true)) {
        if (strpos($type, 'custom') !== false) $type = 'custom';
        elseif (strpos($type, 'pay') !== false) $type = 'payment';
        elseif (strpos($type, 'refund') !== false) $type = 'refund';
        elseif (strpos($type, 'chat') !== false) $type = 'chat';
        elseif (strpos($type, 'review') !== false) $type = 'review';
        elseif (strpos($type, 'order') !== false) $type = 'order';
        else $type = 'system';
    }
    $stmt = $pdo->prepare(
        'INSERT INTO notifications (recipient_role, user_id, order_id, type, title, message, target_url, is_read, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, 0, NOW())'
    );
    $stmt->execute([$recipientRole, $userId, $orderId, $type, $title, $message, $targetUrl]);
}

function generate_order_number(string $type = 'template'): string {
    global $pdo;
    $prefix = ($type === 'custom') ? '#LNC' : '#LN';
    for ($i = 0; $i < 20; $i++) {
        $num = $prefix . str_pad((string)random_int(100, 9999), 3, '0', STR_PAD_LEFT);
        $st = $pdo->prepare('SELECT id FROM orders WHERE order_number = ? LIMIT 1');
        $st->execute([$num]);
        if (!$st->fetch()) {
            return $num;
        }
    }
    return $prefix . time();
}

function generate_invoice_number($orderIdOrNumber): string {
    if (is_string($orderIdOrNumber) && !ctype_digit($orderIdOrNumber)) {
        $digits = normalize_phone_digits($orderIdOrNumber);
        return 'INV-' . ($digits !== '' ? $digits : date('YmdHis'));
    }
    return 'INV-' . str_pad((string)(int)$orderIdOrNumber, 3, '0', STR_PAD_LEFT) . '-' . date('ym');
}

function default_invitation_type_for_category(string $category): string {
    $map = [
        'Pernikahan' => 'Undangan Pernikahan',
        'Khitanan' => 'Undangan Khitanan',
        'Ulang Tahun' => 'Undangan Ulang Tahun',
        'Aqiqah' => 'Undangan Aqiqah',
        'Wisuda' => 'Undangan Wisuda',
        'Syukuran & Acara' => 'Undangan Syukuran & Acara',
    ];
    return $map[$category] ?? ('Undangan ' . $category);
}

function sync_template_feature_summary(int $templateId): void {
    global $pdo;
    $st = $pdo->prepare(
        'SELECT f.name FROM template_features tf
         JOIN features f ON f.id = tf.feature_id
         WHERE tf.template_id = ? AND f.is_active = 1
         ORDER BY f.id ASC'
    );
    $st->execute([$templateId]);
    $names = $st->fetchAll(PDO::FETCH_COLUMN);
    $summary = implode(' • ', $names);
    $upd = $pdo->prepare('UPDATE templates SET features = ? WHERE id = ?');
    $upd->execute([$summary, $templateId]);
}

function recalculate_template_rating($templateNameOrId): void {
    global $pdo;
    $templateName = '';
    if (is_int($templateNameOrId) || (is_string($templateNameOrId) && ctype_digit($templateNameOrId))) {
        $stTitle = $pdo->prepare('SELECT title FROM templates WHERE id = ? LIMIT 1');
        $stTitle->execute([(int)$templateNameOrId]);
        $templateName = (string)($stTitle->fetchColumn() ?: '');
    } else {
        $templateName = trim((string)$templateNameOrId);
    }
    if ($templateName === '') {
        return;
    }
    $st = $pdo->prepare('SELECT AVG(rating) FROM reviews WHERE template_name = ? AND is_published = 1');
    $st->execute([$templateName]);
    $avg = $st->fetchColumn();
    if ($avg !== false && $avg !== null) {
        $upd = $pdo->prepare('UPDATE templates SET rating = ? WHERE title = ?');
        $upd->execute([round((float)$avg, 2), $templateName]);
    }
}

function handle_secure_upload(array $file, string $subDir, string $prefix, array $allowedMimes, int $maxBytes = 5242880): array {
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'empty' => true, 'error' => 'Tidak ada file diunggah.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'empty' => false, 'error' => 'Upload gagal (kode error ' . $file['error'] . ').'];
    }
    if (($file['size'] ?? 0) > $maxBytes) {
        return ['ok' => false, 'empty' => false, 'error' => 'Ukuran file melebihi batas maksimal (' . round($maxBytes / 1048576, 1) . ' MB).'];
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$finfo->file($file['tmp_name']);
    if (!isset($allowedMimes[$mime])) {
        return ['ok' => false, 'empty' => false, 'error' => 'Format file tidak didukung (' . $mime . ').'];
    }
    $ext = $allowedMimes[$mime];
    $targetDir = LILINNAWA_ROOT . '/uploads/' . trim($subDir, '/');
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }
    $filename = $prefix . '_' . bin2hex(random_bytes(10)) . '.' . $ext;
    $dest = $targetDir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'empty' => false, 'error' => 'Gagal menyimpan file ke server.'];
    }
    $relUrl = 'uploads/' . trim($subDir, '/') . '/' . $filename;
    return [
        'ok' => true,
        'empty' => false,
        'rel_url' => $relUrl,
        'path' => $relUrl,
        'original_name' => basename((string)($file['name'] ?? $filename)),
    ];
}

function get_step_badge(string $status, int $stepIndex): array {
    if ($status === 'dibatalkan') {
        return ['label' => 'Dibatalkan', 'text' => 'Dibatalkan', 'bg' => '#FEE2E2', 'color' => '#991B1B', 'dot' => '#DC2626', 'style' => 'background:#FEE2E2;color:#991B1B;'];
    }
    if ($status === 'selesai' || $status === 'dikirim' || $stepIndex >= 5) {
        return ['label' => 'Selesai & Aktif', 'text' => 'Selesai', 'bg' => '#D1FAE5', 'color' => '#065F46', 'dot' => '#10B981', 'style' => 'background:#D1FAE5;color:#065F46;'];
    }
    if ($status === 'undangan_jadi' || $stepIndex === 4) {
        return ['label' => 'Undangan Jadi', 'text' => 'Undangan Jadi', 'bg' => '#DBEAFE', 'color' => '#1E40AF', 'dot' => '#3B82F6', 'style' => 'background:#DBEAFE;color:#1E40AF;'];
    }
    if ($status === 'diproses' || $stepIndex === 3) {
        return ['label' => 'Diproses', 'text' => 'Diproses', 'bg' => '#FEF3C7', 'color' => '#92400E', 'dot' => '#F59E0B', 'style' => 'background:#FEF3C7;color:#92400E;'];
    }
    if ($status === 'data_terkirim' || $stepIndex === 2) {
        return ['label' => 'Data Terkirim', 'text' => 'Data Terkirim', 'bg' => '#EDE9FE', 'color' => '#5B21B6', 'dot' => '#8B5CF6', 'style' => 'background:#EDE9FE;color:#5B21B6;'];
    }
    if ($status === 'konsultasi' || $stepIndex === 1) {
        return ['label' => 'Pembayaran / Konsultasi', 'text' => 'Konsultasi', 'bg' => '#FCE7F3', 'color' => '#9D174D', 'dot' => '#EC4899', 'style' => 'background:#FCE7F3;color:#9D174D;'];
    }
    return ['label' => 'Pilih Template', 'text' => 'Menunggu', 'bg' => '#F3F4F6', 'color' => '#374151', 'dot' => '#6B7280', 'style' => 'background:#F3F4F6;color:#374151;'];
}

function get_custom_step_badge(int $step, bool $isCancelled = false): array {
    if ($isCancelled) {
        return ['label' => 'Custom Dibatalkan', 'text' => 'Dibatalkan', 'bg' => '#FEE2E2', 'color' => '#991B1B', 'dot' => '#DC2626', 'style' => 'background:#FEE2E2;color:#991B1B;'];
    }
    $defs = get_custom_step_definitions();
    $title = $defs[$step]['short'] ?? ('Step ' . $step);
    $label = 'Step ' . $step . '/9: ' . $title;
    if ($step >= 9) {
        return ['label' => $label, 'text' => $label, 'bg' => '#D1FAE5', 'color' => '#065F46', 'dot' => '#10B981', 'style' => 'background:#D1FAE5;color:#065F46;'];
    }
    if ($step >= 6) {
        return ['label' => $label, 'text' => $label, 'bg' => '#DBEAFE', 'color' => '#1E40AF', 'dot' => '#3B82F6', 'style' => 'background:#DBEAFE;color:#1E40AF;'];
    }
    if ($step >= 4) {
        return ['label' => $label, 'text' => $label, 'bg' => '#FEF3C7', 'color' => '#92400E', 'dot' => '#F59E0B', 'style' => 'background:#FEF3C7;color:#92400E;'];
    }
    return ['label' => $label, 'text' => $label, 'bg' => '#FAF3DE', 'color' => '#701C2F', 'dot' => '#D4AF37', 'style' => 'background:#FAF3DE;color:#701C2F;border:1px solid #E5D7B7;'];
}

function compute_revenue_metrics(?string $fromDate = null, ?string $toDate = null): array {
    global $pdo;
    $where = "payment_status = 'lunas'";
    $params = [];
    if ($fromDate) {
        $where .= ' AND DATE(created_at) >= ?';
        $params[] = $fromDate;
    }
    if ($toDate) {
        $where .= ' AND DATE(created_at) <= ?';
        $params[] = $toDate;
    }
    $st = $pdo->prepare("SELECT * FROM orders WHERE $where");
    $st->execute($params);
    $paidOrders = $st->fetchAll();

    $gross = 0; $reg = 0; $cust = 0; $refunded = 0; $pendingRefund = 0; $refundedCount = 0;
    foreach ($paidOrders as $o) {
        $amt = (int)$o['total_price'];
        $gross += $amt;
        if ($o['type'] === 'custom') $cust += $amt;
        else $reg += $amt;

        $rs = $o['refund_status'] ?? 'none';
        $ra = (int)($o['refund_amount'] ?? 0);
        if ($rs === 'selesai') {
            $refunded += ($ra > 0 ? $ra : $amt);
            $refundedCount++;
        } elseif (in_array($rs, ['diajukan', 'evaluasi_admin', 'disetujui', 'diproses_transfer'], true)) {
            $pendingRefund += ($ra > 0 ? $ra : $amt);
        }
    }

    return [
        'grossPaidRevenue' => $gross,
        'regularPaidRevenue' => $reg,
        'customPaidRevenue' => $cust,
        'completedRefundAmount' => $refunded,
        'pendingRefundExposure' => $pendingRefund,
        'netRevenue' => max(0, $gross - $refunded),
        'paidOrdersCount' => count($paidOrders),
        'refundedOrdersCount' => $refundedCount,
    ];
}

function add_custom_status_log(int $orderId, int $step, string $statusLabel, string $actorRole, string $note): void {
    global $pdo;
    $st = $pdo->prepare(
        'INSERT INTO custom_status_logs (order_id, step, status_label, actor_role, note, created_at)
         VALUES (?, ?, ?, ?, ?, NOW())'
    );
    $st->execute([$orderId, $step, $statusLabel, $actorRole, $note]);
}

function get_custom_step_definitions(): array {
    return [
        1 => ['short' => 'Pesanan', 'title' => 'Pesanan Dibuat'],
        2 => ['short' => 'Konsultasi', 'title' => 'Konsultasi'],
        3 => ['short' => 'Penawaran', 'title' => 'Penawaran Harga'],
        4 => ['short' => 'Pembayaran', 'title' => 'Pembayaran Full (100%)'],
        5 => ['short' => 'Pengerjaan', 'title' => 'Pengerjaan'],
        6 => ['short' => 'Preview', 'title' => 'Preview Desain'],
        7 => ['short' => 'Revisi', 'title' => 'Revisi'],
        8 => ['short' => 'Finalisasi', 'title' => 'Finalisasi & Link'],
        9 => ['short' => 'Diserahkan', 'title' => 'Undangan Diserahkan'],
    ];
}

/**
 * Computes the complete 9-Step Custom Full Bespoke bundle with strict step locking.
 */
function build_custom_order_bundle($orderOrId): ?array {
    global $pdo;
    if (is_array($orderOrId)) {
        $order = $orderOrId;
        $orderId = (int)($order['id'] ?? 0);
    } else {
        $orderId = (int)$orderOrId;
        if ($orderId <= 0) {
            return null;
        }
        $stOrd = $pdo->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
        $stOrd->execute([$orderId]);
        $order = $stOrd->fetch();
        if (!$order) {
            return null;
        }
    }
    $st = $pdo->prepare('SELECT * FROM custom_order_details WHERE order_id = ? LIMIT 1');
    $st->execute([$orderId]);
    $detail = $st->fetch();
    if (!$detail) {
        return null;
    }

    $detail['event_extra'] = json_decode((string)($detail['event_extra_json'] ?? '{}'), true) ?: [];
    $detail['requested_features'] = json_decode((string)($detail['requested_features_json'] ?? '[]'), true) ?: [];
    $detail['step_timestamps'] = json_decode((string)($detail['step_timestamps_json'] ?? '{}'), true) ?: [];
    $detail['uploaded_reference_files'] = json_decode((string)($detail['uploaded_reference_files_json'] ?? '[]'), true) ?: [];
    $detail['approved_offer_snapshot'] = json_decode((string)($detail['approved_offer_snapshot_json'] ?? 'null'), true);

    $stForm = $pdo->prepare('SELECT * FROM custom_order_form_snapshots WHERE order_id = ? ORDER BY id ASC');
    $stForm->execute([$orderId]);
    $formRows = $stForm->fetchAll();
    foreach ($formRows as &$fr) {
        $fr['label'] = $fr['question_label'] ?? '';
        $fr['answer'] = $fr['answer_value'] ?? '';
    }
    unset($fr);
    $detail['form_snapshot'] = $formRows;

    $stFeat = $pdo->prepare('SELECT * FROM custom_order_feature_snapshots WHERE order_id = ? ORDER BY id ASC');
    $stFeat->execute([$orderId]);
    $featRows = $stFeat->fetchAll();
    foreach ($featRows as &$ftr) {
        $ftr['name'] = $ftr['feature_name'] ?? '';
    }
    unset($ftr);
    $detail['features_snapshot'] = $featRows;

    $stOff = $pdo->prepare('SELECT * FROM custom_offers WHERE order_id = ? ORDER BY version DESC, id DESC');
    $stOff->execute([$orderId]);
    $offers = $stOff->fetchAll();
    $latestOffer = $offers[0] ?? null;
    $approvedOffer = null;
    foreach ($offers as $off) {
        if ($off['status'] === 'disetujui') {
            $approvedOffer = $off;
            break;
        }
    }

    $stPv = $pdo->prepare('SELECT * FROM custom_previews WHERE order_id = ? ORDER BY version DESC, id DESC');
    $stPv->execute([$orderId]);
    $previews = $stPv->fetchAll();
    $latestPreview = $previews[0] ?? null;

    $stRev = $pdo->prepare('SELECT * FROM custom_revisions WHERE order_id = ? ORDER BY revision_number DESC, id DESC');
    $stRev->execute([$orderId]);
    $revisions = $stRev->fetchAll();

    $stLog = $pdo->prepare('SELECT * FROM custom_status_logs WHERE order_id = ? ORDER BY id DESC');
    $stLog->execute([$orderId]);
    $logs = $stLog->fetchAll();

    $stRef = $pdo->prepare('SELECT * FROM custom_refund_requests WHERE order_id = ? ORDER BY id DESC LIMIT 1');
    $stRef->execute([$orderId]);
    $customRefund = $stRef->fetch() ?: null;

    $isCancelled = ($order['status'] === 'dibatalkan');
    $curStep = (int)$detail['custom_step'];
    $consultDone = ($detail['consultation_status'] === 'konsultasi_selesai');
    $offerApproved = ($approvedOffer !== null);
    $payVerified = ($detail['custom_payment_status'] === 'lunas');
    $workStarted = !empty($detail['work_started_at']);
    $hasPreview = count($previews) > 0;
    $designApproved = !empty($detail['design_approved_at']);
    $hasFinalLink = trim((string)($detail['final_link'] ?? '')) !== '';
    $handedOver = !empty($detail['handed_over_at']) || $curStep >= 9;

    $usedRevisions = count($revisions);
    $maxRevisions = (int)($approvedOffer['max_revisions'] ?? ($latestOffer['max_revisions'] ?? 2));
    $remainingRevisions = max(0, $maxRevisions - $usedRevisions);
    $hasOpenRevision = false;
    foreach ($revisions as $rev) {
        if ($rev['status'] !== 'selesai') {
            $hasOpenRevision = true;
            break;
        }
    }

    // Strict 9-step locking logic (matches Preview Admin & User 1:1)
    $stepStates = [];
    for ($s = 1; $s <= 9; $s++) {
        $stepStates[$s] = [
            'step' => $s,
            'status' => 'waiting',
            'locked' => true,
            'canAdminAct' => false,
            'badgeLabel' => 'Menunggu',
            'lockReason' => 'Menunggu tahap sebelumnya selesai.',
        ];
    }

    if ($isCancelled) {
        for ($s = 1; $s <= 9; $s++) {
            $stepStates[$s]['status'] = ($s === 1) ? 'completed' : 'cancelled';
            $stepStates[$s]['locked'] = true;
            $stepStates[$s]['canAdminAct'] = false;
            $stepStates[$s]['badgeLabel'] = ($s === 1) ? 'Selesai' : 'Dibatalkan';
            $stepStates[$s]['lockReason'] = 'Pesanan dibatalkan.';
        }
    } else {
        // Step 1
        $stepStates[1] = ['step'=>1,'status'=>'completed','locked'=>true,'canAdminAct'=>false,'badgeLabel'=>'Selesai','lockReason'=>'Pesanan telah tercatat.'];
        // Step 2: Konsultasi
        if ($consultDone) {
            $stepStates[2] = ['step'=>2,'status'=>'completed','locked'=>true,'canAdminAct'=>false,'badgeLabel'=>'Selesai','lockReason'=>'Konsultasi sudah selesai & terkunci.'];
        } else {
            $stepStates[2] = ['step'=>2,'status'=>'active','locked'=>false,'canAdminAct'=>true,'badgeLabel'=>'Aktif','lockReason'=>''];
        }
        // Step 3: Penawaran Harga
        if ($offerApproved) {
            $stepStates[3] = ['step'=>3,'status'=>'completed','locked'=>true,'canAdminAct'=>false,'badgeLabel'=>'Disetujui','lockReason'=>'Penawaran telah disetujui pelanggan & terkunci.'];
        } elseif ($consultDone) {
            $waitingCust = ($latestOffer && $latestOffer['status'] === 'dikirim');
            $stepStates[3] = [
                'step'=>3,
                'status'=> $waitingCust ? 'waiting_customer' : 'active',
                'locked'=> $waitingCust,
                'canAdminAct'=> !$waitingCust,
                'badgeLabel'=> $waitingCust ? 'Menunggu Pelanggan' : 'Aktif',
                'lockReason'=> $waitingCust ? 'Menunggu keputusan pelanggan atas penawaran v'.$latestOffer['version'].'.' : '',
            ];
        }
        // Step 4: Pembayaran Full (100%)
        if ($payVerified) {
            $stepStates[4] = ['step'=>4,'status'=>'completed','locked'=>true,'canAdminAct'=>false,'badgeLabel'=>'Lunas','lockReason'=>'Pembayaran sudah lunas & terverifikasi.'];
        } elseif ($offerApproved) {
            $waitingVerify = ($detail['custom_payment_status'] === 'menunggu_verifikasi');
            $stepStates[4] = [
                'step'=>4,
                'status'=> $waitingVerify ? 'active' : 'waiting_customer',
                'locked'=> !$waitingVerify,
                'canAdminAct'=> $waitingVerify,
                'badgeLabel'=> $waitingVerify ? 'Verifikasi Admin' : 'Menunggu Bayar',
                'lockReason'=> $waitingVerify ? '' : 'Menunggu pelanggan mengirim konfirmasi pembayaran.',
            ];
        }
        // Step 5: Pengerjaan
        if ($hasPreview || $designApproved || $hasFinalLink || $handedOver) {
            $stepStates[5] = ['step'=>5,'status'=>'completed','locked'=>true,'canAdminAct'=>false,'badgeLabel'=>'Selesai','lockReason'=>'Tahap mulai pengerjaan sudah selesai.'];
        } elseif ($workStarted) {
            $stepStates[5] = ['step'=>5,'status'=>'completed','locked'=>true,'canAdminAct'=>false,'badgeLabel'=>'Berjalan','lockReason'=>'Pengerjaan sudah dimulai. Lanjut ke upload Preview (Step 6).'];
        } elseif ($payVerified) {
            $stepStates[5] = ['step'=>5,'status'=>'active','locked'=>false,'canAdminAct'=>true,'badgeLabel'=>'Siap Mulai','lockReason'=>''];
        }
        // Step 6: Preview Desain
        if ($designApproved || $hasFinalLink || $handedOver) {
            $stepStates[6] = ['step'=>6,'status'=>'completed','locked'=>true,'canAdminAct'=>false,'badgeLabel'=>'Disetujui','lockReason'=>'Desain sudah disetujui pelanggan untuk finalisasi.'];
        } elseif ($workStarted) {
            $canUploadPreview = (!$hasPreview || $hasOpenRevision);
            $stepStates[6] = [
                'step'=>6,
                'status'=> $hasPreview && !$hasOpenRevision ? 'waiting_customer' : 'active',
                'locked'=> !$canUploadPreview,
                'canAdminAct'=> $canUploadPreview,
                'badgeLabel'=> $hasPreview ? 'Preview v'.$latestPreview['version'] : 'Upload Preview',
                'lockReason'=> $canUploadPreview ? '' : 'Menunggu review pelanggan atas Preview terbaru.',
            ];
        }
        // Step 7: Revisi
        if ($designApproved || $hasFinalLink || $handedOver) {
            $stepStates[7] = ['step'=>7,'status'=>'completed','locked'=>true,'canAdminAct'=>false,'badgeLabel'=>'Selesai','lockReason'=>'Desain sudah disetujui finalisasi.'];
        } elseif ($hasPreview) {
            $stepStates[7] = [
                'step'=>7,
                'status'=> $hasOpenRevision ? 'active' : 'waiting_customer',
                'locked'=> !$hasOpenRevision,
                'canAdminAct'=> $hasOpenRevision,
                'badgeLabel'=> $hasOpenRevision ? 'Revisi Aktif' : 'Menunggu Review',
                'lockReason'=> $hasOpenRevision ? '' : 'Menunggu pelanggan menyetujui desain atau mengajukan revisi.',
            ];
        }
        // Step 8: Finalisasi & Link
        if ($handedOver) {
            $stepStates[8] = ['step'=>8,'status'=>'completed','locked'=>true,'canAdminAct'=>false,'badgeLabel'=>'Selesai','lockReason'=>'Link final sudah disimpan & diserahkan.'];
        } elseif ($hasFinalLink) {
            $stepStates[8] = ['step'=>8,'status'=>'completed','locked'=>true,'canAdminAct'=>false,'badgeLabel'=>'Link Siap','lockReason'=>'Link final tersimpan. Lanjut ke Step 9 Penyerahan.'];
        } elseif ($designApproved) {
            $stepStates[8] = ['step'=>8,'status'=>'active','locked'=>false,'canAdminAct'=>true,'badgeLabel'=>'Simpan Link','lockReason'=>''];
        }
        // Step 9: Undangan Diserahkan
        if ($handedOver) {
            $stepStates[9] = ['step'=>9,'status'=>'completed','locked'=>true,'canAdminAct'=>false,'badgeLabel'=>'Selesai','lockReason'=>'Undangan telah resmi diserahkan.'];
        } elseif ($hasFinalLink) {
            $stepStates[9] = ['step'=>9,'status'=>'active','locked'=>false,'canAdminAct'=>true,'badgeLabel'=>'Serahkan','lockReason'=>''];
        }
    }

    $activeStepNum = 1;
    if ($isCancelled) {
        $activeStepNum = $curStep;
    } else {
        $found = 0;
        for ($s = 2; $s <= 9; $s++) {
            if (in_array($stepStates[$s]['status'], ['active', 'waiting_customer'], true)) {
                $found = $s;
                break;
            }
        }
        $activeStepNum = $found ?: 9;
    }

    $consultMap = [
        'pesanan_baru' => 'Pesanan Baru (Belum Ditinjau)',
        'belum_konsultasi' => 'Menunggu Konsultasi',
        'belum_mulai' => 'Menunggu Konsultasi',
        'konsultasi_berlangsung' => 'Konsultasi Berlangsung',
        'sedang_konsultasi' => 'Konsultasi Berlangsung',
        'konsultasi_selesai' => 'Konsultasi Selesai',
    ];
    $consultationLabel = $consultMap[(string)($detail['consultation_status'] ?? 'pesanan_baru')] ?? 'Menunggu Konsultasi';

    $offerLabel = 'Belum Ada Penawaran';
    if ($approvedOffer) {
        $offerLabel = 'Disetujui (v' . $approvedOffer['version'] . ')';
    } elseif ($latestOffer) {
        $offMap = [
            'draft' => 'Draft v' . $latestOffer['version'],
            'dikirim' => 'Dikirim v' . $latestOffer['version'] . ' (Menunggu ACC)',
            'revisi_diminta' => 'Revisi Penawaran Diminta',
            'ditolak' => 'Penawaran Ditolak',
            'digantikan' => 'Digantikan',
        ];
        $offerLabel = $offMap[(string)$latestOffer['status']] ?? ('Penawaran v' . $latestOffer['version']);
    }

    $payMap = [
        'belum_dibayar' => 'Belum Dibayar',
        'menunggu_verifikasi' => 'Menunggu Verifikasi Admin',
        'lunas' => 'Lunas (Terverifikasi)',
        'ditolak' => 'Ditolak (Kirim Ulang)',
    ];
    $paymentLabel = $payMap[(string)($detail['custom_payment_status'] ?? 'belum_dibayar')] ?? 'Belum Dibayar';

    $canRequestRefund = !$isCancelled && !$handedOver && $curStep < 8 && ($customRefund === null || $customRefund['status'] === 'ditolak');
    if (!$canRequestRefund) {
        $refundMode = 'none';
    } elseif (!$payVerified) {
        $refundMode = 'cancel_unpaid';
    } elseif (!$workStarted) {
        $refundMode = 'full_before_work';
    } else {
        $refundMode = 'during_work';
    }
    $canPay = !$isCancelled && $offerApproved && in_array($detail['custom_payment_status'], ['belum_dibayar', 'ditolak'], true);
    $stepBadge = get_custom_step_badge($curStep, $isCancelled);

    return [
        'detail' => $detail,
        'offers' => $offers,
        'latestOffer' => $latestOffer,
        'approvedOffer' => $approvedOffer,
        'previews' => $previews,
        'latestPreview' => $latestPreview,
        'revisions' => $revisions,
        'usedRevisions' => $usedRevisions,
        'maxRevisions' => $maxRevisions,
        'remainingRevisions' => $remainingRevisions,
        'hasOpenRevision' => $hasOpenRevision,
        'logs' => $logs,
        'customRefund' => $customRefund,
        'isWorkStarted' => $workStarted,
        'canRequestRefund' => $canRequestRefund,
        'refundMode' => $refundMode,
        'canPay' => $canPay,
        'activeStepNum' => $activeStepNum,
        'stepStates' => $stepStates,
        'stepBadge' => $stepBadge,
        'consultationLabel' => $consultationLabel,
        'offerLabel' => $offerLabel,
        'paymentLabel' => $paymentLabel,
    ];
}

