<?php
$pageUrl = static function (int $page) use ($filters): string {
	$params = array_filter($filters, static fn($value): bool => $value !== '');
	$params['page'] = $page;
	return '/products?' . http_build_query($params);
};
?>
<div class="page-heading list-heading">
	<div>
		<p class="eyebrow">CATALOGUE TSENAPAPT</p>
		<h1>Produits</h1>
		<p>Recherchez les références et vérifiez les disponibilités.</p>
	</div>
	<span class="total-pill"><?= number_format($products['total'], 0, ',', ' ') ?> résultat<?= $products['total'] === 1 ? '' : 's' ?></span>
</div>

<form class="filters" method="get" action="/products">
  <label>Recherche
    <input name="q" value="<?= e($filters['q']) ?>" placeholder="Nom ou référence">
  </label>
  <label>Catégorie
    <select name="category_id">
      <option value="">Toutes</option>
      <?php foreach ($categories as $category): ?>
        <option value="<?= (int) $category['id'] ?>" <?= (string) $category['id'] === $filters['category_id'] ? 'selected' : '' ?>>
          <?= e($category['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Stock
    <select name="stock">
      <option value="">Tous</option>
      <option value="low" <?= $filters['stock'] === 'low' ? 'selected' : '' ?>>Sous le seuil</option>
    </select>
  </label>
  <button type="submit">Filtrer</button>
</form>

<?php if (!$products): ?>
  <p>Aucun produit ne correspond à ces filtres.</p>
<?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Référence</th><th>Produit</th><th>Catégorie</th><th class="num">Prix</th><th class="num">Stock</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($products as $product): ?>
          <tr>
            <td><?= e($product['sku']) ?></td>
            <td><?= e($product['name']) ?></td>
            <td><?= e($product['category_name']) ?></td>
            <td class="num"><?= e(money($product['unit_price'])) ?></td>
            <td class="num"><?= (int) $product['stock_qty'] ?></td>
            <td><a class="button button-dark button-small" href="/products/<?= (int) $product['id'] ?>">Détails</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php if ($pagination['pages'] > 1): ?>
  <nav class="pagination" aria-label="Pagination des produits">
    <?php if ($pagination['page'] > 1): ?>
      <a class="button button-dark button-small" href="/products?<?= e(http_build_query(array_merge($filters, ['page' => $pagination['page'] - 1]))) ?>">Précédente</a>
    <?php endif; ?>
    <span>Page <?= (int) $pagination['page'] ?> sur <?= (int) $pagination['pages'] ?> · <?= (int) $pagination['total'] ?> produits</span>
    <?php if ($pagination['page'] < $pagination['pages']): ?>
      <a class="button button-dark button-small" href="/products?<?= e(http_build_query(array_merge($filters, ['page' => $pagination['page'] + 1]))) ?>">Suivante</a>
    <?php endif; ?>
  </nav>
<?php endif; ?>
