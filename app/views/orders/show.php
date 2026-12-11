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