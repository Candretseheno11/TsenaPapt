<h1>Nouvelle commande</h1>
<?php if ($errors): ?>
  <p class="alert error" role="alert">La commande contient des erreurs, corrigez-les ci-dessous.</p>
<?php endif; ?>

<form method="post" action="/orders/new">
  <?= csrf_field() ?>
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
  <?php if (isset($errors['customer_id'])): ?><p class="error"><?= e($errors['customer_id']) ?></p><?php endif; ?>

  <fieldset>
    <legend>Produits</legend>
    <?php
    $lines = $old['lines'] ?: array_fill(0, 5, ['product_id' => '', 'quantity' => '']);
    foreach ($lines as $line):
    ?>
      <div class="filters">
        <label>Produit
          <select name="product_id[]">
            <option value="">Choisir un produit</option>
            <?php foreach ($products as $product): ?>
              <option value="<?= (int) $product['id'] ?>" <?= (string) ($line['product_id'] ?? '') === (string) $product['id'] ? 'selected' : '' ?>>
                <?= e($product['name']) ?> — <?= e(money($product['unit_price'])) ?> (stock : <?= (int) $product['stock_qty'] ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Quantité
          <input type="number" name="quantity[]" min="1" value="<?= e($line['quantity'] ?? '') ?>">
        </label>
      </div>
    <?php endforeach; ?>
  </fieldset>
  <?php if (isset($errors['lines'])): ?><p class="error"><?= e($errors['lines']) ?></p><?php endif; ?>

  <label>Note
    <textarea name="note" rows="3"><?= e($old['note'] ?? '') ?></textarea>
  </label>
  <p><button type="submit">Enregistrer la commande</button> <a href="/products">Annuler</a></p>
</form>
