<?php
require_once __DIR__ . '/../includes/functions.php';

$token = $_GET['token'] ?? ($_POST['token'] ?? '');
$email = trim(strtolower($_GET['email'] ?? ($_POST['email'] ?? '')));
$errors = [];
$valid = false;

if ($token && $email) {
    $stmt = db()->prepare('SELECT * FROM password_resets WHERE email = ? AND token = ? AND expires_at > NOW() ORDER BY id DESC LIMIT 1');
    $stmt->execute([$email, hash('sha256', $token)]);
    $reset = $stmt->fetch();
    $valid = (bool) $reset;
}

if (!$valid) {
    $errors[] = 'This password reset link is invalid or has expired. Please request a new one.';
}

if ($valid && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['password_confirm'] ?? '';

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = db()->prepare('UPDATE users SET password_hash = ? WHERE email = ?');
        $stmt->execute([$hash, $email]);

        $del = db()->prepare('DELETE FROM password_resets WHERE email = ?');
        $del->execute([$email]);

        flash('success', 'Password updated! You can now log in.');
        redirect('login.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reset password — <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="logo">Invoice<span>Flow</span></div>
        <h2>Choose a new password</h2>

        <?php foreach ($errors as $err): ?>
            <div class="form-error" style="margin-bottom:12px;"><?= e($err) ?></div>
        <?php endforeach; ?>

        <?php if ($valid): ?>
        <form method="POST" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <input type="hidden" name="email" value="<?= e($email) ?>">
            <div class="form-group">
                <label>New password</label>
                <input type="password" name="password" class="form-control" minlength="8" required autofocus>
            </div>
            <div class="form-group">
                <label>Confirm new password</label>
                <input type="password" name="password_confirm" class="form-control" minlength="8" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Update password</button>
        </form>
        <?php else: ?>
            <div class="auth-links"><a href="<?= APP_URL ?>/auth/forgot_password.php">Request a new link</a></div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
