<div class="page-heading">
	<div>
		<p class="eyebrow">VOTRE COMPTE</p>
		<h1>Mon profil</h1>
		<p>Modifiez vos coordonnées ou mettez à jour votre mot de passe.</p>
	</div>
</div>

<?php if (!empty($flash)) { ?>
	<p class="role-flash <?= e($flash['type'] ?? 'success') ?>" role="<?= ($flash['type'] ?? '') === 'success' ? 'status' : 'alert' ?>">
		<?= e($flash['message'] ?? '') ?>
	</p>
<?php } ?>

<div class="profile-grid">
	<form class="form profile-form" method="post" action="/profile">
		<input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
		<h2>Informations personnelles</h2>
		<div class="field">
			<label for="name">Nom complet</label>
			<input id="name" name="name" type="text" autocomplete="name" maxlength="120" value="<?= e($user['name']) ?>" required>
		</div>
		<div class="field">
			<label for="email-current">Adresse e-mail actuelle</label>
			<input id="email-current" type="email" value="<?= e($user['email']) ?>" readonly>
			<p class="muted">Une nouvelle adresse ne remplace celle-ci qu’après confirmation.</p>
		</div>
		<div class="field">
			<label for="role">Rôle</label>
			<input id="role" type="text" value="<?= e([
				'utilisateur' => 'Utilisateur',
				'gestionnaire' => 'Gestionnaire',
				'administrateur' => 'Administrateur',
				'administrator' => 'Administrateur',
			][$user['role']] ?? 'Utilisateur') ?>" readonly>
			<p class="muted">Le rôle est géré par un administrateur et ne peut pas être modifié ici.</p>
		</div>
		<div class="form-actions">
			<button class="button button-primary" type="submit">Enregistrer le profil</button>
		</div>
	</form>
	<form class="form profile-form" method="post" action="/profile/email">
		<input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
		<h2>Changer d’adresse e-mail</h2>
		<div class="field"><label for="new-email">Nouvelle adresse e-mail</label><input id="new-email" name="email" type="email" autocomplete="email" maxlength="255" required></div>
		<button class="button button-primary" type="submit">Envoyer le lien de confirmation</button>
	</form>

	<form class="form profile-form" method="post" action="/profile/password">
		<input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
		<h2>Changer le mot de passe</h2>
		<div class="field">
			<label for="current-password">Mot de passe actuel</label>
			<span class="password-input">
				<input id="current-password" name="current_password" type="password" autocomplete="current-password" required>
				<button class="password-toggle" type="button" aria-label="Afficher le mot de passe actuel" aria-pressed="false" aria-controls="current-password">
					<svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path>
						<circle cx="12" cy="12" r="3"></circle>
					</svg>
					<svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden>
						<path d="m3 3 18 18"></path>
						<path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"></path>
						<path d="M9.9 5.2A10.5 10.5 0 0 1 12 5c6.4 0 10 7 10 7a13.3 13.3 0 0 1-3.2 3.8"></path>
						<path d="M6.6 6.6C3.7 8.3 2 12 2 12s3.6 7 10 7c1.5 0 2.9-.5 4-1.2"></path>
					</svg>
				</button>
			</span>
		</div>
		<div class="field">
			<label for="new-password">Nouveau mot de passe</label>
			<span class="password-input">
				<input id="new-password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
				<button class="password-toggle" type="button" aria-label="Afficher le nouveau mot de passe" aria-pressed="false" aria-controls="new-password">
					<svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path>
						<circle cx="12" cy="12" r="3"></circle>
					</svg>
					<svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden>
						<path d="m3 3 18 18"></path>
						<path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"></path>
						<path d="M9.9 5.2A10.5 10.5 0 0 1 12 5c6.4 0 10 7 10 7a13.3 13.3 0 0 1-3.2 3.8"></path>
						<path d="M6.6 6.6C3.7 8.3 2 12 2 12s3.6 7 10 7c1.5 0 2.9-.5 4-1.2"></path>
					</svg>
				</button>
			</span>
		</div>
		<div class="field">
			<label for="password-confirmation">Confirmer le nouveau mot de passe</label>
			<span class="password-input">
				<input id="password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
				<button class="password-toggle" type="button" aria-label="Afficher la confirmation du mot de passe" aria-pressed="false" aria-controls="password-confirmation">
					<svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path>
						<circle cx="12" cy="12" r="3"></circle>
					</svg>
					<svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden>
						<path d="m3 3 18 18"></path>
						<path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"></path>
						<path d="M9.9 5.2A10.5 10.5 0 0 1 12 5c6.4 0 10 7 10 7a13.3 13.3 0 0 1-3.2 3.8"></path>
						<path d="M6.6 6.6C3.7 8.3 2 12 2 12s3.6 7 10 7c1.5 0 2.9-.5 4-1.2"></path>
					</svg>
				</button>
			</span>
		</div>
		<div class="form-actions">
			<button class="button button-primary" type="submit">Changer le mot de passe</button>
		</div>
	</form>
</div>

<script src="/assets/password-toggle.js" defer></script>
