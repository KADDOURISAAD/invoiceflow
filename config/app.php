<?php
/**
 * App bootstrap: session, constants, security headers.
 * Include this at the top of every page.
 */
require_once __DIR__ . '/env.php';
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

define('APP_NAME', env('APP_NAME', 'InvoiceFlow'));
define('APP_URL', rtrim(env('APP_URL', 'http://localhost/invoiceflow'), '/'));
define('FREE_PLAN_INVOICE_LIMIT', 5);

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

date_default_timezone_set('Africa/Algiers');
