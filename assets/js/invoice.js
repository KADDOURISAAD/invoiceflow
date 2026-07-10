// Invoice builder: dynamic product rows + live total calculation
(function () {
  const tableBody = document.getElementById('itemsBody');
  const addBtn = document.getElementById('addItemBtn');
  const currencySelect = document.getElementById('currency');
  const discountInput = document.getElementById('discount');
  const logoInput = document.getElementById('logoInput');
  const logoPreview = document.getElementById('logoPreview');

  const subtotalEl = document.getElementById('subtotalVal');
  const taxEl = document.getElementById('taxVal');
  const discountEl = document.getElementById('discountVal');
  const grandEl = document.getElementById('grandVal');

  let rowIndex = tableBody ? tableBody.querySelectorAll('tr').length : 0;

  function currencySymbol() {
    const map = { USD: '$', EUR: '€', DZD: 'DA', GBP: '£' };
    return map[currencySelect ? currencySelect.value : 'USD'] || '$';
  }

  function makeRow() {
    const tr = document.createElement('tr');
    tr.innerHTML =
      '<td><input type="text" name="item_name[]" class="form-control" placeholder="Product name" required></td>' +
      '<td><input type="text" name="item_desc[]" class="form-control" placeholder="Description"></td>' +
      '<td><input type="number" name="item_qty[]" class="form-control qty" value="1" min="0" step="0.01" required></td>' +
      '<td><input type="number" name="item_price[]" class="form-control price" value="0" min="0" step="0.01" required></td>' +
      '<td><input type="number" name="item_tax[]" class="form-control tax" value="0" min="0" max="100" step="0.01"></td>' +
      '<td class="line-total">' + currencySymbol() + '0.00</td>' +
      '<td><button type="button" class="remove-row" title="Remove">✕</button></td>';
    return tr;
  }

  function attachRowEvents(row) {
    row.querySelectorAll('.qty, .price, .tax').forEach(function (input) {
      input.addEventListener('input', calculateTotals);
    });
    const removeBtn = row.querySelector('.remove-row');
    if (removeBtn) {
      removeBtn.addEventListener('click', function () {
        if (tableBody.querySelectorAll('tr').length > 1) {
          row.remove();
          calculateTotals();
        } else {
          alert('At least one product line is required.');
        }
      });
    }
  }

  function calculateTotals() {
    let subtotal = 0;
    let taxTotal = 0;

    tableBody.querySelectorAll('tr').forEach(function (row) {
      const qty = parseFloat(row.querySelector('.qty')?.value) || 0;
      const price = parseFloat(row.querySelector('.price')?.value) || 0;
      const taxPct = parseFloat(row.querySelector('.tax')?.value) || 0;

      const lineSubtotal = qty * price;
      const lineTax = lineSubtotal * (taxPct / 100);
      const lineTotal = lineSubtotal + lineTax;

      subtotal += lineSubtotal;
      taxTotal += lineTax;

      const totalCell = row.querySelector('.line-total');
      if (totalCell) totalCell.textContent = currencySymbol() + lineTotal.toFixed(2);
    });

    const discount = parseFloat(discountInput ? discountInput.value : 0) || 0;
    const grandTotal = Math.max(subtotal + taxTotal - discount, 0);

    if (subtotalEl) subtotalEl.textContent = currencySymbol() + subtotal.toFixed(2);
    if (taxEl) taxEl.textContent = currencySymbol() + taxTotal.toFixed(2);
    if (discountEl) discountEl.textContent = currencySymbol() + discount.toFixed(2);
    if (grandEl) grandEl.textContent = currencySymbol() + grandTotal.toFixed(2);

    // Hidden fields synced for form submission
    document.getElementById('subtotal_field').value = subtotal.toFixed(2);
    document.getElementById('tax_field').value = taxTotal.toFixed(2);
    document.getElementById('grand_total_field').value = grandTotal.toFixed(2);
  }

  if (addBtn) {
    addBtn.addEventListener('click', function () {
      const row = makeRow();
      tableBody.appendChild(row);
      attachRowEvents(row);
      calculateTotals();
    });
  }

  if (tableBody) {
    tableBody.querySelectorAll('tr').forEach(attachRowEvents);
    calculateTotals();
  }

  if (currencySelect) currencySelect.addEventListener('change', calculateTotals);
  if (discountInput) discountInput.addEventListener('input', calculateTotals);

  if (logoInput && logoPreview) {
    logoInput.addEventListener('change', function () {
      const file = logoInput.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = function (e) { logoPreview.src = e.target.result; };
        reader.readAsDataURL(file);
      }
    });
  }
})();
