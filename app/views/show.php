<p><a href="/customers">← Retour à la liste</a></p>
<h1><?= e($c['name']) ?></h1>
<dl>
  <dt>Type</dt><dd><?= e(CustomerModel::TYPES[$c['type']] ?? $c['type']) ?></dd>
  <dt>E-mail</dt><dd><?= e($c['email'] ?? 'Non renseigné') ?></dd>
  <dt>Téléphone</dt><dd><?= e($c['phone'] ?? 'Non renseigné') ?></dd>
  <dt>Adresse</dt><dd><?= e($c['address'] ?? 'Non renseignée') ?></dd>
  <?php if ($c['notes']): ?><dt>Notes</dt><dd><?= nl2br(e($c['notes'])) ?></dd><?php endif; ?>
</dl>

<h2>Commandes</h2>
<p><a href="/orders/new?customer_id=<?= (int) $c['id'] ?>">+ Nouvelle commande pour ce client</a></p>
<?php if (!$orders): ?>
  <p>Ce client n'a pas encore de commande.</p>
<?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Référence</th><th>Date</th><th>Statut</th><th class="num">Total</th></tr></thead>
      <tbody>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td><a href="/orders/<?= (int) $o['id'] ?>"><?= e($o['reference']) ?></a></td>
          <td><?= e($o['order_date']) ?></td>
          <td><?= e(OrderModel::STATUSES[$o['status']] ?? $o['status']) ?></td>
          <td class="num"><?= e(money($o['total_amount'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pagination['pages'] > 1): ?>
    <nav class="pagination" aria-label="Pagination des commandes du client">
      <?php if ($pagination['page'] > 1): ?>
        <a class="button button-dark button-small" href="/customers/<?= (int) $c['id'] ?>?page=<?= (int) $pagination['page'] - 1 ?>">Précédente</a>
      <?php endif; ?>
      <span>Page <?= (int) $pagination['page'] ?> sur <?= (int) $pagination['pages'] ?> · <?= (int) $pagination['total'] ?> commandes</span>
      <?php if ($pagination['page'] < $pagination['pages']): ?>
        <a class="button button-dark button-small" href="/customers/<?= (int) $c['id'] ?>?page=<?= (int) $pagination['page'] + 1 ?>">Suivante</a>
      <?php endif; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>
