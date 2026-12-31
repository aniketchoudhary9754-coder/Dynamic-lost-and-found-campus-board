<?php
/**
 * Student & Faculty Registration Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('user/dashboard.php');
}

$registrationOpen = get_setting('allow_registration', '1') === '1';
$errors = [];
$form = [
    'full_name'  => '',
    'email'      => '',
    'role'       => 'student',
    'campus_id'  => '',
    'department' => '',
    'phone'      => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$registrationOpen) {
        $errors[] = 'New user registrations are temporarily paused by Campus Administration.';
    }
    if (!verify_csrf()) {
        $errors[] = 'Security verification failed. Please refresh and try again.';
    }

    $form['full_name'] = trim((string)($_POST['full_name'] ?? ''));
    $form['email'] = strtolower(trim((string)($_POST['email'] ?? '')));
    $form['role'] = $_POST['role'] === 'faculty' ? 'faculty' : 'student';
    $form['campus_id'] = trim((string)($_POST['campus_id'] ?? ''));
    $form['department'] = trim((string)($_POST['department'] ?? ''));
    $form['phone'] = trim((string)($_POST['phone'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if (mb_strlen($form['full_name']) < 2 || mb_strlen($form['full_name']) > 120) {
        $errors[] = 'Please enter your full name (2–120 characters).';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid campus email address.';
    }
    if (mb_strlen($form['campus_id']) < 2 || mb_strlen($form['campus_id']) > 50) {
        $errors[] = 'Please enter your Student Roll No. or Faculty ID.';
    }
    if (mb_strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if ($errors === []) {
        $db = getDB();
        $exists = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $exists->execute([$form['email']]);
        if ($exists->fetch()) {
            $errors[] = 'An account with that email address already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $db->prepare(
                'INSERT INTO users (full_name, email, password_hash, role, campus_id, department, phone, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([
                $form['full_name'],
                $form['email'],
                $hash,
                $form['role'],
                $form['campus_id'],
                $form['department'] !== '' ? $form['department'] : null,
                $form['phone'] !== '' ? $form['phone'] : null,
                'active',
            ]);

            $newId = (int)$db->lastInsertId();
            create_notification(
                $newId,
                'Welcome to ' . get_setting('site_name', 'CampusTrace'),
                'Your campus account is active. You can now report lost/found items and manage ownership claims.',
                'user/dashboard.php',
                'success'
            );

            $uStmt = $db->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
            $uStmt->execute([$newId]);
            $newUser = $uStmt->fetch();
            if ($newUser) {
                login_user($newUser);
            }

            set_flash('success', 'Account created! Welcome to the Campus Lost & Found Board.');
            redirect('user/dashboard.php');
        }
    }
}

$pageTitle = 'Create Account';
$activeNav = 'register';
require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
    <div class="container">
        <div class="auth-card auth-card-wide">
            <div class="auth-header">
                <h1>Create Your Campus Account</h1>
                <p>For verified students and faculty members of <?= e(get_setting('campus_name', 'our campus')) ?>.</p>
            </div>

            <?php if (!$registrationOpen): ?>
                <div class="alert alert-warning">
                    <span class="alert-icon"><?= icon('alert') ?></span>
                    <div class="alert-body">New account registration is currently disabled by the administrator.</div>
                </div>
            <?php else: ?>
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

                <form method="post" action="<?= e(app_url('register.php')) ?>">
                    <?= csrf_field() ?>

                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="full_name" class="form-label">Full Name <span class="req">*</span></label>
                            <input type="text" id="full_name" name="full_name" class="form-control" required value="<?= e($form['full_name']) ?>" placeholder="e.g., Priya Patel">
                        </div>
                        <div class="form-group">
                            <label for="role" class="form-label">Campus Role <span class="req">*</span></label>
                            <select id="role" name="role" class="form-select" required>
                                <option value="student" <?= $form['role'] === 'student' ? 'selected' : '' ?>>Student</option>
                                <option value="faculty" <?= $form['role'] === 'faculty' ? 'selected' : '' ?>>Faculty / Staff</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="email" class="form-label">Campus Email <span class="req">*</span></label>
                        <input type="email" id="email" name="email" class="form-control" required value="<?= e($form['email']) ?>" placeholder="name@campus.edu">
                    </div>

                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="campus_id" class="form-label">Roll No. / Employee ID <span class="req">*</span></label>
                            <input type="text" id="campus_id" name="campus_id" class="form-control" required value="<?= e($form['campus_id']) ?>" placeholder="e.g., CSE2025-104">
                        </div>
                        <div class="form-group">
                            <label for="department" class="form-label">Department</label>
                            <input type="text" id="department" name="department" class="form-control" value="<?= e($form['department']) ?>" placeholder="e.g., Computer Science">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="phone" class="form-label">Phone Number (Kept Private)</label>
                        <input type="tel" id="phone" name="phone" class="form-control" value="<?= e($form['phone']) ?>" placeholder="Shared only after a claim is approved">
                    </div>

                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="password" class="form-label">Password (8+ chars) <span class="req">*</span></label>
                            <div class="input-password-wrap">
                                <input type="password" id="password" name="password" class="form-control" required minlength="8" placeholder="Create strong password">
                                <button type="button" class="password-toggle" data-toggle-password="password" aria-label="Show password"><?= icon('eye') ?></button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="confirm_password" class="form-label">Confirm Password <span class="req">*</span></label>
                            <div class="input-password-wrap">
                                <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="8" placeholder="Repeat password">
                                <button type="button" class="password-toggle" data-toggle-password="confirm_password" aria-label="Show password"><?= icon('eye') ?></button>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg btn-block">Create Campus Account</button>
                </form>
            <?php endif; ?>

            <div style="text-align:center;margin-top:18px;font-size:14px;color:var(--slate-600);">
                Already registered?
                <a href="<?= e(app_url('login.php')) ?>" style="color:var(--indigo-600);font-weight:600;">Sign In</a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
