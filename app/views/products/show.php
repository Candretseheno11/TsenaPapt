<a class="back-link" href="/products">← Retour aux produits</a>

<div class="page-head">
  <h1><?= e($product['name']) ?></h1>
</div>

<dl class="details">
  <dt>Référence</dt><dd><?= e($product['sku']) ?></dd>
  <dt>Catégorie</dt><dd><?= e($product['category_name']) ?></dd>
  <?php if ($product['description'] !== null && $product['description'] !== ''): ?>
    <dt>Description</dt><dd><?= nl2br(e($product['description'])) ?></dd>
  <?php endif; ?>
  <dt>Prix</dt><dd><?= e(money($product['unit_price'])) ?></dd>
  <dt>Stock disponible</dt><dd><?= (int) $product['stock_qty'] ?></dd>
  <dt>Seuil minimal</dt><dd><?= (int) $product['min_stock'] ?></dd>
</dl>
