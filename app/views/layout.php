<?php
/* Layout minimal : à FUSIONNER avec le tien (ce qui compte : le menu par rôle et l'affichage des messages flash). */
$u = current_user();
$role = $u['role'] ?? '';
$manager = in_array($role, ['gestionnaire', 'administrateur'], true);
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? '') ?> · Papeterie</title>

  <link rel="stylesheet" href="/assets/landing.css">
<link rel="stylesheet" href="/assets/app.css">
  <style>
    body{font:16px/1.5 system-ui,sans-serif;margin:0;color:#1b1f2a}
    header{background:#232f6b;padding:.6rem 1rem} nav a{color:#fff;margin-right:1rem}
    main{max-width:960px;margin:1.5rem auto;padding:0 1rem}
    label{display:block;margin:.6rem 0}
    input,select,textarea{display:block;width:100%;max-width:420px;padding:.4rem;font:inherit}
    table{border-collapse:collapse;width:100%} th,td{border-bottom:1px solid #d8dbe6;padding:.4rem;text-align:left}
    td.num,th.num{text-align:right}
    .filters{display:flex;flex-wrap:wrap;gap:1rem;align-items:end;margin:1rem 0}
    .filters label{margin:0}
    .alert{padding:.6rem 1rem;border:1px solid;margin:.5rem 0}
    .alert.success{border-color:#1b6e3a;color:#14532d} .alert.error{border-color:#a40e26;color:#a40e26}
    .error{color:#a40e26;margin:.2rem 0}
    .pager{display:flex;gap:1rem;align-items:center;margin:1rem 0}
  </style>
</head>
<body>
<header>
  <nav aria-label="Menu principal">
    <?php if ($u): ?>
      <?php if ($role === 'administrateur'): ?><a href="/customers/new">Nouveau client</a><?php endif; ?>
      <?php if (in_array($role, ['gestionnaire', 'administrateur'], true)): ?><a href="/orders">Toutes les commandes</a><?php endif; ?>
      <?php if ($role === 'utilisateur'): ?><a href="/orders">Mes commandes</a><?php endif; ?>
      <a href="/products">Produits</a>
      <?php if (in_array($role, ['utilisateur', 'gestionnaire', 'administrateur'], true)): ?>
        <a class="button button-primary button-small" href="/orders/new">Nouvelle commande</a>
      <?php endif; ?>
      <?php if ($manager): ?><a href="/users/new">Créer un compte</a><?php endif; ?>
      <form method="post" action="/logout" style="display:inline">
        <input type="hidden" name="_csrf" value="<?= e($_SESSION['_csrf'] ?? '') ?>">
        <button type="submit">Déconnexion</button>
      </form>
    <?php else: ?>
      <a href="/login">Connexion</a>
    <?php endif; ?>
  </nav>
</header>
<main>
  <?php foreach (flash_pull() as $f): ?>
    <p class="alert <?= $f['type'] === 'success' ? 'success' : 'error' ?>" role="<?= $f['type'] === 'success' ? 'status' : 'alert' ?>">
      <?= $f['type'] === 'success' ? 'Succès : ' : 'Erreur : ' ?><?= e($f['msg']) ?>
    </p>
  <?php endforeach; ?>
  <?= $content ?>
</main>
</body>
</html>
