<a class="back-link" href="/products">← Retour au catalogue</a>

<div class="page-heading">
	<div>
		<p class="eyebrow">DÉTAIL DU PRODUIT</p>
		<h1><?= e($product['name']) ?></h1>
		<p>Référence <?= e($product['sku']) ?> · <?= e($product['category_name']) ?></p>
	</div>
</div>

<?php
$currentUser = current_user();
$canDeleteProduct = $currentUser !== null && in_array($currentUser['role'], ['gestionnaire', 'administrateur'], true);
$canDeleteProductPermanently = $currentUser !== null && $currentUser['role'] === 'administrateur';
?>
<?php if ($canDeleteProduct) { ?>
	<div class="delete-actions">
		<form class="inline-form" method="post" action="/products/<?= (int) $product['id'] ?>/delete" onsubmit="return confirm('Placer ce produit dans la corbeille ?')">
			<?= csrf_field() ?>
			<button class="delete-button" type="submit">Supprimer</button>
		</form>
		<?php if ($canDeleteProductPermanently) { ?>
			<form class="inline-form" method="post" action="/products/<?= (int) $product['id'] ?>/purge" onsubmit="return confirm('Supprimer définitivement ce produit ? Cette action est irréversible.')">
				<?= csrf_field() ?>
				<button class="delete-button delete-button-permanent" type="submit">Supprimer définitivement</button>
			</form>
		<?php } ?>
	</div>
<?php } ?>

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
		<?php if ((int) $product['is_active'] === 0) { ?><dt>État</dt><dd>Inactif</dd><?php } ?>
	</dl>
</section>
