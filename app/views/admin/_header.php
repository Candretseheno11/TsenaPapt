<?php
$escape = static function ($value): string {
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$navItems = [
	['key' => 'dashboard', 'href' => '/admin', 'label' => 'Tableau de bord', 'icon' => '▦'],
	['key' => 'clients', 'href' => '/admin/clients', 'label' => 'Clients', 'icon' => '◉'],
	['key' => 'produits', 'href' => '/admin/produits', 'label' => 'Produits', 'icon' => '▤'],
	['key' => 'nouveau-produit', 'href' => '/products/new', 'label' => 'Ajouter un produit', 'icon' => '+'],
	['key' => 'commandes', 'href' => '/admin/commandes', 'label' => 'Commandes', 'icon' => '↗'],
	['key' => 'nouvelle-commande', 'href' => '/orders/new', 'label' => 'Nouvelle commande', 'icon' => '+'],
	['key' => 'journal', 'href' => '/admin/journal', 'label' => 'Journal', 'icon' => '≡'],
	['key' => 'utilisateurs', 'href' => '/admin/utilisateurs', 'label' => 'Utilisateurs', 'icon' => '◌'],
	['key' => 'catalogue', 'href' => '/products', 'label' => 'Catalogue', 'icon' => '▤'],
	['key' => 'nouveau-client', 'href' => '/customers/new', 'label' => 'Nouveau client', 'icon' => '+'],
	['key' => 'comptes', 'href' => '/users/new', 'label' => 'Créer un compte', 'icon' => '◉'],
	['key' => 'profile', 'href' => '/profile', 'label' => 'Mon profil', 'icon' => '●'],
];
?>
<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#f6f7f2">
	<title><?= $escape($title) ?> · TsenaPapt</title>
	<link rel="stylesheet" href="/assets/admin.css">
</head>
<body class="admin-body">
	<aside class="admin-sidebar">
		<a class="admin-brand" href="/admin">
			<span class="admin-brand-icon" aria-hidden="true">T</span>
			<span>tsena<span>papt</span><small>ESPACE ADMIN</small></span>
		</a>
		<p class="sidebar-label">MENU PRINCIPAL</p>
		<nav class="sidebar-nav" aria-label="Administration">
			<?php foreach ($navItems as $item) { ?>
				<a class="<?= $activeNav === $item['key'] ? 'is-active' : '' ?>" href="<?= $item['href'] ?>">
					<span class="nav-icon" aria-hidden="true"><?= $item['icon'] ?></span>
					<?= $item['label'] ?>
				</a>
			<?php } ?>
		</nav>
		<div class="sidebar-bottom">
			<div class="sidebar-user">
				<span class="user-avatar"><?= $escape(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></span>
				<span><strong><?= $escape($user['name']) ?></strong><small>Administrateur</small></span>
			</div>
			<form method="post" action="/logout">
				<input type="hidden" name="_csrf" value="<?= $escape($csrfToken) ?>">
				<button class="sidebar-logout" type="submit"><span aria-hidden="true">↪</span> Déconnexion</button>
			</form>
		</div>
	</aside>

	<div class="admin-main">
		<header class="admin-topbar">
			<a class="mobile-brand" href="/admin"><span class="admin-brand-icon">T</span> TsenaPapt</a>
			<nav class="mobile-nav" aria-label="Administration">
				<?php foreach ($navItems as $item) { ?>
					<a class="<?= $activeNav === $item['key'] ? 'is-active' : '' ?>" href="<?= $item['href'] ?>"><?= $item['label'] ?></a>
				<?php } ?>
			</nav>
			<div class="topbar-right">
				<a class="store-link" href="/" target="_blank" rel="noopener">Voir la boutique <span aria-hidden="true">↗</span></a>
				<span class="topbar-avatar"><?= $escape(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></span>
				<form class="topbar-logout-form" method="post" action="/logout">
					<input type="hidden" name="_csrf" value="<?= $escape($csrfToken) ?>">
					<button class="topbar-logout" type="submit">Déconnexion</button>
				</form>
			</div>
		</header>
		<main class="admin-content">
