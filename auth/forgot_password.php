<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/mailer.php';

$sent = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = trim(strtolower($_POST['email'] ?? ''));

    $stmt = db()->prepare('SELECT id, full_name FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Always show the same message, whether or not the account exists (prevents email enumeration)
    if ($user) {
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', time() + 3600);

        $stmt = db()->prepare('INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)');
        $stmt->execute([$email, hash('sha256', $token), $expires]);

        $resetLink = APP_URL . '/auth/reset_password.php?token=' . $token . '&email=' . urlencode($email);

        send_email($email, $user['full_name'], 'Reset your ' . APP_NAME . ' password', email_template(
            'Password reset request',
            '<p>Click the button below to reset your password. This link expires in 1 hour.</p>
             <p style="margin:24px 0;"><a href="' . e($resetLink) . '" style="background:#6366F1;color:#fff;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:600;">Reset Password</a></p>
             <p>If you didn\'t request this, you can safely ignore this email.</p>'
        ));
    }

    $sent = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot password — <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="logo">Invoice<span>Flow</span></div>
        <h2>Reset your password</h2>

        <?php if ($sent): ?>
            <p style="color:var(--text-muted);font-size:14px;text-align:center;">
                If an account exists for that email, we've sent a password reset link. Check your inbox.
            </p>
        <?php else: ?>
            <form method="POST" novalidate>
                <?= csrf_field() ?>
                <div class="form-group">
                    <label>Email address</label>
                    <input type="email" name="email" class="form-control" required autofocus>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Send reset link</button>
            </form>
        <?php endif; ?>

        <div class="auth-links">
            <a href="<?= APP_URL ?>/login.php">Back to login</a>
        </div>
    </div>
</div>
</body>
</html>
