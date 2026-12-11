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

<form method="get" action="/orders" class="filters">
  <label for="order-status">Statut</label>
  <select id="order-status" name="status">
    <option value="">Tous les statuts</option>
    <?php foreach ($statuses as $value => $label): ?>
      <option value="<?= e($value) ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <label for="order-sort">Date de création</label>
  <select id="order-sort" name="sort">
    <?php foreach ($sorts as $value => $label): ?>
      <option value="<?= e($value) ?>" <?= $filters['sort'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="button button-dark button-small" type="submit">Filtrer</button>
  <a class="text-link" href="/orders">Réinitialiser</a>
</form>

<?php if (!$orders): ?>
  <div class="empty">
    <p><?= $filters['status'] === '' ? 'Aucune commande enregistrée.' : 'Aucune commande ne correspond à ce statut.' ?></p>
  </div>
<?php else: ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th scope="col">Référence</th>
          <th scope="col">Client</th>
          <th scope="col">Créée par</th>
          <th scope="col">Statut</th>
          <th scope="col">Date</th>
          <th scope="col" class="num">Total</th>
          <th scope="col" class="actions">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $order): ?>
          <tr>
            <td><a href="/orders/<?= (int) $order['id'] ?>"><?= e($order['reference']) ?></a></td>
            <td><?= e($order['customer_name']) ?></td>
            <td><?= e($order['user_name']) ?></td>
            <td><span class="badge" data-status="<?= e($order['status']) ?>"><?= e(OrderModel::STATUSES[$order['status']] ?? $order['status']) ?></span></td>
            <td><?= e($order['order_date']) ?></td>
            <td class="num"><?= e(money($order['total_amount'])) ?></td>
            <td class="actions">
              <div class="table-actions">
                <a class="button button-dark button-small" href="/orders/<?= (int) $order['id'] ?>">Détails</a>
                <?php if ($order['status'] === 'en_attente'): ?>
                  <form class="inline-form" method="post" action="/orders/<?= (int) $order['id'] ?>/approve">
                    <?= csrf_field() ?>
                    <button class="button button-dark button-small" type="submit" aria-label="Valider la commande <?= e($order['reference']) ?>">Valider</button>
                  </form>
                  <form class="inline-form" method="post" action="/orders/<?= (int) $order['id'] ?>/refuse">
                    <?= csrf_field() ?>
                    <button class="button button-danger button-small" type="submit" aria-label="Refuser la commande <?= e($order['reference']) ?>">Refuser</button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php if ($pagination['pages'] > 1): ?>
  <nav class="pagination" aria-label="Pagination des commandes">
    <?php if ($pagination['page'] > 1): ?>
      <a class="button button-dark button-small" href="/orders?<?= e(http_build_query(array_merge($filters, ['page' => $pagination['page'] - 1]))) ?>">Précédente</a>
    <?php endif; ?>
    <span>Page <?= (int) $pagination['page'] ?> sur <?= (int) $pagination['pages'] ?> · <?= (int) $pagination['total'] ?> commandes</span>
    <?php if ($pagination['page'] < $pagination['pages']): ?>
      <a class="button button-dark button-small" href="/orders?<?= e(http_build_query(array_merge($filters, ['page' => $pagination['page'] + 1]))) ?>">Suivante</a>
    <?php endif; ?>
  </nav>
<?php endif; ?>
