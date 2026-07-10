<?php
/**
 * Mailer helper — wraps PHPMailer for sending transactional emails.
 * Requires SMTP_* values in config/.env
 */
require_once __DIR__ . '/../vendor/phpmailer/Exception.php';
require_once __DIR__ . '/../vendor/phpmailer/PHPMailer.php';
require_once __DIR__ . '/../vendor/phpmailer/SMTP.php';
require_once __DIR__ . '/../config/app.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

/**
 * Send an HTML email. Returns true on success, false on failure (never throws).
 */
function send_email(string $toEmail, string $toName, string $subject, string $htmlBody): bool
{
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = env('SMTP_HOST', '');
        $mail->SMTPAuth   = true;
        $mail->Username   = env('SMTP_USER', '');
        $mail->Password   = env('SMTP_PASS', '');
        $mail->SMTPSecure = 'tls';
        $mail->Port       = (int) env('SMTP_PORT', 587);

        $mail->setFrom(env('SMTP_FROM', 'no-reply@invoiceflow.local'), env('SMTP_FROM_NAME', APP_NAME));
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->AltBody = strip_tags($htmlBody);

        $mail->send();
        return true;
    } catch (PHPMailerException $e) {
        error_log('Mailer error: ' . $mail->ErrorInfo);
        return false;
    }
}

function email_template(string $title, string $bodyHtml): string
{
    return '
    <div style="font-family:Segoe UI,Arial,sans-serif;max-width:560px;margin:0 auto;padding:32px;background:#F7F7FB;">
        <div style="background:linear-gradient(135deg,#6366F1,#8B5CF6);padding:24px;border-radius:14px 14px 0 0;text-align:center;">
            <span style="color:#fff;font-size:20px;font-weight:800;">' . e(APP_NAME) . '</span>
        </div>
        <div style="background:#fff;padding:32px;border-radius:0 0 14px 14px;">
            <h2 style="margin-top:0;color:#1E1B2E;">' . e($title) . '</h2>
            <div style="color:#374151;font-size:14px;line-height:1.6;">' . $bodyHtml . '</div>
        </div>
        <p style="text-align:center;color:#9CA3AF;font-size:12px;margin-top:20px;">© ' . date('Y') . ' ' . e(APP_NAME) . '. All rights reserved.</p>
    </div>';
}
