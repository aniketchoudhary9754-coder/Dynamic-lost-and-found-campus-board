<?php
/**
 * Core Utility, Security, Upload, Query, and UI Helper Functions
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

/**
 * Escapes text safely for HTML output to prevent XSS.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Resolves an application path relative to BASE_PATH.
 */
function app_url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return BASE_PATH !== '' ? BASE_PATH . '/' : '/';
    }
    return (BASE_PATH !== '' ? BASE_PATH : '') . '/' . $clean;
}

/**
 * Resolves an asset path.
 */
function asset_url(string $path): string
{
    return app_url('assets/' . ltrim($path, '/'));
}

/**
 * Resolves an item photo path with safe existence check and placeholder fallback.
 */
function item_image_url(?string $relativePath): string
{
    $relativePath = trim((string)$relativePath);
    if ($relativePath !== '' && !str_contains($relativePath, '..')) {
        $fullPath = APP_ROOT . '/' . ltrim($relativePath, '/');
        if (is_file($fullPath)) {
            return app_url(ltrim($relativePath, '/'));
        }
    }
    return asset_url('images/placeholder-item.svg');
}

/**
 * Resolves a user avatar path with default fallback.
 */
function avatar_url(?string $relativePath): string
{
    $relativePath = trim((string)$relativePath);
    if ($relativePath !== '' && !str_contains($relativePath, '..')) {
        $fullPath = APP_ROOT . '/' . ltrim($relativePath, '/');
        if (is_file($fullPath)) {
            return app_url(ltrim($relativePath, '/'));
        }
    }
    return asset_url('images/avatar-default.svg');
}

/**
 * Performs an HTTP redirect and stops execution.
 */
function redirect(string $path): never
{
    $target = str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')
        ? $path
        : app_url($path);
    header('Location: ' . $target);
    exit;
}

/**
 * Stores a one-time flash message in session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieves and clears pending flash messages.
 */
function get_flash(): array
{
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return is_array($messages) ? $messages : [];
}

/**
 * Renders HTML alerts for any pending flash messages.
 */
function render_flash(): string
{
    $messages = get_flash();
    if ($messages === []) {
        return '';
    }

    $html = '<div class="flash-stack" role="status" aria-live="polite">';
    foreach ($messages as $flash) {
        $type = in_array($flash['type'], ['success', 'error', 'warning', 'info'], true) ? $flash['type'] : 'info';
        $iconName = match ($type) {
            'success' => 'check-circle',
            'error'   => 'alert',
            'warning' => 'alert',
            default   => 'info',
        };
        $html .= '<div class="alert alert-' . e($type) . '" data-auto-dismiss="true">'
            . '<span class="alert-icon">' . icon($iconName) . '</span>'
            . '<div class="alert-body">' . e($flash['message']) . '</div>'
            . '<button type="button" class="alert-close" aria-label="Dismiss">&times;</button>'
            . '</div>';
    }
    $html .= '</div>';
    return $html;
}

/**
 * Returns or initializes the session CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Outputs a hidden CSRF token input field.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Validates a CSRF token from POST data.
 */
function verify_csrf(?string $submittedToken = null): bool
{
    $token = $submittedToken ?? ($_POST['csrf_token'] ?? '');
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($token) || !is_string($sessionToken) || $sessionToken === '' || $token === '') {
        return false;
    }
    return hash_equals($sessionToken, $token);
}

/**
 * Loads all site settings from MySQL with request-level caching.
 */
