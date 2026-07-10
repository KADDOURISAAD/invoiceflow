<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/chargily.php';
attempt_remember_login();
$user = require_login();
$userId = (int) $user['id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('subscription/index.php');
}
csrf_verify();

$plan = $_POST['plan'] ?? '';
$plans = [
    'monthly' => ['amount' => 5,  'label' => 'InvoiceFlow Monthly Subscription'],
    'yearly'  => ['amount' => 40, 'label' => 'InvoiceFlow Yearly Subscription'],
];

if (!isset($plans[$plan])) {
    flash('error', 'Invalid plan selected.');
    redirect('subscription/index.php');
}

$amount = $plans[$plan]['amount'];

// Create a pending payment record first, so we can reconcile the webhook later.
$stmt = db()->prepare("INSERT INTO payments (user_id, amount, currency, plan, status) VALUES (?, ?, 'USD', ?, 'pending')");
$stmt->execute([$userId, $amount, $plan]);
$paymentId = (int) db()->lastInsertId();

$payload = [
    'items' => [
        ['price' => null, 'quantity' => 1], // placeholder — Chargily also supports amount-based checkouts, see below
    ],
    'amount'      => $amount * 100, // Chargily amounts are in the smallest currency unit (cents)
    'currency'    => 'usd',
    'success_url' => APP_URL . '/subscription/success.php?payment_id=' . $paymentId,
    'failure_url' => APP_URL . '/subscription/cancel.php?payment_id=' . $paymentId,
    'webhook_endpoint' => APP_URL . '/subscription/webhook.php',
    'metadata'    => ['user_id' => $userId, 'plan' => $plan, 'payment_id' => $paymentId],
    'description' => $plans[$plan]['label'],
];
// Chargily's real API expects either "items" (catalog prices) or a flat "amount" —
// remove the placeholder items array so the amount-based flow is used.
unset($payload['items']);

$result = chargily_create_checkout($payload);

if (!empty($result['error'])) {
    flash('error', 'Payment could not be initiated: ' . $result['error'] . '. (Check CHARGILY_API_KEY in config/.env)');
    redirect('subscription/index.php');
}

if (!empty($result['checkout_url'])) {
    $upd = db()->prepare('UPDATE payments SET chargily_checkout_id = ? WHERE id = ?');
    $upd->execute([$result['id'] ?? null, $paymentId]);
    header('Location: ' . $result['checkout_url']);
    exit;
}

flash('error', 'Unexpected response from Chargily. Please try again later.');
redirect('subscription/index.php');
