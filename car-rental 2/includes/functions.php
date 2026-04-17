<?php
require_once __DIR__ . '/config.php';

// ─── Sanitization ───────────────────────────────────────────
function clean($str) {
    return htmlspecialchars(strip_tags(trim((string)$str)), ENT_QUOTES, 'UTF-8');
}
function sanitizeEmail($email) {
    return filter_var(trim($email), FILTER_SANITIZE_EMAIL);
}

// ─── Auth ────────────────────────────────────────────────────
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}
function isAdmin() {
    return isLoggedIn() && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}
function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = SITE_URL . $_SERVER['REQUEST_URI'];
        header('Location: ' . SITE_URL . '/login.php');
        exit;
    }
}
function requireAdmin() {
    if (!isAdmin()) {
        header('Location: ' . SITE_URL . '/admin/login.php');
        exit;
    }
}

// ─── Flash Messages ──────────────────────────────────────────
function setFlash($msg, $type = 'success') {
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}
function showFlash() {
    $f = getFlash();
    if (!$f) return;
    $icons = ['success'=>'fa-check-circle','error'=>'fa-exclamation-circle','info'=>'fa-info-circle','warning'=>'fa-exclamation-triangle'];
    $colors = ['success'=>'#16a34a','error'=>'#dc2626','info'=>'#2563eb','warning'=>'#d97706'];
    $bg = ['success'=>'#f0fdf4','error'=>'#fef2f2','info'=>'#eff6ff','warning'=>'#fffbeb'];
    $border = ['success'=>'#bbf7d0','error'=>'#fecaca','info'=>'#bfdbfe','warning'=>'#fde68a'];
    $t = $f['type'];
    echo '<div style="background:' . $bg[$t] . ';border:1px solid ' . $border[$t] . ';color:' . $colors[$t] . ';padding:14px 18px;border-radius:10px;margin-bottom:20px;display:flex;align-items:center;gap:10px;font-size:0.9rem;">
        <i class="fas ' . ($icons[$t] ?? 'fa-info-circle') . '"></i>' . clean($f['msg']) . '
    </div>';
}

// ─── Formatting ──────────────────────────────────────────────
function formatCurrency($amount) {
    return '₹' . number_format((float)$amount, 0, '.', ',');
}
function formatDate($date) {
    if (!$date) return '—';
    return date('d M Y', strtotime($date));
}
function daysDiff($start, $end) {
    $s = new DateTime($start);
    $e = new DateTime($end);
    $diff = $s->diff($e)->days;
    return max(1, $diff);
}
function generateBookingCode() {
    return 'DE' . strtoupper(substr(uniqid(), -6)) . rand(10, 99);
}

// ─── Star Rating ─────────────────────────────────────────────
function starRating($rating) {
    $out = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= $rating) $out .= '<i class="fas fa-star" style="color:#f59e0b;font-size:0.85rem;"></i>';
        elseif ($i - 0.5 <= $rating) $out .= '<i class="fas fa-star-half-alt" style="color:#f59e0b;font-size:0.85rem;"></i>';
        else $out .= '<i class="far fa-star" style="color:#d1d5db;font-size:0.85rem;"></i>';
    }
    return $out;
}

