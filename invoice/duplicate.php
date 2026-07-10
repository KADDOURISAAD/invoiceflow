<?php
require_once __DIR__ . '/../includes/functions.php';
attempt_remember_login();
$user = require_login();
$userId = (int) $user['id'];

if (!is_premium($userId)) {
    flash('error', 'Duplicating invoices is a Premium feature.');
    redirect('subscription/index.php');
}
if (!can_create_invoice($userId)) {
    flash('error', 'Invoice limit reached.');
    redirect('subscription/index.php');
}

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM invoices WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $userId]);
$original = $stmt->fetch();

if (!$original) {
    flash('error', 'Invoice not found.');
    redirect('invoice/list.php');
}

$itemsStmt = db()->prepare('SELECT * FROM invoice_items WHERE invoice_id = ?');
$itemsStmt->execute([$id]);
$items = $itemsStmt->fetchAll();

db()->beginTransaction();
try {
    $newNumber = generate_invoice_number($userId);
    $stmt = db()->prepare('INSERT INTO invoices
        (user_id, invoice_number, client_name, client_company, client_email, client_phone, client_address,
         issue_date, due_date, currency, subtotal, tax_total, discount, grand_total, status, notes)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $stmt->execute([
        $userId, $newNumber, $original['client_name'], $original['client_company'], $original['client_email'],
        $original['client_phone'], $original['client_address'], date('Y-m-d'), null, $original['currency'],
        $original['subtotal'], $original['tax_total'], $original['discount'], $original['grand_total'],
        'pending', $original['notes'],
    ]);
    $newId = (int) db()->lastInsertId();

    $itemStmt = db()->prepare('INSERT INTO invoice_items (invoice_id, product_name, description, quantity, unit_price, tax_percent, line_total) VALUES (?,?,?,?,?,?,?)');
    foreach ($items as $item) {
        $itemStmt->execute([$newId, $item['product_name'], $item['description'], $item['quantity'], $item['unit_price'], $item['tax_percent'], $item['line_total']]);
    }
    db()->commit();
    flash('success', 'Invoice duplicated as ' . $newNumber . '.');
    redirect('invoice/view.php?id=' . $newId);
} catch (Exception $e) {
    db()->rollBack();
    flash('error', 'Could not duplicate invoice.');
    redirect('invoice/list.php');
}