function get_all_settings(bool $refresh = false): array
{
    static $cache = null;
    if ($cache !== null && !$refresh) {
        return $cache;
    }

    $defaults = [
        'site_name'              => 'CampusTrace',
        'campus_name'            => 'Campus Community',
        'support_email'          => 'lostfound@campus.edu',
        'support_phone'          => '+1 (555) 234-8910',
        'security_desk_location' => 'Student Center Ground Floor, Room 104',
        'security_desk_hours'    => 'Mon–Sat, 8:00 AM – 8:00 PM',
        'require_item_approval'  => '0',
        'allow_registration'     => '1',
        'max_upload_mb'          => '5',
        'announcement_banner'    => '',
    ];

    try {
        $stmt = getDB()->query('SELECT setting_key, setting_value FROM site_settings');
        foreach ($stmt->fetchAll() as $row) {
            $defaults[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Throwable $e) {
        // Fallback safely to defaults if table unavailable
    }

    $cache = $defaults;
    return $cache;
}

/**
 * Gets a single site setting value.
 */
function get_setting(string $key, string $default = ''): string
{
    $all = get_all_settings();
    return $all[$key] ?? $default;
}

/**
 * Fetches categories from MySQL.
 */
function get_categories(bool $activeOnly = true): array
{
    $sql = 'SELECT id, name, slug, icon, description, is_active, sort_order FROM categories';
    if ($activeOnly) {
        $sql .= ' WHERE is_active = 1';
    }
    $sql .= ' ORDER BY sort_order ASC, name ASC';
    return getDB()->query($sql)->fetchAll();
}

/**
 * Returns standard campus locations merged with any distinct locations in items.
 */
function get_campus_locations(): array
{
    $standard = [
        'Central Library - 1st Floor',
        'Central Library - 2nd Floor',
        'Engineering Block A',
        'Engineering Block B',
        'Science Block',
        'CS Lab Annex Walkway',
        'Lecture Hall Complex C',
        'Main Cafeteria',
        'Main Auditorium',
        'Student Activity Center',
        'Sports Complex',
        'North Hostel Block',
        'South Hostel Block',
        'Main Gate 2 Shuttle Stop',
        'Student Center Security Desk',
    ];

    try {
        $rows = getDB()->query("SELECT DISTINCT location FROM items WHERE location <> '' ORDER BY location ASC")->fetchAll();
        foreach ($rows as $r) {
            if (!in_array($r['location'], $standard, true)) {
                $standard[] = $r['location'];
            }
        }
    } catch (Throwable $e) {
        // Ignore gracefully
    }

    sort($standard, SORT_NATURAL | SORT_FLAG_CASE);
    return $standard;
}

/**
 * Validates and saves an uploaded image securely.
 * Returns relative path like 'uploads/items/abc.jpg', or null if no file uploaded.
 */
function handle_image_upload(array $file, string $subdir = 'items', ?string &$error = null): ?string
{
    $error = null;
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        $error = match ($file['error']) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Uploaded image exceeds maximum allowed size.',
            UPLOAD_ERR_PARTIAL => 'File upload was interrupted. Please try again.',
            default => 'Failed to process uploaded image.',
        };
        return null;
    }

    $maxMb = max(1, min(15, (int)get_setting('max_upload_mb', '5')));
    $maxBytes = $maxMb * 1024 * 1024;
    if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
        $error = "Image must be smaller than {$maxMb} MB.";
        return null;
    }

    $tmpPath = $file['tmp_name'] ?? '';
    if (!is_uploaded_file($tmpPath)) {
        $error = 'Invalid upload request.';
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpPath);
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!is_string($mime) || !isset($allowedMimes[$mime])) {
        $error = 'Only JPG, PNG, and WebP images are permitted.';
        return null;
    }

    if (@getimagesize($tmpPath) === false) {
        $error = 'Uploaded file is not a valid image.';
        return null;
    }

    $allowedSubdirs = ['items', 'proofs', 'avatars'];
    $safeSubdir = in_array($subdir, $allowedSubdirs, true) ? $subdir : 'items';

    $targetDir = APP_ROOT . '/uploads/' . $safeSubdir;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        $error = 'Server could not create upload directory.';
        return null;
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowedMimes[$mime];
    $destination = $targetDir . '/' . $filename;

    if (!move_uploaded_file($tmpPath, $destination)) {
        $error = 'Could not save uploaded image.';
        return null;
    }

    @chmod($destination, 0644);
    return 'uploads/' . $safeSubdir . '/' . $filename;
}

