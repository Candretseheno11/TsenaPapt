<?php
$title = $pageTitle;
$activeNav = 'utilisateurs';
include __DIR__ . '/_header.php';
$roleLabel = static fn(string $role): string => [
	'utilisateur' => 'Utilisateur',
	'gestionnaire' => 'Gestionnaire',
	'administrateur' => 'Administrateur',
][$role] ?? $role;
?>
<div class="page-heading list-heading">
	<div>
		<p class="eyebrow">GESTION DES ACCÈS</p>
		<h1>Utilisateurs</h1>
		<p>Consultez les comptes et modifiez les rôles. Chaque changement est journalisé.</p>
	</div>
	<span class="total-pill"><?= count($users) ?> compte<?= count($users) === 1 ? '' : 's' ?></span>
</div>

<?php if (!empty($flash)) { ?>
	<div class="admin-alert" role="<?= ($flash['type'] ?? '') === 'success' ? 'status' : 'alert' ?>"><?= $escape($flash['message'] ?? '') ?></div>
<?php } ?>

<section class="panel list-panel">
	<div class="table-scroll">
		<table class="data-table admin-list-table">
			<thead><tr>
				<th>Nom</th>
				<th>E-mail</th>
				<th>Rôle actuel</th>
				<th>Changer le rôle</th>
				<th>Créé le</th>
			</tr></thead>
			<tbody>
				<?php foreach ($users as $row) { ?>
					<tr>
						<td><strong><?= $escape($row['name']) ?></strong><?= (int) $row['id'] === (int) $user['id'] ? ' <small class="row-subtitle">(vous)</small>' : '' ?></td>
						<td><?= $escape($row['email']) ?></td>
						<td><span class="type-badge"><?= $escape($roleLabel((string) $row['role'])) ?></span></td>
						<td>
							<?php if ((int) $row['id'] === (int) $user['id']) { ?>
								<span class="muted">—</span>
							<?php } else { ?>
								<form method="post" action="/admin/utilisateurs/<?= (int) $row['id'] ?>/role" style="display:flex;gap:8px;align-items:center;">
									<input type="hidden" name="_csrf" value="<?= $escape($csrfToken) ?>">
									<select name="role">
										<?php foreach (['utilisateur','gestionnaire','administrateur'] as $role) { ?>
											<option value="<?= $role ?>" <?= $row['role'] === $role ? 'selected' : '' ?>><?= $escape($roleLabel($role)) ?></option>
										<?php } ?>
									</select>
									<button class="filter-submit" type="submit">Enregistrer</button>
								</form>
							<?php } ?>
						</td>
						<td><?= $escape(substr((string) $row['created_at'], 0, 10)) ?></td>
					</tr>
				<?php } ?>
			</tbody>
		</table>
	</div>
</section>
<?php include __DIR__ . '/_footer.php'; ?>
