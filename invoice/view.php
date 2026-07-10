<?php
require_once __DIR__ . '/../includes/functions.php';
attempt_remember_login();
$user = require_login();
$userId = (int) $user['id'];

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM invoices WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $userId]);
$invoice = $stmt->fetch();

if (!$invoice) {
    flash('error', 'Invoice not found.');
    redirect('invoice/list.php');
}

$stmt = db()->prepare('SELECT * FROM invoice_items WHERE invoice_id = ?');
$stmt->execute([$id]);
$items = $stmt->fetchAll();

$pageTitle = 'Invoice ' . $invoice['invoice_number'];
$active = 'invoices';
require __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:16px;margin-bottom:24px;">
        <div>
            <h2 style="margin:0 0 6px;"><?= e($invoice['invoice_number']) ?></h2>
            <span class="badge badge-<?= e($invoice['status']) ?>"><?= e(ucfirst($invoice['status'])) ?></span>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <a href="<?= APP_URL ?>/invoice/pdf.php?id=<?= $id ?>" class="btn btn-primary btn-sm">⬇ Download PDF</a>
            <?php if (is_premium($userId)): ?>
            <a href="<?= APP_URL ?>/invoice/email.php?id=<?= $id ?>" class="btn btn-secondary btn-sm">✉ Email to Client</a>
            <a href="<?= APP_URL ?>/invoice/duplicate.php?id=<?= $id ?>" class="btn btn-secondary btn-sm">⧉ Duplicate</a>
            <?php endif; ?>
            <button onclick="window.print()" class="btn btn-secondary btn-sm">🖨 Print</button>
            <a href="<?= APP_URL ?>/invoice/delete.php?id=<?= $id ?>" class="btn btn-danger btn-sm" data-confirm="Delete this invoice permanently?">🗑 Delete</a>
        </div>
    </div>

    <div class="form-row">
        <div style="flex:1;min-width:220px;">
            <h4 style="margin-bottom:6px;color:var(--text-muted);font-size:12px;text-transform:uppercase;">From</h4>
            <p style="margin:0;font-weight:600;"><?= e($invoice['client_name'] ? $user['full_name'] : '') ?></p>
        </div>
        <div style="flex:1;min-width:220px;">
            <h4 style="margin-bottom:6px;color:var(--text-muted);font-size:12px;text-transform:uppercase;">Bill To</h4>
            <p style="margin:0;font-weight:600;"><?= e($invoice['client_name']) ?></p>
            <?php if ($invoice['client_company']): ?><p style="margin:0;color:var(--text-muted);"><?= e($invoice['client_company']) ?></p><?php endif; ?>
            <?php if ($invoice['client_email']): ?><p style="margin:0;color:var(--text-muted);"><?= e($invoice['client_email']) ?></p><?php endif; ?>
            <?php if ($invoice['client_address']): ?><p style="margin:0;color:var(--text-muted);"><?= e($invoice['client_address']) ?></p><?php endif; ?>
        </div>
        <div style="flex:1;min-width:220px;">
            <h4 style="margin-bottom:6px;color:var(--text-muted);font-size:12px;text-transform:uppercase;">Dates</h4>
            <p style="margin:0;">Issued: <?= e(date('M j, Y', strtotime($invoice['issue_date']))) ?></p>
            <?php if ($invoice['due_date']): ?><p style="margin:0;">Due: <?= e(date('M j, Y', strtotime($invoice['due_date']))) ?></p><?php endif; ?>
        </div>
    </div>

    <div class="table-wrapper" style="margin-top:24px;">
        <table class="data-table">
            <thead><tr><th>Product</th><th>Description</th><th>Qty</th><th>Unit Price</th><th>Tax</th><th>Total</th></tr></thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= e($item['product_name']) ?></td>
                    <td><?= e($item['description']) ?></td>
                    <td><?= rtrim(rtrim(number_format((float)$item['quantity'], 2), '0'), '.') ?></td>
                    <td><?= format_money((float)$item['unit_price'], $invoice['currency']) ?></td>
                    <td><?= e($item['tax_percent']) ?>%</td>
                    <td><?= format_money((float)$item['line_total'], $invoice['currency']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="totals-box">
        <div class="totals-row"><span>Subtotal</span><span><?= format_money((float)$invoice['subtotal'], $invoice['currency']) ?></span></div>
        <div class="totals-row"><span>Tax</span><span><?= format_money((float)$invoice['tax_total'], $invoice['currency']) ?></span></div>
        <div class="totals-row"><span>Discount</span><span>-<?= format_money((float)$invoice['discount'], $invoice['currency']) ?></span></div>
        <div class="totals-row grand"><span>Grand Total</span><span><?= format_money((float)$invoice['grand_total'], $invoice['currency']) ?></span></div>
    </div>

    <?php if ($invoice['notes']): ?>
    <div style="margin-top:20px;">
        <h4 style="color:var(--text-muted);font-size:12px;text-transform:uppercase;">Notes</h4>
        <p><?= nl2br(e($invoice['notes'])) ?></p>
    </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
