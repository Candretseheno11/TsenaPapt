<h1>Mes commandes</h1>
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
  <?php if ($filters['status'] === ''): ?>
    <p>Vous n’avez pas encore passé de commande.</p>
    <p><a href="/orders/new">Passer une commande</a></p>
  <?php else: ?>
    <p>Aucune commande ne correspond à ce statut.</p>
  <?php endif; ?>
<?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Référence</th><th>Date</th><th>Statut</th><th class="num">Total</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($orders as $order): ?>
          <tr>
            <td><a href="/orders/<?= (int) $order['id'] ?>"><?= e($order['reference']) ?></a></td>
            <td><?= e($order['order_date']) ?></td>
            <td><?= e(OrderModel::STATUSES[$order['status']] ?? $order['status']) ?></td>
            <td class="num"><?= e(money($order['total_amount'])) ?></td>
            <td><a class="button button-dark button-small" href="/orders/<?= (int) $order['id'] ?>">Détails</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php if ($pagination['pages'] > 1): ?>
  <nav class="pagination" aria-label="Pagination de mes commandes">
    <?php if ($pagination['page'] > 1): ?>
      <a class="button button-dark button-small" href="/orders?<?= e(http_build_query(array_merge($filters, ['page' => $pagination['page'] - 1]))) ?>">Précédente</a>
    <?php endif; ?>
    <span>Page <?= (int) $pagination['page'] ?> sur <?= (int) $pagination['pages'] ?> · <?= (int) $pagination['total'] ?> commandes</span>
    <?php if ($pagination['page'] < $pagination['pages']): ?>
      <a class="button button-dark button-small" href="/orders?<?= e(http_build_query(array_merge($filters, ['page' => $pagination['page'] + 1]))) ?>">Suivante</a>
    <?php endif; ?>
  </nav>
<?php endif; ?>
