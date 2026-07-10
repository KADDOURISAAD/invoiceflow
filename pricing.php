<?php
require_once __DIR__ . '/includes/functions.php';
attempt_remember_login();
$loggedIn = (bool) current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pricing — <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<nav class="public-nav">
    <div class="logo"><a href="<?= APP_URL ?>/">Invoice<span>Flow</span></a></div>
    <div class="nav-links">
        <a href="<?= APP_URL ?>/">Home</a>
        <?php if ($loggedIn): ?>
            <a href="<?= APP_URL ?>/dashboard.php" class="btn btn-primary btn-sm">Dashboard</a>
        <?php else: ?>
            <a href="<?= APP_URL ?>/login.php">Log in</a>
            <a href="<?= APP_URL ?>/register.php" class="btn btn-primary btn-sm">Start Free</a>
        <?php endif; ?>
    </div>
</nav>

<section class="section">
    <h2 class="section-title">Simple, transparent pricing</h2>
    <p class="section-sub">Cancel anytime. No hidden fees.</p>
    <div class="pricing-grid" style="max-width:1000px;margin:0 auto;">
        <div class="pricing-card">
            <h3>Free</h3>
            <div class="price">$0</div>
            <ul>
                <li>Up to 5 invoices</li>
                <li>PDF export with watermark</li>
                <li>Basic dashboard</li>
                <li>Cannot save invoice history</li>
            </ul>
            <a href="<?= APP_URL ?>/register.php" class="btn btn-secondary btn-block">Start Free</a>
        </div>
        <div class="pricing-card featured">
            <h3>Monthly</h3>
            <div class="price">$5 <span>/ month</span></div>
            <ul>
                <li>Unlimited invoices</li>
                <li>No watermark</li>
                <li>Saved invoice history</li>
                <li>Email invoices to clients</li>
            </ul>
            <a href="<?= APP_URL ?>/<?= $loggedIn ? 'subscription/index.php' : 'register.php' ?>" class="btn btn-primary btn-block">Choose Monthly</a>
        </div>
        <div class="pricing-card">
            <h3>Yearly</h3>
            <div class="price">$40 <span>/ year</span></div>
            <ul>
                <li>Everything in Monthly</li>
                <li>Save $20 per year</li>
                <li>Priority support</li>
            </ul>
            <a href="<?= APP_URL ?>/<?= $loggedIn ? 'subscription/index.php' : 'register.php' ?>" class="btn btn-secondary btn-block">Choose Yearly</a>
        </div>
    </div>
</section>

<footer class="public-footer">&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. All rights reserved.</footer>
</body>
</html>
