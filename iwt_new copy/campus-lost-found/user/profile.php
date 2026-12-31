<?php
/**
 * User Profile — Account Details, Avatar Upload & Password Security
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

$user = require_login(true);
$uid = (int)$user['id'];
$db = getDB();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Security verification failed. Please try again.';
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'update_profile' && $errors === []) {
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $campusId = trim((string)($_POST['campus_id'] ?? ''));
        $department = trim((string)($_POST['department'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $bio = trim((string)($_POST['bio'] ?? ''));

        if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 120) {
            $errors[] = 'Full name must be between 2 and 120 characters.';
        }

        $newAvatar = $user['avatar_path'];
        $uploadedAvatar = null;
        if (isset($_FILES['avatar'])) {
            $uploadErr = null;
            $uploadedAvatar = handle_image_upload($_FILES['avatar'], 'avatars', $uploadErr);
            if ($uploadErr !== null) {
                $errors[] = $uploadErr;
            } elseif ($uploadedAvatar !== null) {
                $newAvatar = $uploadedAvatar;
            }
        }

        if ($errors === []) {
            if ($uploadedAvatar !== null) {
                delete_uploaded_file($user['avatar_path']);
            }
            $upd = $db->prepare(
                'UPDATE users SET full_name = ?, campus_id = ?, department = ?, phone = ?, bio = ?, avatar_path = ? WHERE id = ?'
            );
            $upd->execute([
                $fullName,
                $campusId !== '' ? $campusId : null,
                $department !== '' ? $department : null,
                $phone !== '' ? $phone : null,
                $bio !== '' ? $bio : null,
                $newAvatar,
                $uid,
            ]);
            $_SESSION['user_name'] = $fullName;
            set_flash('success', 'Your profile details have been updated.');
            redirect('user/profile.php');
        } elseif ($uploadedAvatar !== null) {
            delete_uploaded_file($uploadedAvatar);
        }
    }

    if ($action === 'change_password' && $errors === []) {
        $currentPw = (string)($_POST['current_password'] ?? '');
        $newPw = (string)($_POST['new_password'] ?? '');
        $confirmPw = (string)($_POST['confirm_password'] ?? '');

        $pwStmt = $db->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
        $pwStmt->execute([$uid]);
        $row = $pwStmt->fetch();

        if (!$row || !password_verify($currentPw, $row['password_hash'])) {
            $errors[] = 'Your current password is incorrect.';
        } elseif (mb_strlen($newPw) < 8) {
            $errors[] = 'New password must be at least 8 characters long.';
        } elseif ($newPw !== $confirmPw) {
            $errors[] = 'New password and confirmation do not match.';
        } else {
            $newHash = password_hash($newPw, PASSWORD_DEFAULT);
            $db->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$newHash, $uid]);
            set_flash('success', 'Password changed successfully.');
            redirect('user/profile.php');
        }
    }
}

$user = current_user(true);
$pageTitle = 'My Profile';
$isDashboard = true;
$userSidebarActive = 'profile';

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/dashboard-sidebar.php';
?>

<div class="dash-header">
    <div>
        <h1>Profile &amp; Security</h1>
        <p>Keep your campus details up to date for faster verification when claiming or returning items.</p>
    </div>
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

<div class="grid-2">
    <div class="panel-card">
        <div class="panel-head">
            <h2>Campus Profile Information</h2>
        </div>
        <div class="panel-body">
            <form method="post" action="<?= e(app_url('user/profile.php')) ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_profile">

                <div style="display:flex;align-items:center;gap:16px;margin-bottom:20px;">
                    <img src="<?= e(avatar_url($user['avatar_path'])) ?>" alt="" style="width:68px;height:68px;border-radius:50%;object-fit:cover;border:2px solid var(--indigo-100);">
                    <div>
                        <label for="avatar" class="form-label" style="margin-bottom:4px;">Profile Photo</label>
                        <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp" class="form-control" style="padding:7px;font-size:13px;">
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="full_name" class="form-label">Full Name <span class="req">*</span></label>
                        <input type="text" id="full_name" name="full_name" class="form-control" required value="<?= e($user['full_name']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled style="background:var(--bg-muted);">
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="campus_id" class="form-label">Roll No. / Employee ID</label>
                        <input type="text" id="campus_id" name="campus_id" class="form-control" value="<?= e((string)$user['campus_id']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="department" class="form-label">Department</label>
                        <input type="text" id="department" name="department" class="form-control" value="<?= e((string)$user['department']) ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="phone" class="form-label">Private Phone Number</label>
                    <input type="tel" id="phone" name="phone" class="form-control" value="<?= e((string)$user['phone']) ?>">
                    <span class="form-hint">Never shown publicly. Revealed only to verified handover parties when a claim is approved.</span>
                </div>

                <div class="form-group">
                    <label for="bio" class="form-label">Short Campus Bio</label>
                    <textarea id="bio" name="bio" class="form-textarea" style="min-height:84px;"><?= e((string)$user['bio']) ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Save Profile Changes</button>
            </form>
        </div>
    </div>

    <div class="panel-card" style="align-self:start;">
        <div class="panel-head">
            <h2>Change Password</h2>
        </div>
        <div class="panel-body">
            <form method="post" action="<?= e(app_url('user/profile.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_password">

                <div class="form-group">
                    <label for="current_password" class="form-label">Current Password <span class="req">*</span></label>
                    <input type="password" id="current_password" name="current_password" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="new_password" class="form-label">New Password (min 8 chars) <span class="req">*</span></label>
                    <input type="password" id="new_password" name="new_password" class="form-control" required minlength="8">
                </div>

                <div class="form-group">
                    <label for="confirm_password" class="form-label">Confirm New Password <span class="req">*</span></label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="8">
                </div>

                <button type="submit" class="btn btn-navy">Update Password</button>
            </form>
        </div>
    </div>
</div>

<?php
require_once dirname(__DIR__) . '/includes/dashboard-end.php';
require_once dirname(__DIR__) . '/includes/footer.php';
?>