// ─── Status Badges ───────────────────────────────────────────
function getStatusBadge($status) {
    $map = [
        'pending'     => ['bg'=>'#fef3c7','color'=>'#92400e','label'=>'Pending'],
        'confirmed'   => ['bg'=>'#d1fae5','color'=>'#065f46','label'=>'Confirmed'],
        'active'      => ['bg'=>'#dbeafe','color'=>'#1e40af','label'=>'Active'],
        'completed'   => ['bg'=>'#d1fae5','color'=>'#065f46','label'=>'Completed'],
        'cancelled'   => ['bg'=>'#fee2e2','color'=>'#991b1b','label'=>'Cancelled'],
        'available'   => ['bg'=>'#d1fae5','color'=>'#065f46','label'=>'Available'],
        'booked'      => ['bg'=>'#dbeafe','color'=>'#1e40af','label'=>'Booked'],
        'maintenance' => ['bg'=>'#fef3c7','color'=>'#92400e','label'=>'Maintenance'],
        'paid'        => ['bg'=>'#d1fae5','color'=>'#065f46','label'=>'Paid'],
        'unpaid'      => ['bg'=>'#fee2e2','color'=>'#991b1b','label'=>'Unpaid'],
        'cash'        => ['bg'=>'#f3f4f6','color'=>'#374151','label'=>'Cash'],
        'upi'         => ['bg'=>'#ede9fe','color'=>'#5b21b6','label'=>'UPI'],
        'card'        => ['bg'=>'#dbeafe','color'=>'#1e40af','label'=>'Card'],
        'netbanking'  => ['bg'=>'#d1fae5','color'=>'#065f46','label'=>'Net Banking'],
    ];
    $s = strtolower($status ?? '');
    $b = $map[$s] ?? ['bg'=>'#f3f4f6','color'=>'#374151','label'=>ucfirst($status)];
    return '<span style="display:inline-block;background:' . $b['bg'] . ';color:' . $b['color'] . ';padding:3px 10px;border-radius:20px;font-size:0.75rem;font-weight:600;">' . $b['label'] . '</span>';
}

// ─── Car Availability ────────────────────────────────────────
function isCarAvailable($carId, $start, $end, $excludeBookingId = 0) {
    $db = getDB();
    $sql = "SELECT COUNT(*) FROM bookings WHERE car_id=? AND status IN ('pending','confirmed','active') 
            AND NOT (end_date <= ? OR start_date >= ?)";
    $params = [$carId, $start, $end];
    if ($excludeBookingId) { $sql .= " AND id != ?"; $params[] = $excludeBookingId; }
    return $db->prepare($sql)->execute($params) && $db->query("SELECT FOUND_ROWS()")->fetchColumn() == 0
        || (function() use ($sql, $params, $db) {
            $s = $db->prepare($sql); $s->execute($params); return $s->fetchColumn() == 0;
        })();
}

// ─── Car Images ──────────────────────────────────────────────
function getCarImages($carId, $db = null) {
    if (!$db) $db = getDB();
    $s = $db->prepare("SELECT * FROM car_images WHERE car_id=? ORDER BY is_primary DESC, id ASC");
    $s->execute([$carId]);
    return $s->fetchAll();
}
function getCarPrimaryImage($carId, $db = null) {
    if (!$db) $db = getDB();
    $s = $db->prepare("SELECT image_path FROM car_images WHERE car_id=? AND is_primary=1 LIMIT 1");
    $s->execute([$carId]);
    $r = $s->fetchColumn();
    return $r ?: '';
}

// ─── Site Setting ────────────────────────────────────────────
function getSetting($key, $default = '') {
    static $settings = null;
    if ($settings === null) {
        try {
            $db = getDB();
            $rows = $db->query("SELECT setting_key, setting_value FROM site_settings")->fetchAll();
            $settings = array_column($rows, 'setting_value', 'setting_key');
        } catch (Exception $e) { $settings = []; }
    }
    return $settings[$key] ?? $default;
}

// ─── WhatsApp URL ────────────────────────────────────────────
function whatsappUrl($phone, $message = '') {
    $num = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($num) == 10) $num = '91' . $num;
    $msg = urlencode($message);
    return "https://wa.me/{$num}" . ($msg ? "?text={$msg}" : '');
}

// ─── Pagination Helper ───────────────────────────────────────
function paginate($total, $perPage, $currentPage, $url = '') {
    $totalPages = ceil($total / $perPage);
    if ($totalPages <= 1) return '';
    $html = '<nav><ul class="pagination">';
    if ($currentPage > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $url . '&page=' . ($currentPage - 1) . '">‹ Prev</a></li>';
    }
    for ($i = 1; $i <= $totalPages; $i++) {
        $html .= '<li class="page-item ' . ($i == $currentPage ? 'active' : '') . '"><a class="page-link" href="' . $url . '&page=' . $i . '">' . $i . '</a></li>';
    }
    if ($currentPage < $totalPages) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $url . '&page=' . ($currentPage + 1) . '">Next ›</a></li>';
    }
    return $html . '</ul></nav>';
}
