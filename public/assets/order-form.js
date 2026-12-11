const addOrderLineButton = document.querySelector('#add-order-line');
const orderLineTemplate = document.querySelector('#order-line-template');
const orderLines = document.querySelector('.order-lines');
const orderTotal = document.querySelector('#order-total');

if (addOrderLineButton && orderLineTemplate && orderLines && orderTotal) {
  const updateOrderTotal = () => {
    const total = [...orderLines.querySelectorAll('.order-line:not(.order-line-head)')].reduce((sum, line) => {
      const product = line.querySelector('select[name="product_id[]"]');
      const quantity = line.querySelector('input[name="quantity[]"]').valueAsNumber;
      const unitPrice = Number(product.selectedOptions[0].dataset.price || 0);

      if (!Number.isSafeInteger(quantity) || quantity < 1 || !Number.isSafeInteger(unitPrice)) {
        return sum;
      }
      return sum + unitPrice * quantity;
    }, 0);

    orderTotal.textContent = `${new Intl.NumberFormat('fr-FR').format(total)} ${orderTotal.dataset.currency}`;
  };

  orderLines.addEventListener('input', updateOrderTotal);
  orderLines.addEventListener('change', updateOrderTotal);

  addOrderLineButton.addEventListener('click', () => {
    const newLine = orderLineTemplate.content.firstElementChild.cloneNode(true);
    const lineNumber = orderLines.querySelectorAll('.order-line:not(.order-line-head)').length + 1;
    const labels = newLine.querySelectorAll('.line-label');

    labels[0].textContent = `Produit, ligne ${lineNumber}`;
    labels[1].textContent = `Quantité, ligne ${lineNumber}`;
    addOrderLineButton.before(newLine);
    updateOrderTotal();
    newLine.querySelector('select').focus();
  });

  updateOrderTotal();
}
