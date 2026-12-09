<div class="page-heading">
	<div>
		<p class="eyebrow">VOTRE ESPACE PERSONNEL</p>
		<h1>Bonjour, <?= e($user['name']) ?> <span aria-hidden="true">✳</span></h1>
		<p>Retrouvez vos produits et vos commandes en un seul endroit.</p>
	</div>
</div>

<section class="metric-grid" aria-label="Accès rapides">
	<article class="metric-card">
		<div class="metric-card-top"><span class="metric-icon icon-green">▤</span><span class="metric-caption">CATALOGUE</span></div>
		<strong class="metric-value">Produits</strong>
		<span class="metric-note">Découvrez les articles disponibles.</span>
		<a class="metric-link" href="/products">Consulter le catalogue <span>→</span></a>
	</article>
	<article class="metric-card">
		<div class="metric-card-top"><span class="metric-icon icon-peach">+</span><span class="metric-caption">ACHATS</span></div>
		<strong class="metric-value">Commander</strong>
		<span class="metric-note">Composez une nouvelle commande.</span>
		<a class="metric-link" href="/orders/new">Créer une commande <span>→</span></a>
	</article>
	<article class="metric-card">
		<div class="metric-card-top"><span class="metric-icon icon-lilac">↗</span><span class="metric-caption">SUIVI</span></div>
		<strong class="metric-value">Commandes</strong>
		<span class="metric-note">Retrouvez l’historique de vos achats.</span>
		<a class="metric-link" href="/orders">Voir mes commandes <span>→</span></a>
	</article>
	<article class="metric-card">
		<div class="metric-card-top"><span class="metric-icon">T</span><span class="metric-caption">MON COMPTE</span></div>
		<strong class="metric-value"><?= e($user['name']) ?></strong>
		<span class="metric-note"><?= e($user['email']) ?></span>
		<span class="metric-link">Espace utilisateur</span>
	</article>
</section>

<section class="panel activity-panel">
	<div class="panel-heading">
		<div><p class="eyebrow">POUR BIEN COMMENCER</p><h2>Votre espace TsenaPapt</h2></div>
		<span class="today-dot" aria-hidden="true"></span>
	</div>
	<div class="activity-stat"><span class="activity-icon">▤</span><div><strong>Explorez le catalogue</strong><span>Parcourez les produits et leurs disponibilités.</span></div></div>
	<div class="activity-stat"><span class="activity-icon icon-wait">↗</span><div><strong>Suivez vos commandes</strong><span>Consultez leur statut depuis votre espace personnel.</span></div></div>
</section>
