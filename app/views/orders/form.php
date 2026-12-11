<div class="page-heading">
	<div>
		<p class="eyebrow">ESPACE PERSONNEL</p>
		<h1>Nouvelle commande</h1>
		<p>Sélectionnez les articles et les quantités souhaitées.</p>
	</div>
</div>

<?php if ($errors): ?>
  <p class="alert error" role="alert">La commande contient des erreurs, corrigez-les ci-dessous.</p>
<?php endif; ?>

<form class="form role-form" method="post" action="/orders/new">
  <?= csrf_field() ?>

  <div class="field">
    <?php if ($fixedCustomer !== null): ?>
      <span>Client</span>
      <p><?= e($fixedCustomer['name']) ?></p>
    <?php else: ?>
      <label>Client
        <select name="customer_id" required>
          <option value="">Choisir un client</option>
          <?php foreach ($customers as $customer): ?>
            <option value="<?= (int) $customer['id'] ?>" <?= (int) ($old['customer_id'] ?? 0) === (int) $customer['id'] ? 'selected' : '' ?>>
              <?= e($customer['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
    <?php endif; ?>
    <?php if (isset($errors['customer_id'])): ?><p class="error"><?= e($errors['customer_id']) ?></p><?php endif; ?>
  </div>

  <fieldset class="order-lines">
    <legend>Produits</legend>
    <div class="order-line order-line-head" aria-hidden="true"><span>Produit</span><span>Quantité</span></div>
    <?php
    $lines = $old['lines'] ?: [['product_id' => '', 'quantity' => '']];
    $n = 0;
    foreach ($lines as $line):
      $n++;
    ?>
      <div class="order-line">
        <label><span class="line-label">Produit, ligne <?= $n ?></span>
          <select name="product_id[]">
            <option value="">Choisir un produit</option>
            <?php foreach ($products as $product): ?>
              <option value="<?= (int) $product['id'] ?>" data-price="<?= (int) $product['unit_price'] ?>" <?= (string) ($line['product_id'] ?? '') === (string) $product['id'] ? 'selected' : '' ?>>
                <?= e($product['name']) ?> — <?= e(money($product['unit_price'])) ?> (stock : <?= (int) $product['stock_qty'] ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <label><span class="line-label">Quantité, ligne <?= $n ?></span>
          <input type="number" name="quantity[]" min="1" value="<?= e($line['quantity'] ?? '') ?>">
        </label>
      </div>
    <?php endforeach; ?>
    <?php if (isset($errors['lines'])): ?><p class="error"><?= e($errors['lines']) ?></p><?php endif; ?>
    <button class="button button-dark button-small" type="button" id="add-order-line">+ Ajouter une ligne</button>
    <template id="order-line-template">
      <div class="order-line">
        <label><span class="line-label">Produit, ligne</span>
          <select name="product_id[]">
            <option value="">Choisir un produit</option>
            <?php foreach ($products as $product): ?>
              <option value="<?= (int) $product['id'] ?>" data-price="<?= (int) $product['unit_price'] ?>">
                <?= e($product['name']) ?> — <?= e(money($product['unit_price'])) ?> (stock : <?= (int) $product['stock_qty'] ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <label><span class="line-label">Quantité, ligne</span>
          <input type="number" name="quantity[]" min="1" value="">
        </label>
      </div>
    </template>
  </fieldset>

  <div class="order-total">
    <strong>Total de la commande :</strong>
    <output id="order-total" data-currency="<?= e(currency()) ?>" aria-live="polite"><?= e(money(0)) ?></output>
  </div>

  <div class="field">
    <label>Note
      <textarea name="note" rows="3"><?= e($old['note'] ?? '') ?></textarea>
    </label>
  </div>

  <div class="form-actions">
    <button class="button button-primary" type="submit">Enregistrer la commande</button>
    <a class="text-link" href="/products">Annuler</a>
  </div>
</form>
<script src="/assets/order-form.js" nonce="<?= e(Flight::get('csp_nonce')) ?>" defer></script>