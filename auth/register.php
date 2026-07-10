<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/mailer.php';

if (current_user()) {
    redirect('dashboard.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $fullName = trim($_POST['full_name'] ?? '');
    $email    = trim(strtolower($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['password_confirm'] ?? '';

    if ($fullName === '' || strlen($fullName) < 2) {
        $errors[] = 'Please enter your full name.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'An account with this email already exists.';
        }
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        db()->beginTransaction();
        try {
            $stmt = db()->prepare('INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?)');
            $stmt->execute([$fullName, $email, $hash]);
            $userId = (int) db()->lastInsertId();

            $stmt = db()->prepare('INSERT INTO settings (user_id, company_name, default_currency, invoice_prefix) VALUES (?, ?, ?, ?)');
            $stmt->execute([$userId, $fullName, 'USD', 'INV-']);

            $stmt = db()->prepare("INSERT INTO subscriptions (user_id, plan, status, started_at) VALUES (?, 'free', 'active', NOW())");
            $stmt->execute([$userId]);

            db()->commit();

            send_email($email, $fullName, 'Welcome to ' . APP_NAME, email_template(
                'Welcome aboard, ' . e($fullName) . '!',
                '<p>Your ' . e(APP_NAME) . ' account is ready. You can now create up to 5 free invoices — upgrade anytime for unlimited invoices and more.</p>'
            ));

            login_user($userId);
            flash('success', 'Account created! Welcome to ' . APP_NAME . '.');
            redirect('dashboard.php');
        } catch (Exception $e) {
            db()->rollBack();
            $errors[] = 'Something went wrong. Please try again.';
        }
    }

    if ($errors) {
        $_SESSION['old'] = ['full_name' => $fullName, 'email' => $email];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create your account — <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="logo">Invoice<span>Flow</span></div>
        <h2>Create your free account</h2>

        <?php foreach ($errors as $err): ?>
            <div class="form-error" style="margin-bottom:12px;"><?= e($err) ?></div>
        <?php endforeach; ?>

        <form method="POST" novalidate>
            <?= csrf_field() ?>
            <div class="form-group">
                <label>Full name</label>
                <input type="text" name="full_name" class="form-control" value="<?= old('full_name') ?>" required>
            </div>
            <div class="form-group">
                <label>Email address</label>
                <input type="email" name="email" class="form-control" value="<?= old('email') ?>" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control" minlength="8" required>
                <div class="form-hint">At least 8 characters.</div>
            </div>
            <div class="form-group">
                <label>Confirm password</label>
                <input type="password" name="password_confirm" class="form-control" minlength="8" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Create account</button>
        </form>
        <div class="auth-links">
            Already have an account? <a href="<?= APP_URL ?>/login.php">Log in</a>
        </div>
    </div>
</div>
</body>
</html>
