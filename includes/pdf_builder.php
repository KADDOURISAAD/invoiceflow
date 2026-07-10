<?php
/**
 * Reusable invoice PDF builder (used by invoice/pdf.php and invoice/email.php).
 */
require_once __DIR__ . '/../vendor/fpdf/fpdf.php';

class InvoicePDF extends FPDF
{
    public string $footerText = 'Thank you for your business.';

    function Footer()
    {
        $this->SetY(-22);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(120, 120, 120);
        $this->Cell(0, 6, $this->footerText, 0, 1, 'C');
        $this->Cell(0, 5, 'Page ' . $this->PageNo(), 0, 0, 'C');
    }
}

function money_fmt(string $sym, float $amount): string
{
    return $sym . number_format($amount, 2);
}

/** Truncate a string to $len chars, appending $suffix, without requiring the mbstring extension. */
function str_trim_width(string $text, int $len, string $suffix = '...'): string
{
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($text, 0, $len, $suffix);
    }
    return strlen($text) > $len ? substr($text, 0, $len - strlen($suffix)) . $suffix : $text;
}

function build_invoice_pdf(array $invoice, array $items, array $settings, array $user, bool $premium): InvoicePDF
{
    $currencySymbols = ['USD' => '$', 'EUR' => 'EUR ', 'DZD' => 'DA ', 'GBP' => 'GBP '];
    $sym = $currencySymbols[$invoice['currency']] ?? $invoice['currency'] . ' ';
    // $t = fn($s) => iconv('UTF-8', 'ISO-8859-1//TRANSLIT', (string) $s);
    $t = function (string $s): string {
    // Force valid UTF-8 first — strips/repairs invalid byte sequences
    $clean = mb_convert_encoding($s, 'UTF-8', 'UTF-8');

    // //IGNORE drops characters iconv can't handle instead of erroring
    $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $clean);

    return $converted !== false ? $converted : $clean;
};

    $pdf = new InvoicePDF('P', 'mm', 'A4');
    $pdf->AddPage();
    $pdf->SetMargins(15, 15, 15);

    $logoPath = !empty($settings['company_logo']) ? __DIR__ . '/../uploads/logo/' . $settings['company_logo'] : null;
    if ($logoPath && file_exists($logoPath)) {
        try {
            $pdf->Image($logoPath, 15, 15, 28);
        } catch (Exception $e) {
            $logoPath = null;
        }
    }
    $pdf->SetXY($logoPath ? 48 : 15, 15);

    $pdf->SetFont('Arial', 'B', 16);
    $pdf->SetTextColor(30, 27, 46);
    $pdf->Cell(100, 8, $t($settings['company_name'] ?? $user['full_name']), 0, 2);

    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(100, 100, 100);
    foreach (array_filter([$settings['company_address'] ?? '', $settings['company_email'] ?? '', $settings['company_phone'] ?? '', $settings['company_website'] ?? '']) as $line) {
        $pdf->SetX($logoPath ? 48 : 15);
        $pdf->Cell(100, 5, $t($line), 0, 2);
    }

    $pdf->SetXY(130, 15);
    $pdf->SetFont('Arial', 'B', 20);
    $pdf->SetTextColor(99, 102, 241);
    $pdf->Cell(65, 10, 'INVOICE', 0, 2, 'R');

    $pdf->SetX(130);
    $pdf->SetFont('Arial', '', 10);
    $pdf->SetTextColor(80, 80, 80);
    $pdf->Cell(65, 6, $invoice['invoice_number'], 0, 2, 'R');
    $pdf->SetX(130);
    $pdf->Cell(65, 6, 'Issued: ' . date('M j, Y', strtotime($invoice['issue_date'])), 0, 2, 'R');
    if ($invoice['due_date']) {
        $pdf->SetX(130);
        $pdf->Cell(65, 6, 'Due: ' . date('M j, Y', strtotime($invoice['due_date'])), 0, 2, 'R');
    }

    $pdf->SetXY(15, 55);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetTextColor(150, 150, 150);
    $pdf->Cell(0, 6, 'BILL TO', 0, 2);

    $pdf->SetFont('Arial', 'B', 12);
    $pdf->SetTextColor(30, 27, 46);
    $pdf->Cell(0, 6, $t($invoice['client_name']), 0, 2);

    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(100, 100, 100);
    foreach (array_filter([$invoice['client_company'], $invoice['client_email'], $invoice['client_phone'], $invoice['client_address']]) as $line) {
        $pdf->Cell(0, 5, $t($line), 0, 2);
    }

    $pdf->SetXY(15, 95);
    $pdf->SetFillColor(99, 102, 241);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('Arial', 'B', 9);
    $colWidths = [65, 20, 25, 20, 30];
    $pdf->Cell($colWidths[0], 9, ' Product', 0, 0, 'L', true);
    $pdf->Cell($colWidths[1], 9, 'Qty', 0, 0, 'C', true);
    $pdf->Cell($colWidths[2], 9, 'Unit Price', 0, 0, 'C', true);
    $pdf->Cell($colWidths[3], 9, 'Tax', 0, 0, 'C', true);
    $pdf->Cell($colWidths[4], 9, 'Total', 0, 1, 'C', true);

    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(40, 40, 40);
    $fill = false;
    foreach ($items as $item) {
        $pdf->SetFillColor(247, 247, 251);
        $rowLabel = $item['product_name'] . ($item['description'] ? ' - ' . $item['description'] : '');
        $pdf->Cell($colWidths[0], 8, ' ' . $t(str_trim_width($rowLabel, 42)), 0, 0, 'L', $fill);
        $pdf->Cell($colWidths[1], 8, rtrim(rtrim(number_format((float)$item['quantity'], 2), '0'), '.'), 0, 0, 'C', $fill);
        $pdf->Cell($colWidths[2], 8, money_fmt($sym, (float)$item['unit_price']), 0, 0, 'C', $fill);
        $pdf->Cell($colWidths[3], 8, $item['tax_percent'] . '%', 0, 0, 'C', $fill);
        $pdf->Cell($colWidths[4], 8, money_fmt($sym, (float)$item['line_total']), 0, 1, 'C', $fill);
        $fill = !$fill;
    }

    $pdf->Ln(4);
    $pdf->SetX(115);
    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(45, 7, 'Subtotal', 0, 0, 'L');
    $pdf->Cell(0, 7, money_fmt($sym, (float)$invoice['subtotal']), 0, 1, 'R');
    $pdf->SetX(115);
    $pdf->Cell(45, 7, 'Tax', 0, 0, 'L');
    $pdf->Cell(0, 7, money_fmt($sym, (float)$invoice['tax_total']), 0, 1, 'R');
    $pdf->SetX(115);
    $pdf->Cell(45, 7, 'Discount', 0, 0, 'L');
    $pdf->Cell(0, 7, '-' . money_fmt($sym, (float)$invoice['discount']), 0, 1, 'R');

    $pdf->SetX(115);
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->SetDrawColor(99, 102, 241);
    $pdf->Line(115, $pdf->GetY(), 195, $pdf->GetY());
    $pdf->Ln(2);
    $pdf->SetX(115);
    $pdf->Cell(45, 9, 'Grand Total', 0, 0, 'L');
    $pdf->SetTextColor(99, 102, 241);
    $pdf->Cell(0, 9, money_fmt($sym, (float)$invoice['grand_total']), 0, 1, 'R');

    if (!empty($invoice['notes'])) {
        $pdf->Ln(8);
        $pdf->SetX(15);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetTextColor(150, 150, 150);
        $pdf->Cell(0, 6, 'NOTES', 0, 2);
        $pdf->SetFont('Arial', '', 9);
        $pdf->SetTextColor(80, 80, 80);
        $pdf->MultiCell(0, 5, $t($invoice['notes']));
    }

    $pdf->footerText = $premium
        ? 'Thank you for your business.'
        : 'Thank you for your business.  |  Generated using InvoiceFlow Free';

    return $pdf;
}
