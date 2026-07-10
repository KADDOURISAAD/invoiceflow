<?php
require_once __DIR__ . '/../includes/functions.php';

attempt_remember_login();
if (current_user()) {
    redirect('dashboard.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $email    = trim(strtolower($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $remember = !empty($_POST['remember']);

    $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        $errors[] = 'Invalid email or password.';
    } elseif (!$user['is_active']) {
        $errors[] = 'This account has been deactivated. Contact support.';
    } else {
        login_user((int) $user['id'], $remember);
        flash('success', 'Welcome back, ' . $user['full_name'] . '!');
        redirect('dashboard.php');
    }

    if ($errors) {
        $_SESSION['old'] = ['email' => $email];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Log in — <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="logo">Invoice<span>Flow</span></div>
        <h2>Log in to your account</h2>

        <?php foreach ($errors as $err): ?>
            <div class="form-error" style="margin-bottom:12px;"><?= e($err) ?></div>
        <?php endforeach; ?>

        <form method="POST" novalidate>
            <?= csrf_field() ?>
            <div class="form-group">
                <label>Email address</label>
                <input type="email" name="email" class="form-control" value="<?= old('email') ?>" required autofocus>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="form-row" style="justify-content:space-between;align-items:center;">
                <label class="checkbox-row">
                    <input type="checkbox" name="remember" value="1"> Remember me
                </label>
                <a href="<?= APP_URL ?>/auth/forgot_password.php" style="font-size:13px;color:var(--primary);">Forgot password?</a>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Log in</button>
        </form>
        <div class="auth-links">
            Don't have an account? <a href="<?= APP_URL ?>/register.php">Sign up free</a>
        </div>
    </div>
</div>
</body>
</html>
