<?php
/**
 * Shared header for authenticated app pages (dashboard, invoices, settings...).
 * Expects $pageTitle to be set before include.
 */
$user = current_user();
$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle ?? 'Dashboard') ?> — <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body class="app-body">
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <span class="brand-mark">IF</span>
            <span class="brand-name"><?= e(APP_NAME) ?></span>
        </div>
        <nav class="sidebar-nav">
            <a href="<?= APP_URL ?>/dashboard.php" class="<?= ($active ?? '') === 'dashboard' ? 'active' : '' ?>">📊 Dashboard</a>
            <a href="<?= APP_URL ?>/invoice/new.php" class="<?= ($active ?? '') === 'new_invoice' ? 'active' : '' ?>">➕ New Invoice</a>
            <a href="<?= APP_URL ?>/invoice/list.php" class="<?= ($active ?? '') === 'invoices' ? 'active' : '' ?>">🧾 Invoice History</a>
            <a href="<?= APP_URL ?>/subscription/index.php" class="<?= ($active ?? '') === 'subscription' ? 'active' : '' ?>">⭐ Subscription</a>
            <a href="<?= APP_URL ?>/settings/index.php" class="<?= ($active ?? '') === 'settings' ? 'active' : '' ?>">⚙️ Settings</a>
            <?php if (!empty($user['is_admin'])): ?>
            <a href="<?= APP_URL ?>/admin/index.php" class="<?= ($active ?? '') === 'admin' ? 'active' : '' ?>">🛠️ Admin</a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-footer">
            <div class="sidebar-user">
                <div class="avatar"><?= e(strtoupper(substr($user['full_name'] ?? '?', 0, 1))) ?></div>
                <div>
                    <div class="user-name"><?= e($user['full_name'] ?? '') ?></div>
                    <div class="user-plan"><?= is_premium((int)($user['id'] ?? 0)) ? '⭐ Premium' : 'Free plan' ?></div>
                </div>
            </div>
            <a href="<?= APP_URL ?>/auth/logout.php" class="logout-link">Log out</a>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <button class="menu-toggle" id="menuToggle" aria-label="Toggle menu">☰</button>
            <h1 class="page-title"><?= e($pageTitle ?? '') ?></h1>
        </header>
        <main class="content">
            <div class="toast-container" id="toastContainer">
                <?php foreach ($flashes as $f): ?>
                    <div class="toast toast-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
                <?php endforeach; ?>
            </div>
