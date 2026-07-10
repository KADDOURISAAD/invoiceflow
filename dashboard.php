<?php
require_once __DIR__ . '/includes/functions.php';
attempt_remember_login();
$user = require_login();

$userId = (int) $user['id'];
$sub = get_subscription($userId);
$premium = is_premium($userId);

$totalInvoices = count_user_invoices($userId);

$stmt = db()->prepare("SELECT COUNT(*) FROM invoices WHERE user_id = ? AND MONTH(issue_date) = MONTH(CURDATE()) AND YEAR(issue_date) = YEAR(CURDATE())");
$stmt->execute([$userId]);
$monthInvoices = (int) $stmt->fetchColumn();

$stmt = db()->prepare("SELECT COALESCE(SUM(grand_total),0) FROM invoices WHERE user_id = ? AND status = 'paid'");
$stmt->execute([$userId]);
$totalPaid = (float) $stmt->fetchColumn();

$stmt = db()->prepare('SELECT * FROM invoices WHERE user_id = ? ORDER BY created_at DESC LIMIT 6');
$stmt->execute([$userId]);
$recentInvoices = $stmt->fetchAll();

$pageTitle = 'Dashboard';
$active = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<?php if (!$premium): ?>
<div class="upgrade-banner">
    <div>
        <strong>You're on the Free plan</strong> — <?= $totalInvoices ?>/<?= FREE_PLAN_INVOICE_LIMIT ?> invoices used.
        Upgrade for unlimited invoices, saved history and no watermark.
    </div>
    <a href="<?= APP_URL ?>/subscription/index.php" class="btn btn-secondary btn-sm">Upgrade to Premium</a>
</div>
<?php endif; ?>

<div class="stats-grid">
    <div class="card stat-card">
        <div class="stat-icon">🧾</div>
        <div>
            <div class="stat-value"><?= $totalInvoices ?></div>
            <div class="stat-label">Total invoices</div>
        </div>
    </div>
    <div class="card stat-card">
        <div class="stat-icon">📅</div>
        <div>
            <div class="stat-value"><?= $monthInvoices ?></div>
            <div class="stat-label">This month</div>
        </div>
    </div>
    <div class="card stat-card">
        <div class="stat-icon">💰</div>
        <div>
            <div class="stat-value"><?= format_money($totalPaid) ?></div>
            <div class="stat-label">Total paid</div>
        </div>
    </div>
    <div class="card stat-card">
        <div class="stat-icon">⭐</div>
        <div>
            <div class="stat-value"><?= $premium ? ucfirst($sub['plan']) : 'Free' ?></div>
            <div class="stat-label">Active plan</div>
        </div>
    </div>
</div>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <h3 style="margin:0;">Recent invoices</h3>
        <a href="<?= APP_URL ?>/invoice/list.php" class="btn btn-secondary btn-sm">View all</a>
    </div>

    <?php if (!$recentInvoices): ?>
        <p style="color:var(--text-muted);">No invoices yet. <a href="<?= APP_URL ?>/invoice/new.php" style="color:var(--primary);">Create your first invoice</a>.</p>
    <?php else: ?>
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
            <tr><th>Invoice #</th><th>Client</th><th>Date</th><th>Amount</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($recentInvoices as $inv): ?>
                <tr>
                    <td><?= e($inv['invoice_number']) ?></td>
                    <td><?= e($inv['client_name']) ?></td>
                    <td><?= e(date('M j, Y', strtotime($inv['issue_date']))) ?></td>
                    <td><?= format_money((float)$inv['grand_total'], $inv['currency']) ?></td>
                    <td><span class="badge badge-<?= e($inv['status']) ?>"><?= e(ucfirst($inv['status'])) ?></span></td>
                    <td><a href="<?= APP_URL ?>/invoice/view.php?id=<?= (int)$inv['id'] ?>" class="btn btn-secondary btn-sm">View</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
