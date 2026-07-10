<?php
require_once __DIR__ . '/../includes/functions.php';
attempt_remember_login();
$user = require_login();
$userId = (int) $user['id'];

$stmt = db()->prepare('SELECT * FROM settings WHERE user_id = ?');
$stmt->execute([$userId]);
$settings = $stmt->fetch() ?: [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $logoFilename = $settings['company_logo'] ?? null;
    if (!empty($_FILES['logo']['name']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES['logo']['tmp_name']);
        finfo_close($finfo);

        if (isset($allowed[$mime]) && $_FILES['logo']['size'] <= 2 * 1024 * 1024) {
            $ext = $allowed[$mime];
            $logoFilename = 'logo_' . $userId . '_' . time() . '.' . $ext;
            $destDir = __DIR__ . '/../uploads/logo/';
            if (!is_dir($destDir)) mkdir($destDir, 0755, true);
            move_uploaded_file($_FILES['logo']['tmp_name'], $destDir . $logoFilename);
        } else {
            flash('error', 'Logo must be PNG, JPG or WEBP under 2MB.');
        }
    }

    $stmt = db()->prepare('UPDATE settings SET company_name=?, company_logo=?, company_address=?, company_email=?, company_phone=?, company_website=?, default_currency=?, invoice_prefix=?, theme=? WHERE user_id=?');
    $stmt->execute([
        trim($_POST['company_name'] ?? ''),
        $logoFilename,
        trim($_POST['company_address'] ?? ''),
        trim($_POST['company_email'] ?? ''),
        trim($_POST['company_phone'] ?? ''),
        trim($_POST['company_website'] ?? ''),
        trim($_POST['default_currency'] ?? 'USD'),
        trim($_POST['invoice_prefix'] ?? 'INV-'),
        trim($_POST['theme'] ?? 'light'),
        $userId,
    ]);

    flash('success', 'Settings saved.');
    redirect('settings/index.php');
}

$stmt = db()->prepare('SELECT * FROM settings WHERE user_id = ?');
$stmt->execute([$userId]);
$settings = $stmt->fetch() ?: [];

$pageTitle = 'Settings';
$active = 'settings';
require __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width:700px;">
    <h3 style="margin-top:0;">Company Information</h3>
    <form method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="form-group">
            <label>Company Name</label>
            <input type="text" name="company_name" class="form-control" value="<?= e($settings['company_name'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Logo</label>
            <div class="logo-upload">
                <img class="logo-preview" src="<?= !empty($settings['company_logo']) ? APP_URL . '/uploads/logo/' . e($settings['company_logo']) : APP_URL . '/assets/images/logo-placeholder.png' ?>" alt="Logo">
                <input type="file" name="logo" accept="image/png,image/jpeg,image/webp">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Address</label><input type="text" name="company_address" class="form-control" value="<?= e($settings['company_address'] ?? '') ?>"></div>
            <div class="form-group"><label>Email</label><input type="email" name="company_email" class="form-control" value="<?= e($settings['company_email'] ?? '') ?>"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Phone</label><input type="text" name="company_phone" class="form-control" value="<?= e($settings['company_phone'] ?? '') ?>"></div>
            <div class="form-group"><label>Website</label><input type="text" name="company_website" class="form-control" value="<?= e($settings['company_website'] ?? '') ?>"></div>
        </div>

        <h3>Invoice Defaults</h3>
        <div class="form-row">
            <div class="form-group">
                <label>Default Currency</label>
                <select name="default_currency" class="form-control">
                    <?php foreach (['USD','EUR','DZD','GBP'] as $c): ?>
                    <option value="<?= $c ?>" <?= ($settings['default_currency'] ?? 'USD') === $c ? 'selected' : '' ?>><?= $c ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Invoice Prefix</label>
                <input type="text" name="invoice_prefix" class="form-control" value="<?= e($settings['invoice_prefix'] ?? 'INV-') ?>">
            </div>
        </div>
        <div class="form-group">
            <label>Theme</label>
            <select name="theme" class="form-control">
                <option value="light" <?= ($settings['theme'] ?? 'light') === 'light' ? 'selected' : '' ?>>Light</option>
                <option value="dark" <?= ($settings['theme'] ?? '') === 'dark' ? 'selected' : '' ?>>Dark (bonus, applies to future UI updates)</option>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Save Settings</button>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
