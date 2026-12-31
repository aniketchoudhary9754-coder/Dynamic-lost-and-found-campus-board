<?php
/**
 * Authentication & Role-Based Access Control Middleware
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * Returns the currently authenticated user row from MySQL, or null if guest.
 */
function current_user(bool $refresh = false): ?array
{
    static $cached = false;
    if ($cached !== false && !$refresh) {
        return $cached;
    }

    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) && !ctype_digit((string)$userId)) {
        $cached = null;
        return null;
    }

    $stmt = getDB()->prepare(
        'SELECT id, full_name, email, role, campus_id, department, phone, avatar_path, bio, status, created_at
         FROM users
         WHERE id = ?
         LIMIT 1'
    );
    $stmt->execute([(int)$userId]);
    $user = $stmt->fetch();

    if (!$user || $user['status'] !== 'active') {
        logout_user();
        $cached = null;
        return null;
    }

    $cached = $user;
    return $cached;
}

/**
 * Checks whether a user is logged in.
 */
function is_logged_in(): bool
{
    return current_user() !== null;
}

/**
 * Checks whether the current logged-in user has the admin role.
 */
function is_admin(): bool
{
    $user = current_user();
    return $user !== null && $user['role'] === 'admin';
}

/**
 * Authenticates a user into the session safely with session ID regeneration.
 */
function login_user(array $user): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['logged_in_at'] = time();
    // Refresh CSRF token on privilege change
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Destroys the current authenticated session cleanly.
 */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool)$params['secure'],
            (bool)$params['httponly']
        );
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * Enforces user authentication (students, faculty, or admins).
 */
function require_login(bool $redirectBack = true): array
{
    $user = current_user();
    if ($user !== null) {
        return $user;
    }

    set_flash('warning', 'Please sign in to continue.');
    $loginUrl = app_url('login.php');
    if ($redirectBack && !empty($_SERVER['REQUEST_URI'])) {
        $loginUrl .= '?next=' . urlencode($_SERVER['REQUEST_URI']);
    }
    redirect($loginUrl);
}

/**
 * Enforces administrator access for /admin/* pages.
 */
function require_admin(): array
{
    $user = current_user();
    if ($user !== null && $user['role'] === 'admin') {
        return $user;
    }

    set_flash('error', 'Administrator access is required to view that page.');
    redirect('admin/login.php');
}
