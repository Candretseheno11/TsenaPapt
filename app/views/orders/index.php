<?php
$pageUrl = static function (int $page) use ($filters): string {
	$params = array_filter($filters, static fn($value): bool => $value !== '');
	$params['page'] = $page;
	return '/orders?' . http_build_query($params);
};
?>
<div class="page-heading list-heading">
	<div>
		<p class="eyebrow">SUIVI DES VENTES</p>
		<h1>Toutes les commandes</h1>
		<p>Consultez et traitez les commandes de la papeterie.</p>
	</div>
	<span class="total-pill"><?= number_format($orders['total'], 0, ',', ' ') ?> résultat<?= $orders['total'] === 1 ? '' : 's' ?></span>
</div>

<section class="panel list-panel">
	<form method="get" action="/orders" class="filters-form">
		<div class="filter-field">
			<label for="order-status">Statut</label>
			<select id="order-status" name="status">
				<option value="">Tous les statuts</option>
				<?php foreach ($statuses as $value => $label) { ?>
					<option value="<?= e($value) ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
				<?php } ?>
			</select>
		</div>
		<div class="filter-field">
			<label for="order-sort">Date de création</label>
			<select id="order-sort" name="sort">
				<?php foreach ($sorts as $value => $label) { ?>
					<option value="<?= e($value) ?>" <?= $filters['sort'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
				<?php } ?>
			</select>
		</div>
		<div class="filter-actions">
			<button class="filter-submit" type="submit">Filtrer</button>
			<a class="filter-reset" href="/orders">Réinitialiser</a>
		</div>
	</form>
	<?php if (!$orders['rows']) { ?>
		<p class="empty-state"><?= $filters['status'] === '' ? 'Aucune commande enregistrée.' : 'Aucune commande ne correspond à ce statut.' ?></p>
	<?php } else { ?>
		<div class="table-scroll">
			<table class="data-table admin-list-table">
				<thead>
					<tr><th>Référence</th><th>Client</th><th>Créée par</th><th>Statut</th><th>Date</th><th class="align-right">Total</th><th>Actions</th></tr>
				</thead>
				<tbody>
					<?php foreach ($orders['rows'] as $order) { ?>
						<tr>
							<td><a class="table-action" href="/orders/<?= (int) $order['id'] ?>"><?= e($order['reference']) ?></a></td>
							<td><?= e($order['customer_name']) ?></td>
							<td><?= e($order['user_name']) ?></td>
							<td><span class="status-badge status-<?= e($order['status']) ?>"><?= e(OrderModel::STATUSES[$order['status']] ?? $order['status']) ?></span></td>
							<td><?= e($order['order_date']) ?></td>
							<td class="align-right"><?= e(money($order['total_amount'])) ?></td>
							<td class="table-actions">
								<a class="table-action" href="/orders/<?= (int) $order['id'] ?>">Détails <span aria-hidden="true">→</span></a>
								<?php if ($order['status'] === 'en_attente') { ?>
									<form class="inline-form" method="post" action="/orders/<?= (int) $order['id'] ?>/approve">
										<?= csrf_field() ?>
										<button class="table-approve" type="submit" aria-label="Valider la commande <?= e($order['reference']) ?>">Valider</button>
									</form>
								<?php } ?>
								<?php if (current_user() !== null && current_user()['role'] === 'gestionnaire') { ?>
									<form class="inline-form" method="post" action="/orders/<?= (int) $order['id'] ?>/delete" onsubmit="return confirm('Placer cette commande dans la corbeille ?')">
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
		<span>Page <?= $orders['page'] ?> sur <?= $orders['pages'] ?></span>
		<div class="pagination-actions">
			<?php if ($orders['page'] > 1) { ?><a href="<?= e($pageUrl($orders['page'] - 1)) ?>" aria-label="Page précédente">← Précédent</a><?php } else { ?><span class="is-disabled">← Précédent</span><?php } ?>
			<strong><?= $orders['page'] ?></strong>
			<?php if ($orders['page'] < $orders['pages']) { ?><a href="<?= e($pageUrl($orders['page'] + 1)) ?>" aria-label="Page suivante">Suivant →</a><?php } else { ?><span class="is-disabled">Suivant →</span><?php } ?>
		</div>
	</div>
</section>