/**
 * Safely deletes a user-uploaded file (preserves bundled sample assets).
 */
function delete_uploaded_file(?string $relativePath): void
{
    $relativePath = trim((string)$relativePath);
    if ($relativePath === '' || str_contains($relativePath, '..')) {
        return;
    }
    if (str_starts_with($relativePath, 'uploads/items/sample-')) {
        return;
    }
    if (!str_starts_with($relativePath, 'uploads/')) {
        return;
    }
    $full = realpath(APP_ROOT . '/' . $relativePath);
    $uploadsRoot = realpath(APP_ROOT . '/uploads');
    if ($full && $uploadsRoot && str_starts_with($full, $uploadsRoot) && is_file($full)) {
        @unlink($full);
    }
}

/**
 * Inserts a user notification into MySQL.
 */
function create_notification(int $userId, string $title, string $message, ?string $link = null, string $type = 'info'): void
{
    $allowedTypes = ['info', 'success', 'warning', 'claim'];
    if (!in_array($type, $allowedTypes, true)) {
        $type = 'info';
    }
    $stmt = getDB()->prepare(
        'INSERT INTO notifications (user_id, title, message, link, type) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $title, $message, $link, $type]);
}

/**
 * Counts unread notifications for a user.
 */
function get_unread_notification_count(int $userId): int
{
    $stmt = getDB()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

/**
 * Counts unread messages received by a user.
 */
function get_unread_message_count(int $userId): int
{
    $stmt = getDB()->prepare('SELECT COUNT(*) FROM item_messages WHERE receiver_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

/**
 * Formats a YYYY-MM-DD date string cleanly.
 */
function format_date(?string $date): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);
    return $ts ? date('M j, Y', $ts) : $date;
}

/**
 * Returns human-readable relative time string.
 */
function time_ago(?string $datetime): string
{
    if (!$datetime) {
        return '—';
    }
    $ts = strtotime($datetime);
    if (!$ts) {
        return $datetime;
    }
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'Just now';
    }
    if ($diff < 3600) {
        $m = (int)floor($diff / 60);
        return $m . ' min' . ($m === 1 ? '' : 's') . ' ago';
    }
    if ($diff < 86400) {
        $h = (int)floor($diff / 3600);
        return $h . ' hr' . ($h === 1 ? '' : 's') . ' ago';
    }
    if ($diff < 604800) {
        $d = (int)floor($diff / 86400);
        return $d . ' day' . ($d === 1 ? '' : 's') . ' ago';
    }
    return date('M j, Y', $ts);
}

/**
 * Returns styled status pill HTML for an item or claim status.
 */
function status_badge(string $status, ?string $type = null): string
{
    $label = ucfirst(str_replace('_', ' ', $status));
    $class = 'badge-slate';

    if ($status === 'open' && $type === 'lost') {
        $label = 'Lost';
        $class = 'badge-lost';
    } elseif ($status === 'open' && $type === 'found') {
        $label = 'Found';
        $class = 'badge-found';
    } elseif ($status === 'claimed') {
        $label = 'Claim In Progress';
        $class = 'badge-warning';
    } elseif ($status === 'returned') {
        $label = 'Returned';
        $class = 'badge-indigo';
    } elseif ($status === 'approved') {
        $class = 'badge-found';
    } elseif ($status === 'pending') {
        $class = 'badge-warning';
    } elseif ($status === 'rejected' || $status === 'closed') {
        $class = 'badge-lost';
    } elseif ($status === 'active' || $status === 'resolved') {
        $class = 'badge-found';
    } elseif ($status === 'suspended' || $status === 'new') {
        $class = 'badge-warning';
    }

    return '<span class="badge ' . $class . '">' . e($label) . '</span>';
}

/**
 * Returns styled badge for item moderation approval status.
 */
function approval_badge(string $approvalStatus): string
{
    return match ($approvalStatus) {
        'approved' => '<span class="badge badge-found">Approved</span>',
        'pending'  => '<span class="badge badge-warning">Pending Review</span>',
        'rejected' => '<span class="badge badge-lost">Rejected</span>',
        default    => '<span class="badge badge-slate">' . e(ucfirst($approvalStatus)) . '</span>',
    };
}

/**
 * Builds parameterized SQL WHERE and ORDER BY clauses for searching/filtering items.
 */
function query_items(array $filters = [], bool $publicOnly = true, int $limit = 12, int $offset = 0): array
{
    $where = [];
    $params = [];

    if ($publicOnly) {
        $where[] = "i.approval_status = 'approved'";
        $where[] = "i.status <> 'closed'";
    }

    if (!empty($filters['type']) && in_array($filters['type'], ['lost', 'found'], true)) {
        $where[] = 'i.type = ?';
        $params[] = $filters['type'];
    }

    if (!empty($filters['q'])) {
        $kw = '%' . trim((string)$filters['q']) . '%';
        $where[] = '(i.title LIKE ? OR i.description LIKE ? OR i.location LIKE ? OR i.brand_color LIKE ? OR c.name LIKE ?)';
        array_push($params, $kw, $kw, $kw, $kw, $kw);
    }

    if (!empty($filters['category_id'])) {
        $where[] = 'i.category_id = ?';
        $params[] = (int)$filters['category_id'];
    }

    if (!empty($filters['location'])) {
        $where[] = 'i.location LIKE ?';
        $params[] = '%' . trim((string)$filters['location']) . '%';
    }

    if (!empty($filters['status']) && in_array($filters['status'], ['open', 'claimed', 'returned', 'closed'], true)) {
        $where[] = 'i.status = ?';
        $params[] = $filters['status'];
    }

    if (!$publicOnly && !empty($filters['approval']) && in_array($filters['approval'], ['pending', 'approved', 'rejected'], true)) {
        $where[] = 'i.approval_status = ?';
        $params[] = $filters['approval'];
    }

    if (!empty($filters['date_from'])) {
        $where[] = 'i.incident_date >= ?';
        $params[] = $filters['date_from'];
    }

    if (!empty($filters['date_to'])) {
        $where[] = 'i.incident_date <= ?';
        $params[] = $filters['date_to'];
    }

    if (!empty($filters['user_id'])) {
        $where[] = 'i.user_id = ?';
        $params[] = (int)$filters['user_id'];
    }

    $whereSql = $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '';

    $sort = ($filters['sort'] ?? 'latest') === 'oldest' ? 'ASC' : 'DESC';
    $orderSql = "ORDER BY i.created_at {$sort}, i.id {$sort}";

    $db = getDB();

    $countSql = "SELECT COUNT(*)
                 FROM items i
                 INNER JOIN categories c ON c.id = i.category_id
                 INNER JOIN users u ON u.id = i.user_id
                 {$whereSql}";
    $countStmt = $db->prepare($countSql);
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $limit = max(1, min(100, $limit));
    $offset = max(0, $offset);

    $dataSql = "SELECT i.*, c.name AS category_name, c.slug AS category_slug, c.icon AS category_icon,
                       u.full_name AS reporter_name, u.role AS reporter_role, u.department AS reporter_department
                FROM items i
                INNER JOIN categories c ON c.id = i.category_id
                INNER JOIN users u ON u.id = i.user_id
                {$whereSql}
                {$orderSql}
                LIMIT {$limit} OFFSET {$offset}";
    $dataStmt = $db->prepare($dataSql);
    $dataStmt->execute($params);

    return [
        'items' => $dataStmt->fetchAll(),
        'total' => $total,
    ];
}

/**
 * Generates pagination links HTML while preserving active query parameters.
 */
function render_pagination(int $total, int $perPage, int $currentPage, string $basePage): string
{
    $totalPages = (int)ceil($total / max(1, $perPage));
    if ($totalPages <= 1) {
        return '';
    }

    $params = $_GET;
    $html = '<nav class="pagination" aria-label="Pagination">';

    $buildHref = function (int $p) use ($params, $basePage): string {
        $params['page'] = $p;
        return app_url($basePage) . '?' . http_build_query($params);
    };

    if ($currentPage > 1) {
        $html .= '<a class="page-link" href="' . e($buildHref($currentPage - 1)) . '">&larr; Prev</a>';
    }

    $start = max(1, $currentPage - 2);
    $end = min($totalPages, $currentPage + 2);
    for ($p = $start; $p <= $end; $p++) {
        $active = $p === $currentPage ? ' active' : '';
        $html .= '<a class="page-link' . $active . '" href="' . e($buildHref($p)) . '">' . $p . '</a>';
    }

    if ($currentPage < $totalPages) {
        $html .= '<a class="page-link" href="' . e($buildHref($currentPage + 1)) . '">Next &rarr;</a>';
    }

    $html .= '</nav>';
    return $html;
}

/**
 * Validates YYYY-MM-DD date input.
 */
function is_valid_date(string $date): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}

