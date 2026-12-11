<?php
$title = $pageTitle;
$activeNav = $list['type'];
$formatMoney = static function ($amount): string {
	return number_format((float) $amount, 0, ',', ' ') . ' Ar';
};
$formatDate = static function ($date): string {
	$parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $date);
	return $parsed ? $parsed->format('d/m/Y') : (string) $date;
};
$basePath = '/admin/' . $list['type'];
$currentFilters = array_filter($list['filters'], static fn($value): bool => $value !== '');
$sortUrl = static function (string $key) use ($list, $currentFilters, $basePath): string {
	$params = $currentFilters;
	$params['sort'] = $key;
	$params['dir'] = $list['sort'] === $key && $list['direction'] === 'asc' ? 'desc' : 'asc';
	unset($params['page']);
	return $basePath . '?' . http_build_query($params);
};
$pageUrl = static function (int $page) use ($currentFilters, $basePath, $list): string {
	$params = $currentFilters;
	$params['sort'] = $list['sort'];
	$params['dir'] = $list['direction'];
	$params['page'] = $page;
	return $basePath . '?' . http_build_query($params);
};
$sortIndicator = static function (string $key) use ($list): string {
	if ($list['sort'] !== $key) {
		return '↕';
	}
	return $list['direction'] === 'asc' ? '↑' : '↓';
};
include __DIR__ . '/_header.php';
?>
<div class="page-heading list-heading">
	<div>
		<p class="eyebrow">GESTION DE LA PAPETERIE</p>
		<h1><?= $escape($pageTitle) ?></h1>
		<p>Recherchez, filtrez et triez les <?= strtolower($pageTitle) ?> de votre boutique.</p>
	</div>
	<span class="total-pill"><?= number_format($list['total'], 0, ',', ' ') ?> résultat<?= $list['total'] === 1 ? '' : 's' ?></span>
</div>

<?php if ($invalidDateFilter) { ?>
	<div class="admin-alert" role="alert">Une date de filtre est invalide. Utilisez le format année-mois-jour.</div>
<?php } ?>

