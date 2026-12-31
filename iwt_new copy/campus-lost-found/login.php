<?php
/**
 * Student & Faculty Login Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin/dashboard.php' : 'user/dashboard.php');
}

$next = (string)($_GET['next'] ?? $_POST['next'] ?? '');
// Allow only local relative paths (block open redirects like //evil.com or http://...)
$safeNext = ($next !== '' && str_starts_with($next, '/') && !str_starts_with($next, '//')) ? $next : '';

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Security verification failed. Please try again.';
    }

    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $errors[] = 'Please enter your valid campus email and password.';
    }

    if ($errors === []) {
        $stmt = getDB()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $errors[] = 'Invalid email address or password.';
        } elseif ($user['status'] !== 'active') {
            $errors[] = 'Your account has been suspended. Please contact Campus Administration.';
        } else {
            login_user($user);
            set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
            if ($safeNext !== '') {
                redirect($safeNext);
            }
            redirect($user['role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php');
        }
    }
}

$pageTitle = 'Sign In';
$activeNav = 'login';
require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
    <div class="container">
        <div class="auth-card">
            <div class="auth-header">
                <h1>Sign In to <?= e(get_setting('site_name', 'CampusTrace')) ?></h1>
                <p>Report lost or found items, submit ownership claims, and track recoveries.</p>
            </div>

            <?php if ($errors !== []): ?>
                <div class="alert alert-error" style="margin-bottom:18px;">
                    <span class="alert-icon"><?= icon('alert') ?></span>
                    <div class="alert-body">
                        <?php foreach ($errors as $err): ?>
                            <div><?= e($err) ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(app_url('login.php')) ?>">
                <?= csrf_field() ?>
                <?php if ($safeNext !== ''): ?>
                    <input type="hidden" name="next" value="<?= e($safeNext) ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="email" class="form-label">Campus Email <span class="req">*</span></label>
                    <input type="email" id="email" name="email" class="form-control" required autofocus value="<?= e($email) ?>" placeholder="student@campus.edu">
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password <span class="req">*</span></label>
                    <div class="input-password-wrap">
                        <input type="password" id="password" name="password" class="form-control" required placeholder="Enter your password">
                        <button type="button" class="password-toggle" data-toggle-password="password" aria-label="Show password">
                            <?= icon('eye') ?>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-block">Sign In</button>
            </form>

            <div style="text-align:center;margin-top:18px;font-size:14px;color:var(--slate-600);">
                New to the campus board?
                <a href="<?= e(app_url('register.php')) ?>" style="color:var(--indigo-600);font-weight:600;">Create an account</a>
                <div style="margin-top:8px;">
                    <a href="<?= e(app_url('admin/login.php')) ?>" style="font-size:13px;color:var(--slate-500);">Administrator Login &rarr;</a>
                </div>
            </div>

            <div class="demo-box">
                <strong>Sample Evaluation Accounts</strong>
                <div>Student: <code>aarav.sharma@campus.edu</code> / <code>User@123</code></div>
                <div>Faculty: <code>ananya.mehta@campus.edu</code> / <code>User@123</code></div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
