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

<section class="panel list-panel">
	<form class="filters-form" method="get" action="/products">
		<div class="search-field">
			<label for="q">Recherche</label>
			<div class="search-input-wrap"><span aria-hidden="true">⌕</span><input id="q" name="q" type="search" value="<?= e($filters['q']) ?>" placeholder="Nom ou référence"></div>
		</div>
		<div class="filter-field">
			<label for="category-id">Catégorie</label>
			<select id="category-id" name="category_id">
				<option value="">Toutes</option>
				<?php foreach ($categories as $category) { ?>
					<option value="<?= (int) $category['id'] ?>" <?= (string) $category['id'] === $filters['category_id'] ? 'selected' : '' ?>>
						<?= e($category['name']) ?>
					</option>
				<?php } ?>
			</select>
		</div>
		<div class="filter-field">
			<label for="stock">Stock</label>
			<select id="stock" name="stock">
				<option value="">Tous</option>
				<option value="low" <?= $filters['stock'] === 'low' ? 'selected' : '' ?>>Sous le seuil</option>
			</select>
		</div>
		<div class="filter-actions">
			<button class="filter-submit" type="submit">Filtrer</button>
			<a class="filter-reset" href="/products">Réinitialiser</a>
		</div>
	</form>
	<?php if (!$products['rows']) { ?>
		<p class="empty-state">Aucun produit ne correspond à ces filtres.</p>
	<?php } else { ?>
		<div class="table-scroll">
			<table class="data-table admin-list-table">
				<thead><tr><th>Référence</th><th>Produit</th><th>Catégorie</th><th class="align-right">Prix</th><th class="align-right">Stock</th><th>Action</th></tr></thead>
				<tbody>
					<?php foreach ($products['rows'] as $product) { ?>
						<tr>
							<td><strong class="sku-value"><?= e($product['sku']) ?></strong></td>
							<td><strong><?= e($product['name']) ?></strong></td>
							<td><?= e($product['category_name']) ?></td>
							<td class="align-right"><?= e(money($product['unit_price'])) ?></td>
							<td class="align-right"><span class="stock-value"><?= (int) $product['stock_qty'] ?></span></td>
							<td class="table-actions">
								<a class="table-action" href="/products/<?= (int) $product['id'] ?>">Détails <span aria-hidden="true">→</span></a>
								<?php if (current_user() !== null && current_user()['role'] === 'gestionnaire') { ?>
									<form class="inline-form" method="post" action="/products/<?= (int) $product['id'] ?>/delete" onsubmit="return confirm('Placer ce produit dans la corbeille ?')">
										<?= csrf_field() ?>
										<button class="delete-button" type="submit">Supprimer</button>
									</form>
								<?php } ?>
							</td>
						</tr>
					<?php } ?>
				</tbody>
			</table>
		</div>
	<?php } ?>
	<div class="pagination">
		<span>Page <?= $products['page'] ?> sur <?= $products['pages'] ?></span>
		<div class="pagination-actions">
			<?php if ($products['page'] > 1) { ?><a href="<?= e($pageUrl($products['page'] - 1)) ?>" aria-label="Page précédente">← Précédent</a><?php } else { ?><span class="is-disabled">← Précédent</span><?php } ?>
			<strong><?= $products['page'] ?></strong>
			<?php if ($products['page'] < $products['pages']) { ?><a href="<?= e($pageUrl($products['page'] + 1)) ?>" aria-label="Page suivante">Suivant →</a><?php } else { ?><span class="is-disabled">Suivant →</span><?php } ?>
		</div>
	</div>
</section>
