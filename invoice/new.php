<?php
require_once __DIR__ . '/../includes/functions.php';
attempt_remember_login();
$user = require_login();
$userId = (int) $user['id'];

if (!can_create_invoice($userId)) {
    flash('error', 'You have reached the Free plan limit of ' . FREE_PLAN_INVOICE_LIMIT . ' invoices. Upgrade to Premium for unlimited invoices.');
    redirect('subscription/index.php');
}

$stmt = db()->prepare('SELECT * FROM settings WHERE user_id = ?');
$stmt->execute([$userId]);
$settings = $stmt->fetch() ?: [];

$invoiceNumber = generate_invoice_number($userId);

$pageTitle = 'New Invoice';
$active = 'new_invoice';
require __DIR__ . '/../includes/header.php';
?>

<form method="POST" action="<?= APP_URL ?>/invoice/save.php" enctype="multipart/form-data" id="invoiceForm">
<?= csrf_field() ?>

<div class="card builder-section">
    <h3>🏢 Company Information</h3>
    <div class="form-row">
        <div class="form-group">
            <label>Company Name</label>
            <input type="text" name="company_name" class="form-control" value="<?= e($settings['company_name'] ?? $user['full_name']) ?>" required>
        </div>
        <div class="form-group">
            <label>Company Logo</label>
            <div class="logo-upload">
                <img id="logoPreview" class="logo-preview" src="<?= !empty($settings['company_logo']) ? APP_URL . '/uploads/logo/' . e($settings['company_logo']) : APP_URL . '/assets/images/logo-placeholder.png' ?>" alt="Logo preview">
                <input type="file" name="logo" id="logoInput" accept="image/png,image/jpeg,image/webp">
            </div>
        </div>
    </div>
    <div class="form-row">
        <div class="form-group"><label>Address</label><input type="text" name="company_address" class="form-control" value="<?= e($settings['company_address'] ?? '') ?>"></div>
        <div class="form-group"><label>Email</label><input type="email" name="company_email" class="form-control" value="<?= e($settings['company_email'] ?? $user['email']) ?>"></div>
    </div>
    <div class="form-row">
        <div class="form-group"><label>Phone</label><input type="text" name="company_phone" class="form-control" value="<?= e($settings['company_phone'] ?? '') ?>"></div>
        <div class="form-group"><label>Website</label><input type="text" name="company_website" class="form-control" value="<?= e($settings['company_website'] ?? '') ?>"></div>
    </div>
</div>

<div class="card builder-section">
    <h3>👤 Client Information</h3>
    <div class="form-row">
        <div class="form-group"><label>Client Name</label><input type="text" name="client_name" class="form-control" required></div>
        <div class="form-group"><label>Company</label><input type="text" name="client_company" class="form-control"></div>
    </div>
    <div class="form-row">
        <div class="form-group"><label>Email</label><input type="email" name="client_email" class="form-control"></div>
        <div class="form-group"><label>Phone</label><input type="text" name="client_phone" class="form-control"></div>
    </div>
    <div class="form-group"><label>Address</label><input type="text" name="client_address" class="form-control"></div>
</div>

<div class="card builder-section">
    <h3>📄 Invoice Details</h3>
    <div class="form-row">
        <div class="form-group"><label>Invoice Number</label><input type="text" name="invoice_number" class="form-control" value="<?= e($invoiceNumber) ?>" readonly></div>
        <div class="form-group"><label>Currency</label>
            <select name="currency" id="currency" class="form-control">
                <?php foreach (['USD' => 'USD ($)', 'EUR' => 'EUR (€)', 'DZD' => 'DZD (Algerian Dinar)', 'GBP' => 'GBP (£)'] as $code => $label): ?>
                <option value="<?= $code ?>" <?= ($settings['default_currency'] ?? 'USD') === $code ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="form-row">
        <div class="form-group"><label>Issue Date</label><input type="date" name="issue_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
        <div class="form-group"><label>Due Date</label><input type="date" name="due_date" class="form-control" value="<?= date('Y-m-d', strtotime('+14 days')) ?>"></div>
    </div>
</div>

<div class="card builder-section">
    <h3>📦 Products / Services</h3>
    <div class="table-wrapper">
        <table class="items-table">
            <thead>
            <tr><th>Product</th><th>Description</th><th style="width:80px;">Qty</th><th style="width:110px;">Unit Price</th><th style="width:80px;">Tax %</th><th style="width:100px;">Total</th><th></th></tr>
            </thead>
            <tbody id="itemsBody">
                <tr>
                    <td><input type="text" name="item_name[]" class="form-control" placeholder="Product name" required></td>
                    <td><input type="text" name="item_desc[]" class="form-control" placeholder="Description"></td>
                    <td><input type="number" name="item_qty[]" class="form-control qty" value="1" min="0" step="0.01" required></td>
                    <td><input type="number" name="item_price[]" class="form-control price" value="0" min="0" step="0.01" required></td>
                    <td><input type="number" name="item_tax[]" class="form-control tax" value="0" min="0" max="100" step="0.01"></td>
                    <td class="line-total">$0.00</td>
                    <td><button type="button" class="remove-row" title="Remove">✕</button></td>
                </tr>
            </tbody>
        </table>
    </div>
    <button type="button" id="addItemBtn" class="btn btn-secondary btn-sm" style="margin-top:12px;">+ Add Product</button>

    <div class="totals-box">
        <div class="form-group">
            <label>Discount (flat amount)</label>
            <input type="number" name="discount" id="discount" class="form-control" value="0" min="0" step="0.01">
        </div>
        <div class="totals-row"><span>Subtotal</span><span id="subtotalVal">$0.00</span></div>
        <div class="totals-row"><span>Tax</span><span id="taxVal">$0.00</span></div>
        <div class="totals-row"><span>Discount</span><span id="discountVal">$0.00</span></div>
        <div class="totals-row grand"><span>Grand Total</span><span id="grandVal">$0.00</span></div>
    </div>

    <input type="hidden" name="subtotal" id="subtotal_field" value="0">
    <input type="hidden" name="tax_total" id="tax_field" value="0">
    <input type="hidden" name="grand_total" id="grand_total_field" value="0">
</div>

<div class="card builder-section">
    <h3>📝 Notes</h3>
    <textarea name="notes" class="form-control" rows="3" placeholder="Thank you for your business."></textarea>
</div>

<div style="display:flex;gap:12px;justify-content:flex-end;">
    <button type="submit" name="action" value="save" class="btn btn-secondary">Save Invoice</button>
    <button type="submit" name="action" value="generate_pdf" class="btn btn-primary">Generate PDF</button>
</div>

</form>

<?php
$extraScripts = ['assets/js/invoice.js'];
require __DIR__ . '/../includes/footer.php';
?>
