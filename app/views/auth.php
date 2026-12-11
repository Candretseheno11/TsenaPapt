<?php
$escape = static function ($value): string {
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>
<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#f7f5ef">
	<title><?= $escape($title) ?> · TsenaPapt</title>
	<link rel="stylesheet" href="/assets/auth.css">
</head>
<body>
	<main class="auth-shell">
		<section class="auth-card" aria-label="Authentification TsenaPapt">
			<aside class="brand-panel">
				<a class="brand" href="/" aria-label="TsenaPapt, accueil">
					<span class="brand-mark" aria-hidden="true">T</span>
					<span>TsenaPapt</span>
				</a>
				<div class="brand-copy">
					<p class="eyebrow">Votre espace, simplement</p>
					<h1>Tout commence ici.</h1>
					<p>Connectez-vous pour retrouver votre espace et continuer là où vous en étiez.</p>
				</div>
				<div class="brand-decoration" aria-hidden="true">
					<span class="decoration-orbit orbit-one"></span>
					<span class="decoration-orbit orbit-two"></span>
					<span class="decoration-dot"></span>
				</div>
				<p class="brand-footer">Un espace pensé pour vous.</p>
			</aside>

			<section class="form-panel">
				<div class="mobile-brand">
					<span class="brand-mark" aria-hidden="true">T</span>
					<span>TsenaPapt</span>
				</div>
				<div class="form-content">
					<?php if ($page === 'login') { ?>
						<a class="back-landing" href="/" aria-label="Retour à la page d'accueil">
							<span aria-hidden="true">←</span>
							Retour à l’accueil
						</a>
					<?php } ?>
					<p class="eyebrow form-eyebrow"><?= $page === 'dashboard' ? 'ESPACE PERSONNEL' : 'TSENAPAPT' ?></p>
					<h2><?= $escape($title) ?></h2>
					<p class="form-subtitle"><?= $escape($subtitle) ?></p>

					<?php if (!empty($flash)) { ?>
						<div class="notice notice-<?= $escape($flash['type'] ?? 'success') ?>" role="status">
							<?= $escape($flash['message'] ?? '') ?>
						</div>
					<?php } ?>

					<?php if ($page === 'login') { ?>
						<form method="post" action="/login">
							<input type="hidden" name="_csrf" value="<?= $escape($csrfToken) ?>">
							<label for="email">Adresse e-mail</label>
							<input id="email" name="email" type="email" autocomplete="email" placeholder="vous@exemple.com" required>
							<label for="password">Mot de passe</label>
							<input id="password" name="password" type="password" autocomplete="current-password" placeholder="Votre mot de passe" required>
							<label class="remember-row" for="remember">
								<input id="remember" class="remember-input" name="remember" type="checkbox" value="1">
								<span>Se souvenir de moi pendant 30 jours</span>
							</label>
							<button class="primary-button" type="submit">Se connecter <span aria-hidden="true">→</span></button>
						</form>
						<p class="form-switch"><a href="/forgot-password">Mot de passe oublié?</a></p>
					<?php } elseif ($page === 'register') { ?>
						<form method="post" action="/users/new">
							<input type="hidden" name="_csrf" value="<?= $escape($csrfToken) ?>">
							<?php if (!empty($canChooseRole)) { ?>
								<label for="role">Rôle</label>
								<select id="role" name="role" required>
									<option value="utilisateur">Utilisateur</option>
									<option value="gestionnaire">Gestionnaire</option>
									<option value="administrateur">Administrateur</option>
								</select>
								<label for="name">Nom complet (pour les rôles gestionnaire et administrateur)</label>
								<input id="name" name="name" type="text" autocomplete="name" placeholder="Nom du compte" maxlength="120">
							<?php } ?>
							<label for="customer-id">Fiche client <?= empty($canChooseRole) ? '*' : '(requise pour le rôle utilisateur)' ?></label>
							<select id="customer-id" name="customer_id" <?= empty($canChooseRole) ? 'required' : '' ?>>
								<option value="">Choisir un client</option>
								<?php foreach ($customers as $customer) { ?>
									<option value="<?= (int) $customer['id'] ?>">
										<?= $escape($customer['name']) ?><?= empty($customer['email']) ? ' — sans e-mail' : ' — ' . $escape($customer['email']) ?>
									</option>
								<?php } ?>
							</select>
							<?php if (empty($canChooseRole)) { ?>
								<p class="form-subtitle">L’adresse de la fiche sera utilisée pour la connexion. S’il n’y en a pas, indiquez-en une ci-dessous.</p>
							<?php } else { ?>
								<p class="form-subtitle">Pour un compte utilisateur, le nom et l’adresse proviennent de la fiche client. L’adresse ci-dessous sert uniquement si la fiche n’en a pas.</p>
							<?php } ?>
							<label for="email"><?= empty($canChooseRole) ? 'E-mail de connexion si la fiche n’en a pas' : 'E-mail de connexion (ou adresse de la fiche sans e-mail)' ?></label>
							<input id="email" name="email" type="email" autocomplete="email" placeholder="vous@exemple.com">
							<label for="password">Mot de passe</label>
							<input id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
							<label for="password-confirmation">Confirmer le mot de passe</label>
							<input id="password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
							<button class="primary-button" type="submit">Créer le compte <span aria-hidden="true">→</span></button>
						</form>
						<p class="form-switch"><a href="/products">Retour aux produits</a></p>
					<?php } elseif ($page === 'forgot-password') { ?>
						<form method="post" action="/forgot-password">
							<input type="hidden" name="_csrf" value="<?= $escape($csrfToken) ?>">
							<label for="email">Adresse e-mail</label>
							<input id="email" name="email" type="email" autocomplete="email" placeholder="vous@exemple.com" required>
							<button class="primary-button" type="submit">Envoyer le lien <span aria-hidden="true">→</span></button>
						</form>
						<?php if (!empty($hasMailPreview)) { ?>
							<p class="form-switch"><a href="/mail-preview">Voir mon e-mail</a></p>
						<?php } ?>
						<p class="form-switch"><a href="/login">← Retour à la connexion</a></p>
					<?php } elseif ($page === 'mail-preview') { ?>
						<article class="mail-preview" aria-label="Aperçu de l’e-mail">
							<div class="mail-preview-meta">
								<p><span>À</span><?= $escape($mailPreview['to']) ?></p>
								<p><span>Objet</span><?= $escape($mailPreview['subject']) ?></p>
								<p><span>Envoyé</span><?= $escape($mailPreview['date']) ?></p>
							</div>
							<div class="mail-preview-body">
								<p><?= nl2br($escape(trim($mailPreview['bodyBefore']))) ?></p>
								<a class="mail-reset-link" href="<?= $escape($mailPreview['resetPath']) ?>">
									<span>Réinitialiser mon mot de passe</span>
									<small><?= $escape($mailPreview['resetUrl']) ?></small>
								</a>
								<p><?= nl2br($escape(trim($mailPreview['bodyAfter']))) ?></p>
							</div>
						</article>
						<p class="form-switch"><a href="/forgot-password">← Retour à la demande</a></p>
					<?php } elseif ($page === 'reset-password') { ?>
						<form method="post" action="/reset-password/<?= $escape($resetToken) ?>">
							<input type="hidden" name="_csrf" value="<?= $escape($csrfToken) ?>">
							<label for="password">Nouveau mot de passe</label>
							<input id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
							<label for="password-confirmation">Confirmer le mot de passe</label>
							<input id="password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
							<button class="primary-button" type="submit">Enregistrer le mot de passe <span aria-hidden="true">→</span></button>
						</form>
						<p class="form-switch"><a href="/login">← Retour à la connexion</a></p>
					<?php } else { ?>
						<div class="account-card">
							<span class="avatar" aria-hidden="true"><?= $escape(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></span>
							<div>
								<strong><?= $escape($user['name']) ?></strong>
								<span><?= $escape($user['email']) ?></span>
								<span class="role-badge"><?= $escape([
									'utilisateur' => 'Utilisateur',
									'gestionnaire' => 'Gestionnaire',
									'administrateur' => 'Administrateur',
								][$user['role']] ?? 'Utilisateur') ?></span>
							</div>
						</div>
						<nav class="dashboard-links" aria-label="Actions disponibles">
							<a href="/profile">Mon profil</a>
							<a href="/products">Consulter les produits</a>
							<?php if (in_array($user['role'], ['utilisateur', 'gestionnaire', 'administrateur'], true)) { ?>
								<a href="/orders/new">Créer une commande</a>
							<?php } ?>
							<?php if ($user['role'] === 'utilisateur') { ?>
								<a href="/orders">Mes commandes</a>
							<?php } ?>
							<?php if ($user['role'] === 'gestionnaire') { ?>
								<a href="/products/new">Ajouter un produit</a>
								<a href="/orders">Toutes les commandes</a>
							<?php } ?>
							<?php if ($user['role'] === 'administrateur') { ?>
								<a href="/products/new">Ajouter un produit</a>
								<a href="/orders">Toutes les commandes</a>
								<a href="/users/new">Créer un compte utilisateur</a>
							<?php } ?>
							<?php if ($user['role'] === 'administrateur') { ?>
								<a href="/customers/new">Créer un client</a>
							<?php } ?>
						</nav>
						<form method="post" action="/logout">
							<input type="hidden" name="_csrf" value="<?= $escape($csrfToken) ?>">
							<button class="primary-button" type="submit">Se déconnecter <span aria-hidden="true">→</span></button>
						</form>
					<?php } ?>
				</div>
				<footer class="form-footer">© <?= date('Y') ?> TsenaPapt</footer>
			</section>
		</section>
	</main>
</body>
</html>
