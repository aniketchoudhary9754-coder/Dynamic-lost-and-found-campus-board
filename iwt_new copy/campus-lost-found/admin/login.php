<?php
/**
 * Administrator Login Page
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

if (is_admin()) {
    redirect('admin/dashboard.php');
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Security verification failed. Please refresh and try again.';
    }

    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $errors[] = 'Please provide valid administrator credentials.';
    }

    if ($errors === []) {
        $stmt = getDB()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $errors[] = 'Invalid administrator email or password.';
        } elseif ($user['role'] !== 'admin') {
            $errors[] = 'This account does not have Administrator privileges.';
        } elseif ($user['status'] !== 'active') {
            $errors[] = 'This administrator account is currently suspended.';
        } else {
            login_user($user);
            set_flash('success', 'Signed in to Campus Admin Console.');
            redirect('admin/dashboard.php');
        }
    }
}

$pageTitle = 'Admin Login';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<section class="auth-section" style="background:linear-gradient(180deg, #0f172a 0%, #1e293b 42%, #f8fafc 42%, #f8fafc 100%);">
    <div class="container">
        <div class="auth-card">
            <div class="auth-header">
                <div style="width:48px;height:48px;border-radius:12px;background:var(--indigo-600);color:#fff;display:inline-flex;align-items:center;justify-content:center;margin-bottom:12px;">
                    <?= icon('shield') ?>
                </div>
                <h1>Administrator Portal</h1>
                <p>Restricted access for Campus Security &amp; Lost/Found Moderators.</p>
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

            <form method="post" action="<?= e(app_url('admin/login.php')) ?>">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label for="email" class="form-label">Administrator Email <span class="req">*</span></label>
                    <input type="email" id="email" name="email" class="form-control" required autofocus value="<?= e($email) ?>" placeholder="admin@campus.edu">
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password <span class="req">*</span></label>
                    <div class="input-password-wrap">
                        <input type="password" id="password" name="password" class="form-control" required placeholder="Enter administrator password">
                        <button type="button" class="password-toggle" data-toggle-password="password" aria-label="Show password">
                            <?= icon('eye') ?>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-navy btn-lg btn-block">Sign In to Admin Console</button>
            </form>

            <div style="text-align:center;margin-top:16px;">
                <a href="<?= e(app_url('login.php')) ?>" style="font-size:13.5px;color:var(--indigo-600);font-weight:600;">
                    &larr; Student / Faculty Login
                </a>
            </div>

            <div class="demo-box">
                <strong>Sample Admin Credentials (Testing)</strong>
                <div>Email: <code>admin@campus.edu</code> • Password: <code>Admin@123</code></div>
            </div>
        </div>
    </div>
</section>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
