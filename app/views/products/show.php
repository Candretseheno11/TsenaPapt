<a class="back-link" href="/products">← Retour au catalogue</a>

<div class="page-heading">
	<div>
		<p class="eyebrow">DÉTAIL DU PRODUIT</p>
		<h1><?= e($product['name']) ?></h1>
		<p>Référence <?= e($product['sku']) ?> · <?= e($product['category_name']) ?></p>
	</div>
</div>

<section class="panel detail-panel">
	<dl class="details">
		<dt>Référence</dt><dd><?= e($product['sku']) ?></dd>
		<dt>Catégorie</dt><dd><?= e($product['category_name']) ?></dd>
		<?php if ($product['description'] !== null && $product['description'] !== '') { ?>
			<dt>Description</dt><dd><?= nl2br(e($product['description'])) ?></dd>
		<?php } ?>
		<dt>Prix</dt><dd><?= e(money($product['unit_price'])) ?></dd>
		<dt>Stock disponible</dt><dd><?= (int) $product['stock_qty'] ?></dd>
		<dt>Seuil minimal</dt><dd><?= (int) $product['min_stock'] ?></dd>
	</dl>
</section>
