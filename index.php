<?php
require_once __DIR__ . '/includes/functions.php';
attempt_remember_login();
if (current_user()) {
    redirect('dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e(APP_NAME) ?> — Create professional invoices in seconds</title>
<meta name="description" content="InvoiceFlow lets freelancers and small businesses create, send, and track professional invoices in seconds.">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>

<nav class="public-nav">
    <div class="logo">Invoice<span>Flow</span></div>
    <div class="nav-links">
        <a href="#features">Features</a>
        <a href="<?= APP_URL ?>/pricing.php">Pricing</a>
        <a href="#faq">FAQ</a>
        <a href="<?= APP_URL ?>/login.php">Log in</a>
        <a href="<?= APP_URL ?>/register.php" class="btn btn-primary btn-sm">Start Free</a>
    </div>
</nav>

<section class="hero">
    <h1>Create <span class="grad">professional invoices</span> in seconds</h1>
    <p>InvoiceFlow is the simplest way for freelancers and small businesses to build, send, and track invoices — no design skills required.</p>
    <div class="hero-actions">
        <a href="<?= APP_URL ?>/register.php" class="btn btn-primary">Start Free — No Card Required</a>
        <a href="<?= APP_URL ?>/pricing.php" class="btn btn-secondary">Upgrade to Premium</a>
    </div>
</section>

<section class="section" id="features">
    <h2 class="section-title">Everything you need to get paid</h2>
    <p class="section-sub">A complete invoicing toolkit, built for speed.</p>
    <div class="features-grid">
        <div class="feature-card"><div class="icon">⚡</div><h3>Fast invoice builder</h3><p>Add products, quantities, and taxes — totals calculate automatically as you type.</p></div>
        <div class="feature-card"><div class="icon">📄</div><h3>Polished PDFs</h3><p>Every invoice exports as a clean, professional PDF with your logo and branding.</p></div>
        <div class="feature-card"><div class="icon">📧</div><h3>Email delivery</h3><p>Send invoices straight to your client's inbox without leaving the app.</p></div>
        <div class="feature-card"><div class="icon">📊</div><h3>Dashboard insights</h3><p>Track totals, monthly activity, and payment status at a glance.</p></div>
        <div class="feature-card"><div class="icon">🔒</div><h3>Secure by design</h3><p>Hashed passwords, CSRF protection, and prepared statements throughout.</p></div>
        <div class="feature-card"><div class="icon">🌍</div><h3>Multi-currency</h3><p>Bill clients in USD, EUR, GBP, or DZD with proper formatting.</p></div>
    </div>
</section>

<section class="section">
    <h2 class="section-title">Simple, transparent pricing</h2>
    <p class="section-sub">Start free. Upgrade when you're ready.</p>
    <div class="pricing-grid" style="max-width:800px;margin:0 auto;">
        <div class="pricing-card">
            <h3>Free</h3>
            <div class="price">$0</div>
            <ul>
                <li>Up to 5 invoices</li>
                <li>PDF export with watermark</li>
                <li>Basic dashboard</li>
            </ul>
            <a href="<?= APP_URL ?>/register.php" class="btn btn-secondary btn-block">Start Free</a>
        </div>
        <div class="pricing-card featured">
            <h3>Premium</h3>
            <div class="price">$5 <span>/ month</span></div>
            <ul>
                <li>Unlimited invoices</li>
                <li>No watermark</li>
                <li>Saved invoice history</li>
                <li>Email invoices to clients</li>
            </ul>
            <a href="<?= APP_URL ?>/register.php" class="btn btn-primary btn-block">Start Free Trial</a>
        </div>
    </div>
</section>

<section class="section">
    <h2 class="section-title">Loved by freelancers everywhere</h2>
    <div class="testimonial-grid">
        <div class="testimonial-card"><p>"InvoiceFlow cut my billing time in half. It just works."</p><div class="author">— Sara M., Graphic Designer</div></div>
        <div class="testimonial-card"><p>"Clean, fast, and the PDFs look genuinely professional."</p><div class="author">— Karim B., Web Developer</div></div>
        <div class="testimonial-card"><p>"The dashboard gives me exactly the numbers I need at a glance."</p><div class="author">— Lina T., Consultant</div></div>
    </div>
</section>

<section class="section" id="faq">
    <h2 class="section-title">Frequently asked questions</h2>
    <div style="max-width:700px;margin:0 auto;">
        <details class="faq-item"><summary>Is the free plan really free?</summary><p>Yes — no credit card required. You get up to 5 invoices with a small footer credit.</p></details>
        <details class="faq-item"><summary>Can I cancel anytime?</summary><p>Yes, subscriptions can be cancelled anytime from your account settings.</p></details>
        <details class="faq-item"><summary>What payment methods are supported?</summary><p>Subscriptions are processed securely through Chargily Pay.</p></details>
        <details class="faq-item"><summary>Can I email invoices directly to clients?</summary><p>Yes, Premium users can send invoices by email straight from the app.</p></details>
    </div>
</section>

<div class="cta-band">
    <h2>Ready to get paid faster?</h2>
    <p>Join InvoiceFlow today and send your first invoice in minutes.</p>
    <a href="<?= APP_URL ?>/register.php" class="btn btn-secondary">Start Free</a>
</div>

<footer class="public-footer">
    &copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. All rights reserved.
</footer>

</body>
</html>
