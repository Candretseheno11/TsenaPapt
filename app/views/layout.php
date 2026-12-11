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
			['key' => 'commandes', 'href' => '/admin/commandes', 'label' => 'Commandes', 'icon' => '↗'],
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
			['key' => 'commandes', 'href' => '/admin/commandes', 'label' => 'Commandes', 'icon' => '↗'],
			['key' => 'catalogue', 'href' => '/products', 'label' => 'Catalogue', 'icon' => '▤'],
			['key' => 'nouveau-client', 'href' => '/customers/new', 'label' => 'Nouveau client', 'icon' => '+'],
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
  <meta name="theme-color" content="#f7f5ef">
  <title><?= e($title ?? '') ?> · TsenaPapt</title>
  <link rel="stylesheet" href="/assets/landing.css">
  <link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<header class="site-header">
  <nav class="nav container app-nav" aria-label="Menu principal">
    <a class="brand" href="/" aria-label="TsenaPapt, accueil">
      <span class="brand-icon" aria-hidden="true">T</span>
      <span>tsena<span class="brand-light">papt</span></span>
    </a>
    <div class="nav-links">
      <?php if ($u): ?>
        <?php if ($role === 'administrateur'): ?><a href="/customers/new">Nouveau client</a><?php endif; ?>
        <?php if ($manager): ?><a href="/orders">Toutes les commandes</a><?php endif; ?>
        <?php if ($role === 'utilisateur'): ?><a href="/orders">Mes commandes</a><?php endif; ?>
        <a href="/products">Produits</a>
        <?php if ($manager): ?><a href="/users/new">Créer un compte</a><?php endif; ?>
      <?php endif; ?>
    </div>
    <div class="nav-actions">
      <?php if ($u): ?>
        <a class="button button-primary button-small" href="/orders/new">Nouvelle commande</a>
        <form method="post" action="/logout" class="logout-form">
          <input type="hidden" name="_csrf" value="<?= e($_SESSION['_csrf'] ?? '') ?>">
          <button class="button button-dark button-small" type="submit">Déconnexion</button>
        </form>
      <?php else: ?>
        <a class="nav-login" href="/login">Connexion</a>
        <a class="button button-small button-dark" href="/login">Se connecter</a>
      <?php endif; ?>
    </div>
  </nav>
</header>
<main class="container page">
  <?php foreach (flash_pull() as $f): ?>
    <p class="alert <?= $f['type'] === 'success' ? 'success' : 'error' ?>" role="<?= $f['type'] === 'success' ? 'status' : 'alert' ?>">
      <?= $f['type'] === 'success' ? 'Succès : ' : 'Erreur : ' ?><?= e($f['msg']) ?>
    </p>
  <?php endforeach; ?>
  <?= $content ?>
</main>
</body>
</html>
