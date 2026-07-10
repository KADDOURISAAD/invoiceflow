<?php
require_once __DIR__ . '/../includes/functions.php';
attempt_remember_login();
$user = require_login();
$userId = (int) $user['id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('invoice/new.php');
}
csrf_verify();

if (!can_create_invoice($userId)) {
    flash('error', 'Free plan limit reached. Upgrade to Premium for unlimited invoices.');
    redirect('subscription/index.php');
}

// ---------------------------------------------------------------
// Handle logo upload (updates saved company settings)
// ---------------------------------------------------------------
$logoFilename = null;
if (!empty($_FILES['logo']['name']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
    $allowed = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $_FILES['logo']['tmp_name']);
    finfo_close($finfo);

    if (isset($allowed[$mime]) && $_FILES['logo']['size'] <= 2 * 1024 * 1024) {
        $ext = $allowed[$mime];
        $logoFilename = 'logo_' . $userId . '_' . time() . '.' . $ext;
        $destDir = __DIR__ . '/../uploads/logo/';
        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }
        move_uploaded_file($_FILES['logo']['tmp_name'], $destDir . $logoFilename);
    } else {
        flash('error', 'Logo must be PNG, JPG or WEBP under 2MB. Invoice saved without updating the logo.');
    }
}

// ---------------------------------------------------------------
// Sync company settings
// ---------------------------------------------------------------
$companyName    = trim($_POST['company_name'] ?? '');
$companyAddress = trim($_POST['company_address'] ?? '');
$companyEmail   = trim($_POST['company_email'] ?? '');
$companyPhone   = trim($_POST['company_phone'] ?? '');
$companyWebsite = trim($_POST['company_website'] ?? '');
$currency       = trim($_POST['currency'] ?? 'USD');

$stmt = db()->prepare('SELECT company_logo FROM settings WHERE user_id = ?');
$stmt->execute([$userId]);
$existingLogo = $stmt->fetchColumn();
$finalLogo = $logoFilename ?: $existingLogo;

$stmt = db()->prepare('UPDATE settings SET company_name=?, company_logo=?, company_address=?, company_email=?, company_phone=?, company_website=?, default_currency=? WHERE user_id=?');
$stmt->execute([$companyName, $finalLogo, $companyAddress, $companyEmail, $companyPhone, $companyWebsite, $currency, $userId]);

// ---------------------------------------------------------------
// Validate invoice fields
// ---------------------------------------------------------------
$errors = [];
$clientName = trim($_POST['client_name'] ?? '');
if ($clientName === '') {
    $errors[] = 'Client name is required.';
}

$itemNames  = $_POST['item_name'] ?? [];
$itemDescs  = $_POST['item_desc'] ?? [];
$itemQtys   = $_POST['item_qty'] ?? [];
$itemPrices = $_POST['item_price'] ?? [];
$itemTaxes  = $_POST['item_tax'] ?? [];

if (empty($itemNames)) {
    $errors[] = 'Add at least one product.';
}

if ($errors) {
    flash('error', implode(' ', $errors));
    redirect('invoice/new.php');
}

// ---------------------------------------------------------------
// Recompute totals server-side (never trust client JS totals)
// ---------------------------------------------------------------
$subtotal = 0.0;
$taxTotal = 0.0;
$items = [];

foreach ($itemNames as $i => $name) {
    $name = trim($name);
    if ($name === '') continue;

    $qty   = (float) ($itemQtys[$i] ?? 0);
    $price = (float) ($itemPrices[$i] ?? 0);
    $tax   = (float) ($itemTaxes[$i] ?? 0);

    $lineSubtotal = $qty * $price;
    $lineTax = $lineSubtotal * ($tax / 100);
    $lineTotal = $lineSubtotal + $lineTax;

    $subtotal += $lineSubtotal;
    $taxTotal += $lineTax;

    $items[] = [
        'product_name' => $name,
        'description'  => trim($itemDescs[$i] ?? ''),
        'quantity'     => $qty,
        'unit_price'   => $price,
        'tax_percent'  => $tax,
        'line_total'   => $lineTotal,
    ];
}

$discount = max(0, (float) ($_POST['discount'] ?? 0));
$grandTotal = max(0, $subtotal + $taxTotal - $discount);

// ---------------------------------------------------------------
// Insert invoice + items
// ---------------------------------------------------------------
db()->beginTransaction();
try {
    $stmt = db()->prepare('INSERT INTO invoices
        (user_id, invoice_number, client_name, client_company, client_email, client_phone, client_address,
         issue_date, due_date, currency, subtotal, tax_total, discount, grand_total, status, notes)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $stmt->execute([
        $userId,
        trim($_POST['invoice_number'] ?? generate_invoice_number($userId)),
        $clientName,
        trim($_POST['client_company'] ?? ''),
        trim($_POST['client_email'] ?? ''),
        trim($_POST['client_phone'] ?? ''),
        trim($_POST['client_address'] ?? ''),
        $_POST['issue_date'] ?? date('Y-m-d'),
        $_POST['due_date'] ?: null,
        $currency,
        $subtotal,
        $taxTotal,
        $discount,
        $grandTotal,
        'pending',
        trim($_POST['notes'] ?? ''),
    ]);
    $invoiceId = (int) db()->lastInsertId();

    $itemStmt = db()->prepare('INSERT INTO invoice_items (invoice_id, product_name, description, quantity, unit_price, tax_percent, line_total) VALUES (?,?,?,?,?,?,?)');
    foreach ($items as $item) {
        $itemStmt->execute([
            $invoiceId, $item['product_name'], $item['description'],
            $item['quantity'], $item['unit_price'], $item['tax_percent'], $item['line_total'],
        ]);
    }

    db()->commit();
} catch (Exception $e) {
    db()->rollBack();
    flash('error', 'Could not save invoice. Please try again.');
    redirect('invoice/new.php');
}

flash('success', 'Invoice ' . htmlspecialchars($_POST['invoice_number']) . ' created successfully.');

if (($_POST['action'] ?? '') === 'generate_pdf') {
    redirect('invoice/pdf.php?id=' . $invoiceId);
} else {
    redirect('invoice/view.php?id=' . $invoiceId);
}
