<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/pdf_builder.php';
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

$stmt = db()->prepare('SELECT * FROM settings WHERE user_id = ?');
$stmt->execute([$userId]);
$settings = $stmt->fetch() ?: [];

$pdf = build_invoice_pdf($invoice, $items, $settings, $user, is_premium($userId));

$filename = 'Invoice-' . preg_replace('/[^A-Za-z0-9\-]/', '', $invoice['invoice_number']) . '.pdf';
$pdf->Output('D', $filename);
exit;
