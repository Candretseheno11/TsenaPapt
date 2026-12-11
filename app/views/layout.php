<?php
$user = current_user();
$role = $user['role'] ?? '';
$roleConfigs = [
	'utilisateur' => [
		'label' => 'Utilisateur',
		'home' => '/utilisateur',
		'nav' => [
			['key' => 'dashboard', 'href' => '/utilisateur', 'label' => 'Tableau de bord', 'icon' => '▦'],
			['key' => 'produits', 'href' => '/products', 'label' => 'Produits', 'icon' => '▤'],
			['key' => 'commandes', 'href' => '/orders', 'label' => 'Mes commandes', 'icon' => '↗'],
			['key' => 'nouvelle-commande', 'href' => '/orders/new', 'label' => 'Nouvelle commande', 'icon' => '+'],
		],
	],
	'gestionnaire' => [
		'label' => 'Gestionnaire',
		'home' => '/gestionnaire',
		'nav' => [
			['key' => 'dashboard', 'href' => '/gestionnaire', 'label' => 'Tableau de bord', 'icon' => '▦'],
			['key' => 'produits', 'href' => '/products', 'label' => 'Produits', 'icon' => '▤'],
			['key' => 'nouveau-produit', 'href' => '/products/new', 'label' => 'Ajouter un produit', 'icon' => '+'],
			['key' => 'commandes', 'href' => '/orders', 'label' => 'Commandes', 'icon' => '↗'],
		],
	],
	'administrateur' => [
		'label' => 'Administrateur',
		'home' => '/admin',
		'nav' => [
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
		],
	],
	'administrator' => [
		'label' => 'Administrateur',
		'home' => '/admin',
		'nav' => [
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
		],
	],
];
$config = $roleConfigs[$role] ?? [
	'label' => 'Visiteur',
	'home' => '/',
	'nav' => [
		['key' => 'login', 'href' => '/login', 'label' => 'Connexion', 'icon' => '↪'],
	],
];
if ($user !== null) {
	$config['nav'][] = [
		'key' => 'profile',
		'href' => '/profile',
		'label' => 'Mon profil',
		'icon' => '●',
	];
}
$navItems = $config['nav'];
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$currentPath = \is_string($currentPath) ? $currentPath : '/';
$activeNav = 'dashboard';
foreach ($navItems as $item) {
	if (
		$currentPath === $item['href']
		|| strpos($currentPath, rtrim($item['href'], '/') . '/') === 0
	) {
		$activeNav = $item['key'];
	}
}
$escape = static function ($value): string {
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$avatar = $user === null ? 'T' : mb_strtoupper(mb_substr($user['name'], 0, 1));
$csrfToken = (string) ($_SESSION['_csrf'] ?? '');
?>
<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#f6f7f2">
	<title><?= $escape($title ?? '') ?> · TsenaPapt</title>
	<link rel="stylesheet" href="/assets/landing.css">
	<link rel="stylesheet" href="/assets/app.css">
	<link rel="stylesheet" href="/assets/admin.css">
</head>
<body class="admin-body">
	<aside class="admin-sidebar">
		<a class="admin-brand" href="<?= $escape($config['home']) ?>">
			<span class="admin-brand-icon" aria-hidden="true">T</span>
			<span>tsena<span>papt</span><small>ESPACE <?= $escape(mb_strtoupper($config['label'])) ?></small></span>
		</a>
		<p class="sidebar-label">MENU PRINCIPAL</p>
		<nav class="sidebar-nav" aria-label="Espace <?= $escape($config['label']) ?>">
			<?php foreach ($navItems as $item) { ?>
				<a class="<?= $activeNav === $item['key'] ? 'is-active' : '' ?>" href="<?= $escape($item['href']) ?>">
					<span class="nav-icon" aria-hidden="true"><?= $escape($item['icon']) ?></span>
					<?= $escape($item['label']) ?>
				</a>
			<?php } ?>
		</nav>
		<div class="sidebar-bottom">
			<?php if ($user !== null) { ?>
				<div class="sidebar-user">
					<span class="user-avatar"><?= $escape($avatar) ?></span>
					<span><strong><?= $escape($user['name']) ?></strong><small><?= $escape($config['label']) ?></small></span>
				</div>
				<form method="post" action="/logout">
					<input type="hidden" name="_csrf" value="<?= $escape($csrfToken) ?>">
					<button class="sidebar-logout" type="submit"><span aria-hidden="true">↪</span> Déconnexion</button>
				</form>
			<?php } ?>
		</div>
	</aside>

	<div class="admin-main">
		<header class="admin-topbar">
			<a class="mobile-brand" href="<?= $escape($config['home']) ?>"><span class="admin-brand-icon">T</span> TsenaPapt</a>
			<nav class="mobile-nav" aria-label="Espace <?= $escape($config['label']) ?>">
				<?php foreach ($navItems as $item) { ?>
					<a class="<?= $activeNav === $item['key'] ? 'is-active' : '' ?>" href="<?= $escape($item['href']) ?>"><?= $escape($item['label']) ?></a>
				<?php } ?>
			</nav>
			<div class="topbar-right">
				<a class="store-link" href="/" target="_blank" rel="noopener">Voir la boutique <span aria-hidden="true">↗</span></a>
				<?php if ($user !== null) { ?>
					<span class="topbar-avatar"><?= $escape($avatar) ?></span>
					<form class="topbar-logout-form" method="post" action="/logout">
						<input type="hidden" name="_csrf" value="<?= $escape($csrfToken) ?>">
						<button class="topbar-logout" type="submit">Déconnexion</button>
					</form>
				<?php } else { ?>
					<a class="topbar-logout" href="/login">Connexion</a>
				<?php } ?>
			</div>
		</header>
		<main class="admin-content">
			<div class="page role-page">
				<?php foreach (flash_pull() as $flash) { ?>
					<p class="role-flash <?= $escape($flash['type']) ?>" role="<?= $flash['type'] === 'success' ? 'status' : 'alert' ?>">
						<?= $flash['type'] === 'success' ? 'Succès : ' : 'Erreur : ' ?><?= $escape($flash['msg']) ?>
					</p>
				<?php } ?>
				<?= $content ?>
			</div>
		</main>
		<footer class="admin-footer">TsenaPapt · Espace <?= $escape($config['label']) ?><span>© <?= date('Y') ?></span></footer>
	</div>
</body>
</html>
