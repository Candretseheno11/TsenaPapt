<?php
$value = static fn(string $key): string => e($product[$key] ?? '');
$error = static fn(string $key): string => isset($errors[$key]) ? '<p class="error">' . e($errors[$key]) . '</p>' : '';
?>
<div class="page-heading">
	<div>
		<p class="eyebrow">CATALOGUE TSENAPAPT</p>
		<h1>Ajouter un produit</h1>
		<p>Renseignez les informations de la nouvelle référence.</p>
	</div>
</div>

<form class="form role-form" method="post" action="/products/new">
	<?= csrf_field() ?>
	<div class="field">
		<label>Catégorie
			<select name="category_id" required>
				<option value="">Choisir une catégorie</option>
				<?php foreach ($categories as $category) { ?>
					<option value="<?= (int) $category['id'] ?>" <?= (int) ($product['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>>
						<?= e($category['name']) ?>
					</option>
				<?php } ?>
			</select>
		</label><?= $error('category_id') ?>
	</div>
	<div class="field">
		<label>Référence<input name="sku" maxlength="30" value="<?= $value('sku') ?>" required></label>
		<?= $error('sku') ?>
	</div>
	<div class="field">
		<label>Nom<input name="name" maxlength="120" value="<?= $value('name') ?>" required></label>
		<?= $error('name') ?>
	</div>
	<div class="field">
		<label>Description<textarea name="description" rows="3"><?= $value('description') ?></textarea></label>
	</div>
	<div class="field-row">
		<div class="field">
			<label>Prix (Ar)<input type="number" name="unit_price" min="0" step="1" value="<?= $value('unit_price') ?>" required></label>
			<?= $error('unit_price') ?>
		</div>
		<div class="field">
			<label>Stock<input type="number" name="stock_qty" min="0" step="1" value="<?= $value('stock_qty') ?>" required></label>
			<?= $error('stock_qty') ?>
		</div>
	</div>
	<div class="field">
		<label>Seuil de stock bas<input type="number" name="min_stock" min="0" step="1" value="<?= $value('min_stock') ?>" required></label>
		<?= $error('min_stock') ?>
	</div>
	<div class="form-actions">
		<button class="button button-primary" type="submit">Ajouter le produit</button>
		<a class="text-link" href="/products">Annuler</a>
	</div>
</form>
