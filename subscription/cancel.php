<?php
require_once __DIR__ . '/../includes/functions.php';
attempt_remember_login();
$user = require_login();

$pageTitle = 'Payment Cancelled';
$active = 'subscription';
require __DIR__ . '/../includes/header.php';
?>
<div class="card plan-box" style="max-width:500px;margin:0 auto;">
    <div style="font-size:48px;">⚠️</div>
    <h2>Payment cancelled</h2>
    <p style="color:var(--text-muted);">No charge was made. You can try again anytime.</p>
    <a href="<?= APP_URL ?>/subscription/index.php" class="btn btn-primary">Back to Plans</a>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
