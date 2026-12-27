// Line items for the invoice form: add, remove, and keep the totals honest
// while the user types. Money is displayed in EGP with two decimals here and
// converted to integer piastres on the server, so the browser never decides
// what the invoice is worth.
(function () {
  const table = document.getElementById('invoice-lines');
  if (!table) return;

  const body = table.querySelector('tbody');
  const addButton = document.querySelector('[data-add-line]');
  const discountInput = document.getElementById('discount');
  const subtotalCell = document.querySelector('[data-subtotal]');
  const discountCell = document.querySelector('[data-discount]');
  const totalCell = document.querySelector('[data-total]');

  let nextIndex = body.querySelectorAll('[data-line]').length;

  const money = (value) =>
    Number(value || 0).toLocaleString('en-EG', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  function recalc() {
    let subtotal = 0;

    body.querySelectorAll('[data-line]').forEach((row) => {
      const qty = Number(row.querySelector('[data-qty]').value || 0);
      const price = Number(row.querySelector('[data-price-input]').value || 0);
      const lineTotal = Math.round(qty * price * 100) / 100;
      row.querySelector('[data-line-total]').textContent = money(lineTotal);
      subtotal += lineTotal;
    });

    const discount = Math.min(Number(discountInput?.value || 0), subtotal);

    if (subtotalCell) subtotalCell.textContent = money(subtotal);
    if (discountCell) discountCell.textContent = money(discount);
    if (totalCell) totalCell.textContent = money(subtotal - discount);
  }

  function rowTemplate() {
    const row = body.querySelector('[data-line]');
    const clone = row.cloneNode(true);
    const index = nextIndex++;

    clone.querySelectorAll('select, input').forEach((field) => {
      field.name = field.name.replace(/items\[\d+]/, 'items[' + index + ']');
      if (field.matches('select')) field.selectedIndex = 0;
      if (field.matches('[data-qty]')) field.value = 1;
      if (field.matches('[data-price-input]')) field.value = '';
    });

    clone.querySelector('[data-line-total]').textContent = '0.00';

    return clone;
  }

  addButton?.addEventListener('click', () => {
    body.appendChild(rowTemplate());
    recalc();
  });

  body.addEventListener('click', (event) => {
    const remove = event.target.closest('[data-remove-line]');
    if (!remove) return;

    if (body.querySelectorAll('[data-line]').length === 1) {
      body.querySelectorAll('[data-line] select, [data-line] input').forEach((field) => {
        if (field.matches('select')) field.selectedIndex = 0;
        else if (field.matches('[data-qty]')) field.value = 1;
        else field.value = '';
      });
    } else {
      remove.closest('[data-line]').remove();
    }

    recalc();
  });

  body.addEventListener('change', (event) => {
    const select = event.target.closest('[data-product]');
    if (!select) return;

    const option = select.selectedOptions[0];
    const row = select.closest('[data-line]');
    const priceInput = row.querySelector('[data-price-input]');

    if (option?.dataset.price && !priceInput.value) {
      priceInput.value = option.dataset.price;
    }

    recalc();
  });

  body.addEventListener('input', recalc);
  discountInput?.addEventListener('input', recalc);

  recalc();
})();
