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
<?php endif; ?>
