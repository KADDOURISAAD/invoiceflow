<?php
require_once __DIR__ . '/../includes/functions.php';
attempt_remember_login();
$user = require_login();

$pageTitle = 'Payment Successful';
$active = 'subscription';
require __DIR__ . '/../includes/header.php';
?>
<div class="card plan-box" style="max-width:500px;margin:0 auto;">
    <div style="font-size:48px;">🎉</div>
    <h2>Payment received!</h2>
    <p style="color:var(--text-muted);">
        Your subscription is being activated. This usually takes a few seconds — Chargily notifies us automatically once the payment clears.
        If your account doesn't show Premium within a minute, refresh this page or contact support.
    </p>
    <a href="<?= APP_URL ?>/dashboard.php" class="btn btn-primary">Go to Dashboard</a>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
