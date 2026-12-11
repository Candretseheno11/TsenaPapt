<?php
$pageUrl = static function (int $page) use ($c): string {
	return '/customers/' . (int) $c['id'] . '?page=' . $page;
};
?>
<a class="back-link" href="/admin/clients">← Retour aux clients</a>

<div class="page-heading">
	<div>
		<p class="eyebrow">FICHIER CLIENTS</p>
		<h1><?= e($c['name']) ?></h1>
		<p><?= e(CustomerModel::TYPES[$c['type']] ?? $c['type']) ?></p>
	</div>
	<a class="panel-link" href="/orders/new?customer_id=<?= (int) $c['id'] ?>">+ Nouvelle commande</a>
</div>

<section class="panel detail-panel">
	<dl class="details">
		<dt>Type</dt><dd><?= e(CustomerModel::TYPES[$c['type']] ?? $c['type']) ?></dd>
		<dt>E-mail</dt><dd><?= e($c['email'] ?? 'Non renseigné') ?></dd>
		<dt>Téléphone</dt><dd><?= e($c['phone'] ?? 'Non renseigné') ?></dd>
		<dt>Adresse</dt><dd><?= e($c['address'] ?? 'Non renseignée') ?></dd>
		<?php if ($c['notes']) { ?><dt>Notes</dt><dd><?= nl2br(e($c['notes'])) ?></dd><?php } ?>
	</dl>
</section>

<section class="panel recent-panel detail-lines">
	<div class="panel-heading">
		<div><p class="eyebrow">ACTIVITÉ CLIENT</p><h2>Commandes</h2></div>
	</div>
	<?php if (!$orders['rows']) { ?>
		<p class="empty-state">Ce client n’a pas encore de commande.</p>
	<?php } else { ?>
		<div class="table-scroll">
			<table class="data-table">
				<thead><tr><th>Référence</th><th>Date</th><th>Statut</th><th class="align-right">Total</th></tr></thead>
				<tbody>
					<?php foreach ($orders['rows'] as $o) { ?>
						<tr>
							<td><a class="table-action" href="/orders/<?= (int) $o['id'] ?>"><?= e($o['reference']) ?></a></td>
							<td><?= e($o['order_date']) ?></td>
							<td><span class="status-badge status-<?= e($o['status']) ?>"><?= e(OrderModel::STATUSES[$o['status']] ?? $o['status']) ?></span></td>
							<td class="align-right"><?= e(money($o['total_amount'])) ?></td>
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
