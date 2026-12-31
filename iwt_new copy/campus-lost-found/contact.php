<?php
/**
 * Contact Us Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Contact Us';
$activeNav = 'contact';

$user = current_user();
$errors = [];
$formData = [
    'name'    => $user['full_name'] ?? '',
    'email'   => $user['email'] ?? '',
    'subject' => '',
    'message' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['name'] = trim((string)($_POST['name'] ?? ''));
    $formData['email'] = trim((string)($_POST['email'] ?? ''));
    $formData['subject'] = trim((string)($_POST['subject'] ?? ''));
    $formData['message'] = trim((string)($_POST['message'] ?? ''));

    if (!verify_csrf()) {
        $errors[] = 'Security verification failed. Please refresh the page and try again.';
    }
    if ($formData['name'] === '' || mb_strlen($formData['name']) < 2) {
        $errors[] = 'Please enter your full name.';
    }
    if (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($formData['subject'] === '' || mb_strlen($formData['subject']) < 4) {
        $errors[] = 'Please enter a clear subject line.';
    }
    if ($formData['message'] === '' || mb_strlen($formData['message']) < 12) {
        $errors[] = 'Please provide at least 12 characters describing your question or concern.';
    }

    if ($errors === []) {
        $stmt = getDB()->prepare(
            'INSERT INTO contact_messages (user_id, name, email, subject, message) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $user ? (int)$user['id'] : null,
            $formData['name'],
            $formData['email'],
            $formData['subject'],
            $formData['message'],
        ]);

        // Notify admins
        $admins = getDB()->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active'")->fetchAll();
        foreach ($admins as $adm) {
            create_notification(
                (int)$adm['id'],
                'New Contact Us Message',
                $formData['name'] . ' sent an inquiry: "' . $formData['subject'] . '"',
                'admin/messages.php',
                'info'
            );
        }

        set_flash('success', 'Thank you! Your message has been sent to the Campus Lost & Found desk.');
        redirect('contact.php');
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container page-banner-inner">
        <div>
            <h1>Contact Campus Support</h1>
            <p>Need help verifying a claim, updating a report, or coordinating an item handover? Reach our campus team below.</p>
        </div>
    </div>
</section>

<section class="section">
    <div class="container detail-grid">
        <div class="surface-card">
            <h2 style="font-size:20px;margin-bottom:6px;">Send Us a Message</h2>
            <p style="color:var(--slate-600);font-size:14px;margin-bottom:20px;">All inquiries are logged directly for the Campus Security &amp; Administration team.</p>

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

            <form method="post" action="<?= e(app_url('contact.php')) ?>">
                <?= csrf_field() ?>
                <div class="form-row-2">
                    <div class="form-group">
                        <label for="name" class="form-label">Full Name <span class="req">*</span></label>
                        <input type="text" id="name" name="name" class="form-control" required value="<?= e($formData['name']) ?>" placeholder="e.g., Aarav Sharma">
                    </div>
                    <div class="form-group">
                        <label for="email" class="form-label">Email Address <span class="req">*</span></label>
                        <input type="email" id="email" name="email" class="form-control" required value="<?= e($formData['email']) ?>" placeholder="you@campus.edu">
                    </div>
                </div>

                <div class="form-group">
                    <label for="subject" class="form-label">Subject <span class="req">*</span></label>
                    <input type="text" id="subject" name="subject" class="form-control" required value="<?= e($formData['subject']) ?>" placeholder="e.g., Assistance with item pickup or urgent ID card recovery">
                </div>

                <div class="form-group">
                    <label for="message" class="form-label">Message <span class="req">*</span></label>
                    <textarea id="message" name="message" class="form-textarea" required placeholder="Include relevant item title, campus building, or claim reference if applicable..."><?= e($formData['message']) ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-lg">
                    <?= icon('mail') ?> Send Message
                </button>
            </form>
        </div>

        <div style="display:flex;flex-direction:column;gap:20px;">
            <div class="surface-card">
                <h3 style="font-size:18px;margin-bottom:14px;">Campus Security &amp; Lost/Found Office</h3>
                <div style="display:flex;flex-direction:column;gap:14px;">
                    <div class="spec-box">
                        <small>Location</small>
                        <strong><?= e(get_setting('security_desk_location', 'Student Center Ground Floor, Room 104')) ?></strong>
                    </div>
                    <div class="spec-box">
                        <small>Desk Hours</small>
                        <strong><?= e(get_setting('security_desk_hours', 'Mon–Sat, 8:00 AM – 8:00 PM')) ?></strong>
                    </div>
                    <div class="spec-box">
                        <small>Email Support</small>
                        <strong><?= e(get_setting('support_email', 'lostfound@campus.edu')) ?></strong>
                    </div>
                    <div class="spec-box">
                        <small>Help Desk Phone</small>
                        <strong><?= e(get_setting('support_phone', '+1 (555) 234-8910')) ?></strong>
                    </div>
                </div>
            </div>

            <div class="surface-card">
                <h3 style="font-size:18px;margin-bottom:14px;">Quick Answers</h3>
                <div class="faq-list" data-accordion>
                    <div class="faq-item open">
                        <button type="button" class="faq-trigger" aria-expanded="true">
                            <span>Is my phone number or email visible to everyone?</span>
                            <span>+</span>
                        </button>
                        <div class="faq-panel">
                            No. Your contact details remain private. Other users can message you through the secure platform inbox or submit an ownership claim, and contact details are only revealed once a claim is approved.
                        </div>
                    </div>
                    <div class="faq-item">
                        <button type="button" class="faq-trigger" aria-expanded="false">
                            <span>Where should I hand in valuable found items?</span>
                            <span>+</span>
                        </button>
                        <div class="faq-panel">
                            Post the found item on CampusTrace first, then optionally drop off laptops, wallets, or ID cards at <?= e(get_setting('security_desk_location')) ?> and select "Campus Security Desk" as the handover option.
                        </div>
                    </div>
                    <div class="faq-item">
                        <button type="button" class="faq-trigger" aria-expanded="false">
                            <span>How do I mark my item as returned?</span>
                            <span>+</span>
                        </button>
                        <div class="faq-panel">
                            Open <strong>My Reports</strong> or <strong>Claims to Review</strong> in your User Dashboard and click <strong>Mark Returned</strong> once the belonging has been handed back safely.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
