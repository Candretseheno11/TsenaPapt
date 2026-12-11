<?php
$v   = fn($k) => e($c[$k] ?? '');
$err = fn($k) => isset($errors[$k]) ? '<p class="error">' . e($errors[$k]) . '</p>' : '';
$type = $c['type'] ?? 'particulier';
?>
<div class="page-heading">
	<div>
		<p class="eyebrow">FICHIER CLIENTS</p>
		<h1>Nouveau client</h1>
		<p>Ajoutez une fiche client à la papeterie.</p>
	</div>
</div>
<?php if ($errors) { ?><p class="role-flash error" role="alert">Erreur : le formulaire contient des erreurs, corrigez-les ci-dessous.</p><?php } ?>

<form class="form role-form" method="post" action="/customers/new">
  <?= csrf_field() ?>
	<div class="field">
		<label>Nom *<input name="name" required maxlength="120" value="<?= $v('name') ?>"></label><?= $err('name') ?>
	</div>
	<div class="field">
		<label>Type
			<select name="type">
				<?php foreach (CustomerModel::TYPES as $k => $label) { ?>
					<option value="<?= e($k) ?>" <?= $type === $k ? 'selected' : '' ?>><?= e($label) ?></option>
				<?php } ?>
			</select>
		</label><?= $err('type') ?>
	</div>
	<div class="field-row">
		<div class="field"><label>E-mail<input type="email" name="email" value="<?= $v('email') ?>"></label><?= $err('email') ?></div>
		<div class="field"><label>Téléphone<input name="phone" value="<?= $v('phone') ?>"></label><?= $err('phone') ?></div>
	</div>
	<div class="field">
		<label>Adresse<input name="address" value="<?= $v('address') ?>"></label>
	</div>
	<div class="field">
		<label>Notes<textarea name="notes" rows="3"><?= $v('notes') ?></textarea></label>
	</div>
	<div class="form-actions">
		<button class="button button-primary" type="submit">Enregistrer le client</button>
		<a class="text-link" href="/admin/clients">Annuler</a>
	</div>
</form>
<script>
  // Anti double clic (le serveur se protège aussi avec le jeton à usage unique)
  document.querySelector('form').addEventListener('submit', function () {
    var b = this.querySelector('button[type=submit]'); b.disabled = true; b.textContent = 'Enregistrement…';
  });
</script>
