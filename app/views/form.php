<?php
$v   = fn($k) => e($c[$k] ?? '');
$err = fn($k) => isset($errors[$k]) ? '<p class="error">' . e($errors[$k]) . '</p>' : '';
$type = $c['type'] ?? 'particulier';
?>
<h1>Nouveau client</h1>
<?php if ($errors): ?><p class="alert error" role="alert">Erreur : le formulaire contient des erreurs, corrigez-les ci-dessous.</p><?php endif; ?>

<form method="post" action="/customers/new">
  <?= csrf_field() ?>
  <label>Nom *
    <input name="name" required maxlength="120" value="<?= $v('name') ?>">
  </label><?= $err('name') ?>

  <label>Type
    <select name="type">
      <?php foreach (CustomerModel::TYPES as $k => $label): ?>
        <option value="<?= e($k) ?>" <?= $type === $k ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </label><?= $err('type') ?>

  <label>E-mail <input type="email" name="email" value="<?= $v('email') ?>"></label><?= $err('email') ?>
  <label>Téléphone <input name="phone" value="<?= $v('phone') ?>"></label><?= $err('phone') ?>
  <label>Adresse <input name="address" value="<?= $v('address') ?>"></label>
  <label>Notes <textarea name="notes" rows="3"><?= $v('notes') ?></textarea></label>

  <p><button type="submit">Enregistrer</button> <a href="/customers">Annuler</a></p>
</form>
<script>
  // Anti double clic (le serveur se protège aussi avec le jeton à usage unique)
  document.querySelector('form').addEventListener('submit', function () {
    var b = this.querySelector('button[type=submit]'); b.disabled = true; b.textContent = 'Enregistrement…';
  });
</script>
