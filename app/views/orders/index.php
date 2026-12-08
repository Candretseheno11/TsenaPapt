<h1>Commandes à valider</h1>
<?php if (!$orders): ?>
  <p>Aucune commande en attente de validation.</p>
<?php else: ?>
  <table>
    <thead><tr><th>Référence</th><th>Client</th><th>Créée par</th><th>Date</th><th class="num">Total</th><th>Action</th></tr></thead>
    <tbody>
      <?php foreach ($orders as $order): ?>
        <tr>
          <td><a href="/orders/<?= (int) $order['id'] ?>"><?= e($order['reference']) ?></a></td>
          <td><?= e($order['customer_name']) ?></td>
          <td><?= e($order['user_name']) ?></td>
          <td><?= e($order['order_date']) ?></td>
          <td class="num"><?= e(money($order['total_amount'])) ?></td>
          <td>
            <form method="post" action="/orders/<?= (int) $order['id'] ?>/approve">
              <?= csrf_field() ?>
              <button type="submit">Valider</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
