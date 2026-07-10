<?php
require_once __DIR__ . '/../includes/functions.php';
attempt_remember_login();
$user = require_login();
$userId = (int) $user['id'];

$sub = get_subscription($userId);
$premium = is_premium($userId);

$pageTitle = 'Subscription';
$active = 'subscription';
require __DIR__ . '/../includes/header.php';
?>

<?php if ($premium): ?>
<div class="card plan-box" style="max-width:500px;margin:0 auto;">
    <div style="font-size:40px;">⭐</div>
    <h2 style="margin:6px 0;">You're on the <?= e(ucfirst($sub['plan'])) ?> plan</h2>
    <p style="color:var(--text-muted);">
        <?php if ($sub['expires_at']): ?>
            Renews / expires on <?= e(date('M j, Y', strtotime($sub['expires_at']))) ?>
        <?php endif; ?>
    </p>
    <p style="color:var(--text-muted);">Unlimited invoices, saved history, no watermark, client email delivery.</p>
</div>
<?php else: ?>

<div class="pricing-grid" style="max-width:800px;margin:0 auto;">
    <div class="pricing-card">
        <h3>Monthly</h3>
        <div class="price">$5 <span>/ month</span></div>
        <ul>
            <li>Unlimited invoices</li>
            <li>Saved invoice history</li>
            <li>No watermark</li>
            <li>Email invoices to clients</li>
        </ul>
        <form method="POST" action="<?= APP_URL ?>/subscription/checkout.php">
            <?= csrf_field() ?>
            <input type="hidden" name="plan" value="monthly">
            <button type="submit" class="btn btn-primary btn-block">Upgrade Monthly</button>
        </form>
    </div>

    <div class="pricing-card featured">
        <h3>Yearly</h3>
        <div class="price">$40 <span>/ year</span></div>
        <ul>
            <li>Everything in Monthly</li>
            <li>Save $20 per year</li>
            <li>Priority support</li>
        </ul>
        <form method="POST" action="<?= APP_URL ?>/subscription/checkout.php">
            <?= csrf_field() ?>
            <input type="hidden" name="plan" value="yearly">
            <button type="submit" class="btn btn-primary btn-block">Upgrade Yearly</button>
        </form>
    </div>
</div>

<p style="text-align:center;color:var(--text-muted);margin-top:24px;font-size:13px;">
    Secure payment powered by Chargily Pay. You'll be redirected to a secure checkout page.
</p>

<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
