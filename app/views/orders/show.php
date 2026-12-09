<a class="back-link" href="/products">← Retour aux produits</a>

<div class="page-head">
  <h1>Commande <?= e($o['reference']) ?></h1>
</div>

<dl class="details">
  <dt>Client</dt><dd><?= e($o['customer_name']) ?></dd>
  <dt>Statut</dt>
  <dd><span class="badge" data-status="<?= e($o['status']) ?>"><?= e(OrderModel::STATUSES[$o['status']] ?? $o['status']) ?></span></dd>
  <dt>Date</dt><dd><?= e($o['order_date']) ?></dd>
  <dt>Total</dt><dd class="total"><?= e(money($o['total_amount'])) ?></dd>
  <?php if ($o['note']): ?><dt>Note</dt><dd><?= nl2br(e($o['note'])) ?></dd><?php endif; ?>
</dl>

<div class="section-head">
  <h2>Produits commandés</h2>
  <?php if ($canManage && $o['status'] === 'en_attente'): ?>
    <div class="table-actions">
      <form class="inline-form" method="post" action="/orders/<?= (int) $o['id'] ?>/approve">
        <?= csrf_field() ?>
        <button class="button button-dark button-small" type="submit">Valider la commande</button>
      </form>
      <form class="inline-form" method="post" action="/orders/<?= (int) $o['id'] ?>/refuse">
        <?= csrf_field() ?>
        <button class="button button-danger button-small" type="submit">Refuser la commande</button>
      </form>
    </div>
  <?php endif; ?>
</div>

<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th scope="col">Produit</th>
        <th scope="col" class="num">Quantité</th>
        <th scope="col" class="num">Prix unitaire</th>
        <th scope="col" class="num">Total</th>
      </tr>
    </thead>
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
</div>