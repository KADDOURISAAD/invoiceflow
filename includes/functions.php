<?php
/**
 * Core reusable helper functions: auth, CSRF, sanitization, flash messages.
 */
require_once __DIR__ . '/../config/app.php';

// ---------------------------------------------------------------
// CSRF protection
// ---------------------------------------------------------------
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        die('Invalid or expired form submission (CSRF check failed). Go back and try again.');
    }
}

// ---------------------------------------------------------------
// Output escaping (XSS protection)
// ---------------------------------------------------------------
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// ---------------------------------------------------------------
// Flash messages (toast notifications)
// ---------------------------------------------------------------
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

// ---------------------------------------------------------------
// Auth helpers
// ---------------------------------------------------------------
function current_user(): ?array
{
    if (!empty($_SESSION['user_id'])) {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $stmt = db()->prepare('SELECT * FROM users WHERE id = ? AND is_active = 1');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        if ($user) {
            $cache = $user;
            return $user;
        }
    }
    return null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('error', 'Please log in to continue.');
        header('Location: ' . APP_URL . '/login.php');
        exit;
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if (empty($user['is_admin'])) {
        http_response_code(403);
        die('Access denied.');
    }
    return $user;
}

function login_user(int $userId, bool $remember = false): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;

    if ($remember) {
        $token = bin2hex(random_bytes(32));
        $expires = time() + (86400 * 30); // 30 days
        setcookie('remember_token', $token, $expires, '/', '', false, true);
        $stmt = db()->prepare('UPDATE users SET remember_token = ? WHERE id = ?');
        $stmt->execute([hash('sha256', $token), $userId]);
    }
}

function logout_user(): void
{
    if (!empty($_SESSION['user_id'])) {
        $stmt = db()->prepare('UPDATE users SET remember_token = NULL WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
    }
    $_SESSION = [];
    session_destroy();
    if (isset($_COOKIE['remember_token'])) {
        setcookie('remember_token', '', time() - 3600, '/');
    }
}

/** Attempt auto-login via "remember me" cookie. Call on pages before require_login(). */
function attempt_remember_login(): void
{
    if (!empty($_SESSION['user_id']) || empty($_COOKIE['remember_token'])) {
        return;
    }
    $hashed = hash('sha256', $_COOKIE['remember_token']);
    $stmt = db()->prepare('SELECT id FROM users WHERE remember_token = ? AND is_active = 1');
    $stmt->execute([$hashed]);
    $user = $stmt->fetch();
    if ($user) {
        $_SESSION['user_id'] = $user['id'];
    }
}

// ---------------------------------------------------------------
// Subscription / premium helpers
// ---------------------------------------------------------------
function get_subscription(int $userId): array
{
    $stmt = db()->prepare('SELECT * FROM subscriptions WHERE user_id = ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$userId]);
    $sub = $stmt->fetch();

    if (!$sub) {
        return ['plan' => 'free', 'status' => 'active', 'expires_at' => null];
    }

    // Auto-expire if past expiry date
    if ($sub['plan'] !== 'free' && $sub['expires_at'] && strtotime($sub['expires_at']) < time() && $sub['status'] === 'active') {
        $upd = db()->prepare("UPDATE subscriptions SET status = 'expired' WHERE id = ?");
        $upd->execute([$sub['id']]);
        $sub['status'] = 'expired';
    }

    return $sub;
}

function is_premium(int $userId): bool
{
    $sub = get_subscription($userId);
    return in_array($sub['plan'], ['monthly', 'yearly'], true) && $sub['status'] === 'active';
}

function count_user_invoices(int $userId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM invoices WHERE user_id = ?');
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

function can_create_invoice(int $userId): bool
{
    if (is_premium($userId)) {
        return true;
    }
    return count_user_invoices($userId) < FREE_PLAN_INVOICE_LIMIT;
}

// ---------------------------------------------------------------
// Misc
// ---------------------------------------------------------------
function generate_invoice_number(int $userId): string
{
    $stmt = db()->prepare('SELECT invoice_prefix FROM settings WHERE user_id = ?');
    $stmt->execute([$userId]);
    $prefix = $stmt->fetchColumn() ?: 'INV-';

    $stmt = db()->prepare('SELECT COUNT(*) FROM invoices WHERE user_id = ?');
    $stmt->execute([$userId]);
    $count = (int) $stmt->fetchColumn() + 1;

    return $prefix . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
}

function redirect(string $path): void
{
    header('Location: ' . APP_URL . '/' . ltrim($path, '/'));
    exit;
}

function old(string $key, string $default = ''): string
{
    return e($_SESSION['old'][$key] ?? $default);
}

function format_money(float $amount, string $currency = 'USD'): string
{
    $symbols = ['USD' => '$', 'EUR' => '€', 'DZD' => 'DA', 'GBP' => '£'];
    $symbol = $symbols[$currency] ?? $currency . ' ';
    return $symbol . number_format($amount, 2);
}
