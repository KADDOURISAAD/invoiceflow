<?php
require_once __DIR__ . '/../includes/functions.php';
attempt_remember_login();
$user = require_login();
$userId = (int) $user['id'];

if (!is_premium($userId)) {
    // Free plan can still see their invoices (up to the 5-invoice cap) but history/search is a premium perk per spec.
}

$search = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$where = 'WHERE user_id = ?';
$params = [$userId];
if ($search !== '') {
    $where .= ' AND (invoice_number LIKE ? OR client_name LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$countStmt = db()->prepare("SELECT COUNT(*) FROM invoices $where");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));

$stmt = db()->prepare("SELECT * FROM invoices $where ORDER BY created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$invoices = $stmt->fetchAll();

$pageTitle = 'Invoice History';
$active = 'invoices';
require __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
        <form method="GET" style="display:flex;gap:8px;">
            <input type="text" name="q" class="form-control" placeholder="Search by invoice # or client..." value="<?= e($search) ?>" style="min-width:260px;">
            <button type="submit" class="btn btn-secondary btn-sm">Search</button>
        </form>
        <a href="<?= APP_URL ?>/invoice/new.php" class="btn btn-primary btn-sm">+ New Invoice</a>
    </div>

    <?php if (!$invoices): ?>
        <p style="color:var(--text-muted);">No invoices found.</p>
    <?php else: ?>
    <div class="table-wrapper">
        <table class="data-table">
            <thead><tr><th>Invoice #</th><th>Client</th><th>Date</th><th>Amount</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($invoices as $inv): ?>
                <tr>
                    <td><?= e($inv['invoice_number']) ?></td>
                    <td><?= e($inv['client_name']) ?></td>
                    <td><?= e(date('M j, Y', strtotime($inv['issue_date']))) ?></td>
                    <td><?= format_money((float)$inv['grand_total'], $inv['currency']) ?></td>
                    <td><span class="badge badge-<?= e($inv['status']) ?>"><?= e(ucfirst($inv['status'])) ?></span></td>
                    <td style="display:flex;gap:6px;">
                        <a href="<?= APP_URL ?>/invoice/view.php?id=<?= (int)$inv['id'] ?>" class="btn btn-secondary btn-sm">View</a>
                        <a href="<?= APP_URL ?>/invoice/pdf.php?id=<?= (int)$inv['id'] ?>" class="btn btn-secondary btn-sm">PDF</a>
                        <a href="<?= APP_URL ?>/invoice/delete.php?id=<?= (int)$inv['id'] ?>" class="btn btn-danger btn-sm" data-confirm="Delete invoice <?= e($inv['invoice_number']) ?>?">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <div style="display:flex;gap:8px;justify-content:center;margin-top:20px;">
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <a href="?q=<?= urlencode($search) ?>&page=<?= $p ?>" class="btn btn-sm <?= $p === $page ? 'btn-primary' : 'btn-secondary' ?>"><?= $p ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
