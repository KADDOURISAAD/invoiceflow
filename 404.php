<?php
require_once __DIR__ . '/includes/functions.php';
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>404 — Page Not Found</title>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card" style="text-align:center;">
        <div style="font-size:56px;font-weight:800;background:linear-gradient(135deg,#6366F1,#8B5CF6);-webkit-background-clip:text;background-clip:text;color:transparent;">404</div>
        <h2>Page not found</h2>
        <p style="color:var(--text-muted);">The page you're looking for doesn't exist or has moved.</p>
        <a href="<?= APP_URL ?>/" class="btn btn-primary">Back to Home</a>
    </div>
</div>
</body>
</html>
