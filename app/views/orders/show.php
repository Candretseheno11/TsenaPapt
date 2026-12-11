<a class="back-link" href="/orders">← Retour aux commandes</a>

<div class="page-heading">
	<div>
		<p class="eyebrow">SUIVI DES VENTES</p>
		<h1>Commande <?= e($o['reference']) ?></h1>
		<p><?= e($o['customer_name']) ?> · <?= e($o['order_date']) ?></p>
	</div>
	<span class="status-badge status-<?= e($o['status']) ?>"><?= e(OrderModel::STATUSES[$o['status']] ?? $o['status']) ?></span>
</div>

<?php if (current_user() !== null && in_array(current_user()['role'], ['gestionnaire', 'administrateur'], true)) { ?>
	<div class="delete-actions">
		<?php if (!empty($transitions)) { ?>
			<form class="inline-form" method="post" action="/orders/<?= (int) $o['id'] ?>/status" style="display:flex;gap:8px;align-items:center;">
				<?= csrf_field() ?>
				<label for="status" class="muted">Changer le statut</label>
				<select id="status" name="status">
					<?php foreach ($transitions as $status) { ?>
						<option value="<?= e($status) ?>"><?= e(OrderModel::STATUSES[$status] ?? $status) ?></option>
					<?php } ?>
				</select>
				<button class="button button-primary" type="submit">Appliquer</button>
			</form>
		<?php } ?>
		<form class="inline-form" method="post" action="/orders/<?= (int) $o['id'] ?>/delete" onsubmit="return confirm('Placer cette commande dans la corbeille ?')">
			<?= csrf_field() ?>
			<button class="delete-button" type="submit">Supprimer</button>
		</form>
		<?php if (current_user()['role'] === 'administrateur') { ?>
			<form class="inline-form" method="post" action="/orders/<?= (int) $o['id'] ?>/purge" onsubmit="return confirm('Supprimer définitivement cette commande et ses lignes ? Cette action est irréversible.')">
				<?= csrf_field() ?>
				<button class="delete-button delete-button-permanent" type="submit">Supprimer définitivement</button>
			</form>
		<?php } ?>
	</div>
<?php } ?>

<section class="panel detail-panel">
	<dl class="details">
		<dt>Client</dt><dd><?= e($o['customer_name']) ?></dd>
		<dt>Statut</dt><dd><span class="status-badge status-<?= e($o['status']) ?>"><?= e(OrderModel::STATUSES[$o['status']] ?? $o['status']) ?></span></dd>
		<dt>Date</dt><dd><?= e($o['order_date']) ?></dd>
		<dt>Total</dt><dd class="total"><?= e(money($o['total_amount'])) ?></dd>
		<?php if ($o['note']) { ?><dt>Note</dt><dd><?= nl2br(e($o['note'])) ?></dd><?php } ?>
	</dl>
</section>

<section class="panel recent-panel detail-lines">
	<div class="panel-heading">
		<div><p class="eyebrow">DÉTAIL DE LA COMMANDE</p><h2>Produits commandés</h2></div>
	</div>
	<div class="table-scroll">
		<table class="data-table">
			<thead><tr><th>Produit</th><th class="align-right">Quantité</th><th class="align-right">Prix unitaire</th><th class="align-right">Total</th></tr></thead>
			<tbody>
				<?php foreach ($lines as $line) { ?>
					<tr>
						<td><strong><?= e($line['name']) ?></strong></td>
						<td class="align-right"><?= (int) $line['quantity'] ?></td>
						<td class="align-right"><?= e(money($line['unit_price'])) ?></td>
						<td class="align-right"><?= e(money($line['line_total'])) ?></td>
					</tr>
				<?php } ?>
			</tbody>
		</table>
	</div>
</section>

<section class="panel recent-panel detail-lines">
	<div class="panel-heading">
		<div>
			<p class="eyebrow">HISTORIQUE</p>
			<h2>Changements de statut</h2>
			<?php if (!empty($transitions)) { ?>
				<p class="muted">Transitions autorisées depuis « <?= e(OrderModel::STATUSES[$o['status']] ?? $o['status']) ?> » : <?= e(implode(', ', array_map(fn($s) => OrderModel::STATUSES[$s] ?? $s, $transitions))) ?></p>
			<?php } else { ?>
				<p class="muted">Aucune transition possible depuis « <?= e(OrderModel::STATUSES[$o['status']] ?? $o['status']) ?> ».</p>
			<?php } ?>
		</div>
	</div>
	<div class="table-scroll">
		<table class="data-table">
			<thead><tr><th>Date</th><th>Ancien statut</th><th>Nouveau statut</th><th>Utilisateur</th><th>Note</th></tr></thead>
			<tbody>
				<?php if (empty($history)) { ?>
					<tr><td class="empty-state" colspan="5">Aucun historique enregistré.</td></tr>
				<?php } ?>
				<?php foreach ($history as $h) { ?>
					<tr>
						<td><?= e($h['changed_at']) ?></td>
						<td><?= e($h['old_status'] ? (OrderModel::STATUSES[$h['old_status']] ?? $h['old_status']) : '—') ?></td>
						<td><span class="status-badge status-<?= e($h['new_status']) ?>"><?= e(OrderModel::STATUSES[$h['new_status']] ?? $h['new_status']) ?></span></td>
						<td><?= e($h['changed_by_name'] ?: 'Système / inconnu') ?></td>
						<td><?= e($h['note'] ?: '—') ?></td>
					</tr>
				<?php } ?>
			</tbody>
		</table>
	</div>
</section>