/**
 * Returns crisp inline SVG icons with zero external CDN dependencies.
 */
function icon(string $name, string $class = 'icon'): string
{
    $paths = [
        'search'       => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'plus'         => '<path d="M12 5v14M5 12h14"/>',
        'shield'       => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'map-pin'      => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'calendar'     => '<rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'tag'          => '<path d="M12 2H2v10l9.29 9.29c.94.94 2.48.94 3.42 0l6.58-6.58c.94-.94.94-2.48 0-3.42L12 2Z"/><path d="M7 7h.01"/>',
        'user'         => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'users'        => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'check'        => '<path d="M20 6 9 17l-5-5"/>',
        'check-circle' => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
        'x'            => '<path d="M18 6 6 18M6 6l12 12"/>',
        'alert'        => '<circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/>',
        'info'         => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
        'bell'         => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
        'mail'         => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
        'menu'         => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'arrow-right'  => '<path d="M5 12h14M12 5l7 7-7 7"/>',
        'edit'         => '<path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>',
        'trash'        => '<path d="M3 6h18M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>',
        'eye'          => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
        'upload'       => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/>',
        'clock'        => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'flag'         => '<path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" x2="4" y1="22" y2="15"/>',
        'settings'     => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'layers'       => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
        'home'         => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'log-out'      => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>',
        'lock'         => '<rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'file-text'    => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" x2="8" y1="13" y2="13"/><line x1="16" x2="8" y1="17" y2="17"/>',
        'sparkles'     => '<path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/>',
        'smartphone'   => '<rect width="14" height="20" x="5" y="2" rx="2" ry="2"/><path d="M12 18h.01"/>',
        'laptop'       => '<path d="M20 16V7a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v9m16 0H4m16 0 1.28 2.55a1 1 0 0 1-.9 1.45H3.62a1 1 0 0 1-.9-1.45L4 16"/>',
        'wallet'       => '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
        'id-card'      => '<rect width="20" height="14" x="2" y="5" rx="2"/><circle cx="8" cy="12" r="2"/><path d="M14 10h4M14 14h4"/>',
        'book'         => '<path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>',
        'key'          => '<circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6M15.5 7.5l3 3L22 7l-3-3"/>',
        'bag'          => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
        'watch'        => '<circle cx="12" cy="12" r="6"/><polyline points="12 10 12 12 13 13"/><path d="m16.13 7.66-.81-4.05a2 2 0 0 0-2-1.61h-2.68a2 2 0 0 0-2 1.61l-.78 4.05M7.88 16.36l.8 4a2 2 0 0 0 2 1.61h2.72a2 2 0 0 0 2-1.61l.81-4.05"/>',
        'headphones'   => '<path d="M3 14h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7a9 9 0 0 1 18 0v7a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3"/>',
        'package'      => '<path d="m7.5 4.27 9 5.15M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/>',
        'phone'        => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'message'      => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
    ];

    $inner = $paths[$name] ?? $paths['tag'];
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $inner . '</svg>';
}
