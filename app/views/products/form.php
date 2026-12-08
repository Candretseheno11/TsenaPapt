<?php
$value = static fn(string $key): string => e($product[$key] ?? '');
$error = static fn(string $key): string => isset($errors[$key]) ? '<p class="error">' . e($errors[$key]) . '</p>' : '';
?>
<h1>Ajouter un produit</h1>

<form method="post" action="/products/new">
  <?= csrf_field() ?>
  <label>Catégorie
    <select name="category_id" required>
      <option value="">Choisir une catégorie</option>
      <?php foreach ($categories as $category): ?>
        <option value="<?= (int) $category['id'] ?>" <?= (int) ($product['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>>
          <?= e($category['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </label><?= $error('category_id') ?>
  <label>Référence
    <input name="sku" maxlength="30" value="<?= $value('sku') ?>" required>
  </label><?= $error('sku') ?>
  <label>Nom
    <input name="name" maxlength="120" value="<?= $value('name') ?>" required>
  </label><?= $error('name') ?>
  <label>Description
    <textarea name="description" rows="3"><?= $value('description') ?></textarea>
  </label>
  <label>Prix (Ar)
    <input type="number" name="unit_price" min="0" step="1" value="<?= $value('unit_price') ?>" required>
  </label><?= $error('unit_price') ?>
  <label>Stock
    <input type="number" name="stock_qty" min="0" step="1" value="<?= $value('stock_qty') ?>" required>
  </label><?= $error('stock_qty') ?>
  <label>Seuil de stock bas
    <input type="number" name="min_stock" min="0" step="1" value="<?= $value('min_stock') ?>" required>
  </label><?= $error('min_stock') ?>
  <p><button type="submit">Ajouter</button> <a href="/products">Annuler</a></p>
</form>
