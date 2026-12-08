<p><a href="/utilisateur">← Retour à mon espace</a></p>
<h1>Commande <?= e($o['reference']) ?></h1>
<dl>
  <dt>Client</dt><dd><?= e($o['customer_name']) ?></dd>
  <dt>Statut</dt><dd><?= e(OrderModel::STATUSES[$o['status']] ?? $o['status']) ?></dd>
  <dt>Date</dt><dd><?= e($o['order_date']) ?></dd>
  <dt>Total</dt><dd><?= e(money($o['total_amount'])) ?></dd>
</dl>
<?php if ($o['note']): ?><p><?= nl2br(e($o['note'])) ?></p><?php endif; ?>
<table>
  <thead><tr><th>Produit</th><th class="num">Quantité</th><th class="num">Prix unitaire</th><th class="num">Total</th></tr></thead>
  <tbody>
    <?php foreach ($lines as $line): ?>
      <tr>
        <td><?= e($line['name']) ?></td>
        <td class="num"><?= (int) $line['quantity'] ?></td>
        <td class="num"><?= e(money($line['unit_price'])) ?></td>
        <td class="num"><?= e(money($line['line_total'])) ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
