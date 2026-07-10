<?php
require_once __DIR__ . '/../includes/functions.php';
attempt_remember_login();
$admin = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_user'])) {
    csrf_verify();
    $targetId = (int) $_POST['toggle_user'];
    if ($targetId !== (int) $admin['id']) {
        $stmt = db()->prepare('UPDATE users SET is_active = NOT is_active WHERE id = ?');
        $stmt->execute([$targetId]);
        flash('success', 'User status updated.');
    }
    redirect('admin/index.php');
}

$totalUsers = (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalInvoices = (int) db()->query('SELECT COUNT(*) FROM invoices')->fetchColumn();
$totalRevenue = (float) db()->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='paid'")->fetchColumn();
$premiumUsers = (int) db()->query("SELECT COUNT(*) FROM subscriptions WHERE plan != 'free' AND status = 'active'")->fetchColumn();

$users = db()->query('SELECT u.*, s.plan FROM users u LEFT JOIN subscriptions s ON s.user_id = u.id AND s.id = (SELECT MAX(id) FROM subscriptions WHERE user_id = u.id) ORDER BY u.created_at DESC LIMIT 50')->fetchAll();
$payments = db()->query('SELECT p.*, u.full_name, u.email FROM payments p JOIN users u ON u.id = p.user_id ORDER BY p.created_at DESC LIMIT 30')->fetchAll();

$pageTitle = 'Admin Panel';
$active = 'admin';
require __DIR__ . '/../includes/header.php';
?>

<div class="stats-grid">
    <div class="card stat-card"><div class="stat-icon">👥</div><div><div class="stat-value"><?= $totalUsers ?></div><div class="stat-label">Total users</div></div></div>
    <div class="card stat-card"><div class="stat-icon">⭐</div><div><div class="stat-value"><?= $premiumUsers ?></div><div class="stat-label">Premium users</div></div></div>
    <div class="card stat-card"><div class="stat-icon">🧾</div><div><div class="stat-value"><?= $totalInvoices ?></div><div class="stat-label">Total invoices</div></div></div>
    <div class="card stat-card"><div class="stat-icon">💰</div><div><div class="stat-value"><?= format_money($totalRevenue) ?></div><div class="stat-label">Total revenue</div></div></div>
</div>

<div class="card" style="margin-bottom:24px;">
    <h3 style="margin-top:0;">Users</h3>
    <div class="table-wrapper">
        <table class="data-table">
            <thead><tr><th>Name</th><th>Email</th><th>Plan</th><th>Status</th><th>Joined</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u['full_name']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><?= e(ucfirst($u['plan'] ?? 'free')) ?></td>
                    <td><?= $u['is_active'] ? '<span class="badge badge-paid">Active</span>' : '<span class="badge badge-overdue">Disabled</span>' ?></td>
                    <td><?= e(date('M j, Y', strtotime($u['created_at']))) ?></td>
                    <td>
                        <?php if ((int)$u['id'] !== (int)$admin['id']): ?>
                        <form method="POST" style="display:inline;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="toggle_user" value="<?= (int)$u['id'] ?>">
                            <button type="submit" class="btn btn-sm <?= $u['is_active'] ? 'btn-danger' : 'btn-secondary' ?>"><?= $u['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h3 style="margin-top:0;">Recent Payments</h3>
    <div class="table-wrapper">
        <table class="data-table">
            <thead><tr><th>User</th><th>Plan</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach ($payments as $p): ?>
                <tr>
                    <td><?= e($p['full_name']) ?> <span style="color:var(--text-muted);">(<?= e($p['email']) ?>)</span></td>
                    <td><?= e(ucfirst($p['plan'])) ?></td>
                    <td><?= format_money((float)$p['amount'], $p['currency']) ?></td>
                    <td><span class="badge badge-<?= $p['status'] === 'paid' ? 'paid' : ($p['status'] === 'pending' ? 'pending' : 'overdue') ?>"><?= e(ucfirst($p['status'])) ?></span></td>
                    <td><?= e(date('M j, Y H:i', strtotime($p['created_at']))) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$payments): ?>
                <tr><td colspan="5" style="color:var(--text-muted);">No payments yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
