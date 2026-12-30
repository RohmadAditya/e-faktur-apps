(function () {
  'use strict';

  const form = document.querySelector('#invoiceForm');
  if (!form) return;

  const itemsBody = document.querySelector('#itemsBody');
  const addItemButton = document.querySelector('#addItemBtn');
  const invoiceNumber = document.querySelector('#invoiceNumber');
  const invoiceNumberPreview = document.querySelector('#invoiceNumberPreview');
  const currencyInput = document.querySelector('#currencySelect');
  const includeTaxInput = document.querySelector('#includeTax');
  const taxRateInput = document.querySelector('#taxRate');
  const subtotalValue = document.querySelector('#subtotalValue');
  const taxValue = document.querySelector('#taxValue');
  const totalValue = document.querySelector('#totalValue');
  const stickyTotalValue = document.querySelector('#stickyTotalValue');

  function formatCurrency(value) {
    const currency = currencyInput?.value || 'IDR';
    return new Intl.NumberFormat(currency === 'IDR' ? 'id-ID' : 'en-US', {
      style: 'currency',
      currency,
      minimumFractionDigits: currency === 'IDR' ? 0 : 2,
      maximumFractionDigits: currency === 'IDR' ? 0 : 2,
    }).format(Math.max(0, value || 0));
  }

  function getNumber(input) {
    const value = Number.parseFloat(input?.value);
    return Number.isFinite(value) && value > 0 ? value : 0;
  }

  function resizeTextarea(textarea) {
    textarea.style.height = 'auto';
    textarea.style.height = `${textarea.scrollHeight}px`;
  }

  function resizeAllTextareas() {
    form.querySelectorAll('textarea').forEach(resizeTextarea);
  }

  function roundMoney(amount) {
    const currency = currencyInput?.value || 'IDR';
    const factor = currency === 'USD' ? 100 : 1;
    return Math.round(amount * factor) / factor;
  }

  function getTotals() {
    const subtotal = [...itemsBody.querySelectorAll('.item-row')].reduce((sum, row) => {
      const qty = getNumber(row.querySelector('.item-quantity'));
      const price = getNumber(row.querySelector('.item-price'));
      return sum + roundMoney(qty * price);
    }, 0);

    const roundedSubtotal = roundMoney(subtotal);
    const taxRate = includeTaxInput?.checked ? Math.min(100, Math.max(0, getNumber(taxRateInput))) : 0;
    const tax = includeTaxInput?.checked ? roundMoney((roundedSubtotal * taxRate) / 100) : 0;
    return { subtotal: roundedSubtotal, taxRate, tax, total: roundMoney(roundedSubtotal + tax) };
  }

  function reindexRows() {
    const rows = [...itemsBody.querySelectorAll('.item-row')];
    rows.forEach((row, index) => {
      row.querySelector('.row-number').textContent = index + 1;
      const desc = row.querySelector('.item-description');
      const qty = row.querySelector('.item-quantity');
      const price = row.querySelector('.item-price');

      if (desc) desc.name = `items[${index}][description]`;
      if (qty) qty.name = `items[${index}][quantity]`;
      if (price) price.name = `items[${index}][unit_price]`;
    });
  }

  function updateRows() {
    reindexRows();
    [...itemsBody.querySelectorAll('.item-row')].forEach((row) => {
      const qty = getNumber(row.querySelector('.item-quantity'));
      const price = getNumber(row.querySelector('.item-price'));
      row.querySelector('.item-amount').textContent = formatCurrency(roundMoney(qty * price));
    });
  }

  function updateSummary() {
    const { subtotal, tax, total } = getTotals();
    const formattedTotal = formatCurrency(total);
    subtotalValue.textContent = formatCurrency(subtotal);
    taxValue.textContent = formatCurrency(tax);
    totalValue.textContent = formattedTotal;
    if (stickyTotalValue) {
      stickyTotalValue.textContent = formattedTotal;
    }
  }

  function updateTaxControl() {
    if (!taxRateInput || !includeTaxInput) return;
    taxRateInput.disabled = !includeTaxInput.checked;
    updateSummary();
  }

  function updateInvoiceNumberPreview() {
    if (!invoiceNumberPreview || !invoiceNumber) return;
    invoiceNumberPreview.textContent = invoiceNumber.value.trim() || '—';
  }

  function refreshInvoice() {
    updateRows();
    updateSummary();
    updateInvoiceNumberPreview();
  }

  function addItem() {
    const index = itemsBody.querySelectorAll('.item-row').length;
    const row = document.createElement('tr');
    row.className = 'item-row';
    row.innerHTML = `
      <td class="row-number">${index + 1}</td>
      <td class="item-cell-desc" data-label="Nama jasa / pekerjaan"><input class="item-description" name="items[${index}][description]" type="text" placeholder="Nama jasa / pekerjaan" required /></td>
      <td class="item-cell-qty" data-label="Kuantitas"><input class="item-quantity" name="items[${index}][quantity]" type="number" min="0.01" step="0.01" value="1" aria-label="Kuantitas" inputmode="decimal" required /></td>
      <td class="item-cell-price" data-label="Harga satuan"><input class="item-price" name="items[${index}][unit_price]" type="number" min="0" step="any" value="0" aria-label="Harga satuan" inputmode="decimal" required /></td>
      <td class="item-amount" data-label="Jumlah">${formatCurrency(0)}</td>
      <td class="action-column"><button class="remove-item" type="button" aria-label="Hapus item">&times;</button></td>
    `;
    itemsBody.appendChild(row);
    row.querySelector('.item-description')?.focus();
    refreshInvoice();
  }

  function removeItem(button) {
    const rows = itemsBody.querySelectorAll('.item-row');
    if (rows.length === 1) {
      rows[0].querySelector('.item-description').value = '';
      rows[0].querySelector('.item-quantity').value = '1';
      rows[0].querySelector('.item-price').value = '0';
    } else {
      button.closest('.item-row')?.remove();
    }
    refreshInvoice();
  }

  addItemButton?.addEventListener('click', addItem);
  itemsBody.addEventListener('input', refreshInvoice);
  itemsBody.addEventListener('click', (event) => {
    const removeButton = event.target.closest('.remove-item');
    if (removeButton) removeItem(removeButton);
  });

  includeTaxInput?.addEventListener('change', updateTaxControl);
  taxRateInput?.addEventListener('input', updateSummary);
  currencyInput?.addEventListener('change', refreshInvoice);
  invoiceNumber?.addEventListener('input', updateInvoiceNumberPreview);

  if (window.jQuery && currencyInput) {
    window.jQuery(currencyInput).on('change', refreshInvoice);
  }

  form.querySelectorAll('textarea').forEach((textarea) => {
    textarea.addEventListener('input', () => resizeTextarea(textarea));
  });

  updateTaxControl();
  resizeAllTextareas();
  refreshInvoice();
})();
