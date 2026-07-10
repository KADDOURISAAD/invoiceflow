<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/pdf_builder.php';
require_once __DIR__ . '/../includes/mailer.php';
attempt_remember_login();
$user = require_login();
$userId = (int) $user['id'];

if (!is_premium($userId)) {
    flash('error', 'Emailing invoices to clients is a Premium feature.');
    redirect('subscription/index.php');
}

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM invoices WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $userId]);
$invoice = $stmt->fetch();

if (!$invoice) {
    flash('error', 'Invoice not found.');
    redirect('invoice/list.php');
}

if (empty($invoice['client_email'])) {
    flash('error', 'This invoice has no client email address on file.');
    redirect('invoice/view.php?id=' . $id);
}

$stmt = db()->prepare('SELECT * FROM invoice_items WHERE invoice_id = ?');
$stmt->execute([$id]);
$items = $stmt->fetchAll();

$stmt = db()->prepare('SELECT * FROM settings WHERE user_id = ?');
$stmt->execute([$userId]);
$settings = $stmt->fetch() ?: [];

$pdf = build_invoice_pdf($invoice, $items, $settings, $user, true);
$pdfContent = $pdf->Output('S'); // return as string

// Send via PHPMailer directly here so we can attach the PDF
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

$mail = new PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host       = env('SMTP_HOST', '');
    $mail->SMTPAuth   = true;
    $mail->Username   = env('SMTP_USER', '');
    $mail->Password   = env('SMTP_PASS', '');
    $mail->SMTPSecure = 'tls';
    $mail->Port       = (int) env('SMTP_PORT', 587);

    $mail->setFrom(env('SMTP_FROM', 'no-reply@invoiceflow.local'), $settings['company_name'] ?? $user['full_name']);
    $mail->addAddress($invoice['client_email'], $invoice['client_name']);
    $mail->addStringAttachment($pdfContent, 'Invoice-' . $invoice['invoice_number'] . '.pdf');
    $mail->isHTML(true);
    $mail->Subject = 'Invoice ' . $invoice['invoice_number'] . ' from ' . ($settings['company_name'] ?? $user['full_name']);
    $mail->Body = email_template(
        'New invoice: ' . e($invoice['invoice_number']),
        '<p>Hi ' . e($invoice['client_name']) . ',</p>
         <p>Please find attached invoice <strong>' . e($invoice['invoice_number']) . '</strong> for ' . e(format_money((float)$invoice['grand_total'], $invoice['currency'])) . '.</p>
         <p>Thank you for your business.</p>'
    );
    $mail->send();
    flash('success', 'Invoice emailed to ' . $invoice['client_email'] . '.');
} catch (PHPMailerException $e) {
    flash('error', 'Could not send email. Check SMTP settings in config/.env — ' . $mail->ErrorInfo);
}

redirect('invoice/view.php?id=' . $id);
