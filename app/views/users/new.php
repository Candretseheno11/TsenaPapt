<div class="page-heading">
	<div>
		<p class="eyebrow">GESTION DES ACCÈS</p>
		<h1>Créer un compte</h1>
		<p>Créez un accès à la papeterie.</p>
	</div>
</div>

<?php if (!empty($flash)) { ?>
	<p class="role-flash <?= e($flash['type'] ?? 'success') ?>" role="<?= ($flash['type'] ?? '') === 'success' ? 'status' : 'alert' ?>">
		<?= e($flash['message'] ?? '') ?>
	</p>
<?php } ?>

<form class="form" method="post" action="/users/new">
	<input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
	<?php if (!empty($canChooseRole)) { ?>
		<div class="field">
			<label for="role">Rôle</label>
			<select id="role" name="role" required>
				<option value="utilisateur">Utilisateur</option>
				<option value="gestionnaire">Gestionnaire</option>
				<option value="administrateur">Administrateur</option>
			</select>
		</div>
		<div class="field">
			<label for="name">Nom complet (pour les rôles gestionnaire et administrateur)</label>
			<input id="name" name="name" type="text" autocomplete="name" placeholder="Nom du compte" maxlength="120">
		</div>
	<?php } ?>

	<div class="field">
		<label for="customer-id">Fiche client <?= empty($canChooseRole) ? '*' : '(requise pour le rôle utilisateur)' ?></label>
		<select id="customer-id" name="customer_id" <?= empty($canChooseRole) ? 'required' : '' ?>>
			<option value="">Choisir un client</option>
			<?php foreach ($customers as $customer) { ?>
				<option value="<?= (int) $customer['id'] ?>">
					<?= e($customer['name']) ?><?= empty($customer['email']) ? ' — sans e-mail' : ' — ' . e($customer['email']) ?>
				</option>
			<?php } ?>
		</select>
	</div>
	<p class="muted">
		<?php if (empty($canChooseRole)) { ?>
			L’adresse de la fiche sera utilisée pour la connexion. S’il n’y en a pas, indiquez-en une ci-dessous.
		<?php } else { ?>
			Pour un compte utilisateur, le nom et l’adresse proviennent de la fiche client. L’adresse ci-dessous sert uniquement si la fiche n’en a pas.
		<?php } ?>
	</p>
	<div class="field">
		<label for="email"><?= empty($canChooseRole) ? 'E-mail de connexion si la fiche n’en a pas' : 'E-mail de connexion (ou adresse de la fiche sans e-mail)' ?></label>
		<input id="email" name="email" type="email" autocomplete="email" placeholder="vous@exemple.com">
	</div>
	<div class="field">
		<label for="password">Mot de passe</label>
		<input id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
	</div>
	<div class="field">
		<label for="password-confirmation">Confirmer le mot de passe</label>
		<input id="password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
	</div>
	<div class="form-actions">
		<button class="button button-primary" type="submit">Créer le compte</button>
	</div>
</form>