<section class="panel list-panel">
	<form class="filters-form" method="get" action="<?= $basePath ?>">
		<div class="search-field">
			<label for="q">Recherche</label>
			<div class="search-input-wrap"><span aria-hidden="true">⌕</span><input id="q" name="q" type="search" value="<?= $escape($list['filters']['q']) ?>" placeholder="<?= $list['type'] === 'commandes' ? 'Référence, client…' : ($list['type'] === 'produits' ? 'Nom, référence, catégorie…' : 'Nom, e-mail, téléphone…') ?>"></div>
		</div>
		<?php if ($list['type'] === 'clients') { ?>
			<div class="filter-field">
				<label for="type">Type de client</label>
				<select id="type" name="type">
					<option value="">Tous les types</option>
					<?php foreach (['particulier' => 'Particulier', 'ecole' => 'École', 'entreprise' => 'Entreprise', 'association' => 'Association'] as $value => $label) { ?>
						<option value="<?= $value ?>" <?= $list['filters']['type'] === $value ? 'selected' : '' ?>><?= $escape($label) ?></option>
					<?php } ?>
				</select>
			</div>
		<?php } elseif ($list['type'] === 'produits') { ?>
			<div class="filter-field">
				<label for="category">Catégorie</label>
				<select id="category" name="category">
					<option value="">Toutes les catégories</option>
					<?php foreach ($list['categories'] as $category) { ?>
						<option value="<?= (int) $category['id'] ?>" <?= $list['filters']['category'] === (string) $category['id'] ? 'selected' : '' ?>><?= $escape($category['name']) ?></option>
					<?php } ?>
				</select>
			</div>
			<div class="filter-field">
				<label for="stock">État du stock</label>
				<select id="stock" name="stock">
					<option value="">Tous les stocks</option>
					<option value="low" <?= $list['filters']['stock'] === 'low' ? 'selected' : '' ?>>Stock bas</option>
					<option value="out" <?= $list['filters']['stock'] === 'out' ? 'selected' : '' ?>>Épuisé</option>
					<option value="inactive" <?= $list['filters']['stock'] === 'inactive' ? 'selected' : '' ?>>Inactif</option>
				</select>
			</div>
		<?php } else { ?>
			<div class="filter-field">
				<label for="status">Statut</label>
				<select id="status" name="status">
					<option value="">Tous les statuts</option>
					<?php foreach (['en_attente' => 'En attente', 'payee' => 'Payée', 'livree' => 'Livrée', 'annulee' => 'Annulée'] as $value => $label) { ?>
						<option value="<?= $value ?>" <?= $list['filters']['status'] === $value ? 'selected' : '' ?>><?= $escape($label) ?></option>
					<?php } ?>
				</select>
			</div>
			<div class="filter-field date-filter"><label for="from">Du</label><input id="from" name="from" type="date" value="<?= $escape($list['filters']['from']) ?>"></div>
			<div class="filter-field date-filter"><label for="to">Au</label><input id="to" name="to" type="date" value="<?= $escape($list['filters']['to']) ?>"></div>
		<?php } ?>
		<div class="filter-actions">
			<button class="filter-submit" type="submit">Appliquer</button>
			<a class="filter-reset" href="<?= $basePath ?>">Réinitialiser</a>
		</div>
	</form>

	<div class="list-meta">
		<span>Tri : <strong><?= $escape($list['sort']) ?></strong> · <strong><?= $list['direction'] === 'asc' ? 'croissant' : 'décroissant' ?></strong></span>
		<span>Page <?= $list['page'] ?> sur <?= $list['total_pages'] ?></span>
	</div>
	<div class="table-scroll">
		<table class="data-table admin-list-table">
			<?php if ($list['type'] === 'clients') { ?>
				<thead><tr>
					<th><a href="<?= $escape($sortUrl('name')) ?>">Nom <?= $sortIndicator('name') ?></a></th>
					<th><a href="<?= $escape($sortUrl('email')) ?>">E-mail <?= $sortIndicator('email') ?></a></th>
					<th>Téléphone</th>
					<th><a href="<?= $escape($sortUrl('type')) ?>">Type <?= $sortIndicator('type') ?></a></th>
					<th><a href="<?= $escape($sortUrl('created')) ?>">Ajouté le <?= $sortIndicator('created') ?></a></th>
				</tr></thead>
				<tbody>
					<?php if (!$list['rows']) { ?><tr><td class="empty-state" colspan="5">Aucun client ne correspond à ces critères.</td></tr><?php } ?>
					<?php foreach ($list['rows'] as $row) { ?>
						<tr><td><strong><?= $escape($row['name']) ?></strong></td><td><?= $escape($row['email'] ?: '—') ?></td><td><?= $escape($row['phone'] ?: '—') ?></td><td><span class="type-badge"><?= $escape(['particulier' => 'Particulier', 'ecole' => 'École', 'entreprise' => 'Entreprise', 'association' => 'Association'][$row['type']] ?? $row['type']) ?></span></td><td><?= $formatDate(substr($row['created_at'], 0, 10)) ?></td></tr>
					<?php } ?>
				</tbody>
			<?php } elseif ($list['type'] === 'produits') { ?>
				<thead><tr>
					<th><a href="<?= $escape($sortUrl('sku')) ?>">Référence <?= $sortIndicator('sku') ?></a></th>
					<th><a href="<?= $escape($sortUrl('name')) ?>">Produit <?= $sortIndicator('name') ?></a></th>
					<th><a href="<?= $escape($sortUrl('category')) ?>">Catégorie <?= $sortIndicator('category') ?></a></th>
					<th><a href="<?= $escape($sortUrl('price')) ?>">Prix unitaire <?= $sortIndicator('price') ?></a></th>
					<th><a href="<?= $escape($sortUrl('stock')) ?>">Stock <?= $sortIndicator('stock') ?></a></th>
					<th>Action</th>
				</tr></thead>
				<tbody>
					<?php if (!$list['rows']) { ?><tr><td class="empty-state" colspan="6">Aucun produit ne correspond à ces critères.</td></tr><?php } ?>
					<?php foreach ($list['rows'] as $row) { ?>
						<tr>
							<td><span class="sku-value"><?= $escape($row['sku']) ?></span></td>
							<td><strong><?= $escape($row['name']) ?></strong><?= (int) $row['is_active'] === 0 ? '<span class="inactive-note">Inactif</span>' : '' ?></td>
							<td><?= $escape($row['category_name']) ?></td>
							<td><?= $formatMoney($row['unit_price']) ?></td>
							<td><span class="stock-value <?= (int) $row['stock_qty'] <= (int) $row['min_stock'] ? 'stock-low' : '' ?>"><?= number_format($row['stock_qty'], 0, ',', ' ') ?></span></td>
							<td><a class="table-action" href="/products/<?= (int) $row['id'] ?>">Détails <span aria-hidden="true">→</span></a></td>
						</tr>
					<?php } ?>
				</tbody>
			<?php } else { ?>
				<thead><tr>
					<th><a href="<?= $escape($sortUrl('reference')) ?>">Référence <?= $sortIndicator('reference') ?></a></th>
					<th><a href="<?= $escape($sortUrl('customer')) ?>">Client <?= $sortIndicator('customer') ?></a></th>
					<th><a href="<?= $escape($sortUrl('date')) ?>">Date <?= $sortIndicator('date') ?></a></th>
					<th><a href="<?= $escape($sortUrl('status')) ?>">Statut <?= $sortIndicator('status') ?></a></th>
					<th><a href="<?= $escape($sortUrl('total')) ?>">Montant <?= $sortIndicator('total') ?></a></th>
					<th>Action</th>
				</tr></thead>
				<tbody>
					<?php if (!$list['rows']) { ?><tr><td class="empty-state" colspan="6">Aucune commande ne correspond à ces critères.</td></tr><?php } ?>
					<?php foreach ($list['rows'] as $row) { ?>
						<tr>
							<td><strong class="order-reference"><?= $escape($row['reference']) ?></strong><small class="row-subtitle">Saisie par <?= $escape($row['user_name']) ?></small></td>
							<td><?= $escape($row['customer_name']) ?></td>
							<td><?= $formatDate($row['order_date']) ?></td>
							<td><span class="status-badge status-<?= $escape($row['status']) ?>"><?= $escape(['en_attente' => 'En attente', 'payee' => 'Payée', 'livree' => 'Livrée', 'annulee' => 'Annulée'][$row['status']] ?? $row['status']) ?></span></td>
							<td><strong><?= $formatMoney($row['total_amount']) ?></strong></td>
							<td><a class="table-action" href="/orders/<?= (int) $row['id'] ?>">Détails <span aria-hidden="true">→</span></a></td>
						</tr>
					<?php } ?>
				</tbody>
			<?php } ?>
		</table>
	</div>
	<div class="pagination">
		<span><?= $list['total'] === 0 ? 0 : (($list['page'] - 1) * $list['per_page']) + 1 ?>–<?= min($list['page'] * $list['per_page'], $list['total']) ?> sur <?= number_format($list['total'], 0, ',', ' ') ?></span>
		<div class="pagination-actions">
			<?php if ($list['page'] > 1) { ?><a href="<?= $pageUrl($list['page'] - 1) ?>" aria-label="Page précédente">← Précédent</a><?php } else { ?><span class="is-disabled">← Précédent</span><?php } ?>
			<strong><?= $list['page'] ?></strong>
			<?php if ($list['page'] < $list['total_pages']) { ?><a href="<?= $pageUrl($list['page'] + 1) ?>" aria-label="Page suivante">Suivant →</a><?php } else { ?><span class="is-disabled">Suivant →</span><?php } ?>
		</div>
	</div>
</section>
<?php include __DIR__ . '/_footer.php'; ?>
