<div class="page-heading">
	<div>
		<p class="eyebrow">ESPACE DE GESTION</p>
		<h1>Bonjour, <?= e($user['name']) ?> <span aria-hidden="true">✳</span></h1>
		<p>Les outils essentiels de votre papeterie, réunis au même endroit.</p>
	</div>
</div>

<section class="metric-grid" aria-label="Accès rapides de gestion">
	<article class="metric-card">
		<div class="metric-card-top"><span class="metric-icon icon-green">▤</span><span class="metric-caption">CATALOGUE</span></div>
		<strong class="metric-value">Produits</strong>
		<span class="metric-note">Consultez les références disponibles.</span>
		<a class="metric-link" href="/products">Gérer le catalogue <span>→</span></a>
	</article>
	<article class="metric-card">
		<div class="metric-card-top"><span class="metric-icon icon-peach">+</span><span class="metric-caption">INVENTAIRE</span></div>
		<strong class="metric-value">Ajouter</strong>
		<span class="metric-note">Ajoutez une référence au catalogue.</span>
		<a class="metric-link" href="/products/new">Ajouter un produit <span>→</span></a>
	</article>
	<article class="metric-card">
		<div class="metric-card-top"><span class="metric-icon icon-lilac">↗</span><span class="metric-caption">VENTES</span></div>
		<strong class="metric-value">Commandes</strong>
		<span class="metric-note">Consultez et traitez les commandes.</span>
		<a class="metric-link" href="/orders">Gérer les commandes <span>→</span></a>
	</article>
	<article class="metric-card">
		<div class="metric-card-top"><span class="metric-icon">◉</span><span class="metric-caption">ÉQUIPE</span></div>
		<strong class="metric-value">Comptes</strong>
		<span class="metric-note">Créez un accès utilisateur.</span>
		<a class="metric-link" href="/users/new">Créer un compte <span>→</span></a>
	</article>
</section>

<section class="dashboard-grid">
	<article class="panel activity-panel">
		<div class="panel-heading">
			<div><p class="eyebrow">À SUIVRE</p><h2>Gestion quotidienne</h2></div>
			<span class="today-dot" aria-hidden="true"></span>
		</div>
		<div class="activity-stat"><span class="activity-icon">↗</span><div><strong>Commandes</strong><span>Consultez leur statut et validez celles en attente.</span></div></div>
		<div class="activity-stat"><span class="activity-icon icon-wait">▤</span><div><strong>Produits</strong><span>Maintenez le catalogue et les stocks à jour.</span></div></div>
		<a class="activity-link" href="/orders">Ouvrir les commandes <span>→</span></a>
	</article>
	<article class="panel activity-panel">
		<div class="panel-heading">
			<div><p class="eyebrow">VOTRE COMPTE</p><h2><?= e($user['name']) ?></h2></div>
			<span class="user-avatar"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></span>
		</div>
		<div class="activity-stat"><span class="activity-icon icon-alert">✉</span><div><strong><?= e($user['email']) ?></strong><span>Gestionnaire de la papeterie</span></div></div>
		<a class="activity-link" href="/users/new">Créer un compte utilisateur <span>→</span></a>
	</article>
</section>
