<?php
/**
 * Chargily Pay webhook receiver.
 * Configure this URL (APP_URL/subscription/webhook.php) in your Chargily dashboard.
 * This is called server-to-server by Chargily, not by the browser — no session/CSRF here.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/chargily.php';
require_once __DIR__ . '/../includes/mailer.php';

$rawBody = file_get_contents('php://input');
$signature = $_SERVER['HTTP_SIGNATURE'] ?? '';

if (!chargily_verify_webhook_signature($rawBody, $signature)) {
    http_response_code(401);
    exit('Invalid signature');
}

$event = json_decode($rawBody, true);
if (!$event || empty($event['type'])) {
    http_response_code(400);
    exit('Bad payload');
}

if ($event['type'] === 'checkout.paid') {
    $data = $event['data'] ?? [];
    $metadata = $data['metadata'] ?? [];
    $userId = (int) ($metadata['user_id'] ?? 0);
    $plan = $metadata['plan'] ?? '';
    $paymentId = (int) ($metadata['payment_id'] ?? 0);

    if ($userId && in_array($plan, ['monthly', 'yearly'], true)) {
        $expiresAt = $plan === 'monthly' ? date('Y-m-d H:i:s', strtotime('+1 month')) : date('Y-m-d H:i:s', strtotime('+1 year'));

        $stmt = db()->prepare("INSERT INTO subscriptions (user_id, plan, status, chargily_checkout_id, started_at, expires_at) VALUES (?, ?, 'active', ?, NOW(), ?)");
        $stmt->execute([$userId, $plan, $data['id'] ?? null, $expiresAt]);
        $subId = (int) db()->lastInsertId();

        if ($paymentId) {
            $upd = db()->prepare("UPDATE payments SET status = 'paid', subscription_id = ? WHERE id = ?");
            $upd->execute([$subId, $paymentId]);
        }

        $userStmt = db()->prepare('SELECT full_name, email FROM users WHERE id = ?');
        $userStmt->execute([$userId]);
        $user = $userStmt->fetch();
        if ($user) {
            send_email($user['email'], $user['full_name'], 'Subscription activated — ' . APP_NAME, email_template(
                'Your Premium subscription is active!',
                '<p>Thanks for upgrading to the ' . e(ucfirst($plan)) . ' plan. You now have unlimited invoices, saved history, and no watermark.</p>'
            ));
        }
    }
} elseif ($event['type'] === 'checkout.failed') {
    $data = $event['data'] ?? [];
    $metadata = $data['metadata'] ?? [];
    $paymentId = (int) ($metadata['payment_id'] ?? 0);
    if ($paymentId) {
        $upd = db()->prepare("UPDATE payments SET status = 'failed' WHERE id = ?");
        $upd->execute([$paymentId]);
    }
}

http_response_code(200);
echo 'OK';
