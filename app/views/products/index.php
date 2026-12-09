<div class="page-heading list-heading">
	<div>
		<p class="eyebrow">CATALOGUE TSENAPAPT</p>
		<h1>Produits</h1>
		<p>Recherchez les références et vérifiez les disponibilités.</p>
	</div>
	<span class="total-pill"><?= number_format(count($products), 0, ',', ' ') ?> résultat<?= count($products) === 1 ? '' : 's' ?></span>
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
	<?php if (!$products) { ?>
		<p class="empty-state">Aucun produit ne correspond à ces filtres.</p>
	<?php } else { ?>
		<div class="table-scroll">
			<table class="data-table admin-list-table">
				<thead><tr><th>Référence</th><th>Produit</th><th>Catégorie</th><th class="align-right">Prix</th><th class="align-right">Stock</th><th>Action</th></tr></thead>
				<tbody>
					<?php foreach ($products as $product) { ?>
						<tr>
							<td><strong class="sku-value"><?= e($product['sku']) ?></strong></td>
							<td><strong><?= e($product['name']) ?></strong></td>
							<td><?= e($product['category_name']) ?></td>
							<td class="align-right"><?= e(money($product['unit_price'])) ?></td>
							<td class="align-right"><span class="stock-value"><?= (int) $product['stock_qty'] ?></span></td>
							<td><a class="table-action" href="/products/<?= (int) $product['id'] ?>">Détails <span aria-hidden="true">→</span></a></td>
						</tr>
					<?php } ?>
				</tbody>
			</table>
		</div>
	<?php } ?>
</section>
