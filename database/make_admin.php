<?php
/**
 * Run from the command line to make a user an admin:
 *   php database/make_admin.php you@example.com
 *
 * This script refuses to run over HTTP for security.
 */
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('This script can only be run from the command line.');
}

require_once __DIR__ . '/../config/db.php';

$email = $argv[1] ?? null;
if (!$email) {
    die("Usage: php make_admin.php user@example.com\n");
}

$stmt = db()->prepare('UPDATE users SET is_admin = 1 WHERE email = ?');
$stmt->execute([$email]);

if ($stmt->rowCount() > 0) {
    echo "✔ $email is now an admin.\n";
} else {
    echo "✘ No user found with email $email\n";
}
