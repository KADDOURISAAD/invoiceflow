<?php
require_once __DIR__ . '/../includes/functions.php';
attempt_remember_login();
$user = require_login();
$userId = (int) $user['id'];

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('DELETE FROM invoices WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $userId]);

if ($stmt->rowCount() > 0) {
    flash('success', 'Invoice deleted.');
} else {
    flash('error', 'Invoice not found.');
}

redirect('invoice/list.php');
