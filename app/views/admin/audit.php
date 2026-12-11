<?php
$title = $pageTitle;
$activeNav = 'journal';
$basePath = '/admin/journal';
$currentFilters = array_filter($filters, static fn($value): bool => $value !== '');
$pageUrl = static function (int $page) use ($currentFilters, $basePath): string {
	$params = $currentFilters;
	$params['page'] = $page;
	return $basePath . '?' . http_build_query($params);
};
$actionLabel = static fn(string $action): string => $actions[$action] ?? $action;
$formatDateTime = static function (?string $value): string {
	if ($value === null || $value === '') return '—';
	$parsed = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value, new \DateTimeZone('UTC'));
	if ($parsed === false) {
		try { $parsed = new \DateTimeImmutable($value); } catch (\Throwable $e) { return (string) $value; }
	}
	return $parsed->format('d/m/Y H:i');
};
$formatDetails = static function (?string $json): string {
	if ($json === null || trim($json) === '') return '—';
	$data = json_decode($json, true);
	if (!is_array($data) || $data === []) return '—';
	$parts = [];
	foreach ($data as $key => $value) {
		if (is_array($value)) $value = json_encode($value, JSON_UNESCAPED_UNICODE);
		$parts[] = $key . ': ' . $value;
	}
	return implode(' · ', $parts);
};
include __DIR__ . '/_header.php';
?>
<div class="page-heading list-heading">
	<div>
		<p class="eyebrow">SÉCURITÉ ET TRAÇABILITÉ</p>
		<h1>Journal des actions</h1>
		<p>Consultez les actions sensibles enregistrées par l'application.</p>
	</div>
	<span class="total-pill"><?= number_format($logs['total'], 0, ',', ' ') ?> entrée<?= $logs['total'] === 1 ? '' : 's' ?></span>
</div>

<section class="panel list-panel">
	<form class="filters-form" method="get" action="<?= $basePath ?>">
		<div class="filter-field">
			<label for="action">Action</label>
			<select id="action" name="action">
				<option value="">Toutes les actions</option>
				<?php foreach ($actions as $value => $label) { ?>
					<option value="<?= $escape($value) ?>" <?= ($filters['action'] ?? '') === $value ? 'selected' : '' ?>><?= $escape($label) ?></option>
				<?php } ?>
			</select>
		</div>
		<div class="search-field">
			<label for="user">Utilisateur</label>
			<div class="search-input-wrap"><span aria-hidden="true">⌕</span><input id="user" name="user" type="search" value="<?= $escape($filters['user'] ?? '') ?>" placeholder="Nom ou e-mail"></div>
		</div>
		<div class="filter-field date-filter"><label for="date_from">Du</label><input id="date_from" name="date_from" type="date" value="<?= $escape($filters['date_from'] ?? '') ?>"></div>
		<div class="filter-field date-filter"><label for="date_to">Au</label><input id="date_to" name="date_to" type="date" value="<?= $escape($filters['date_to'] ?? '') ?>"></div>
		<div class="filter-actions">
			<button class="filter-submit" type="submit">Appliquer</button>
			<a class="filter-reset" href="<?= $basePath ?>">Réinitialiser</a>
		</div>
	</form>

	<div class="list-meta">
		<span>Filtres : action, utilisateur, date</span>
		<span>Page <?= $logs['page'] ?> sur <?= $logs['pages'] ?></span>
	</div>
	<div class="table-scroll">
		<table class="data-table admin-list-table">
			<thead><tr>
				<th>Date</th>
				<th>Utilisateur</th>
				<th>Action</th>
				<th>Entité</th>
				<th>Détails</th>
				<th>IP</th>
			</tr></thead>
			<tbody>
				<?php if (!$logs['rows']) { ?><tr><td class="empty-state" colspan="6">Aucune action ne correspond à ces critères.</td></tr><?php } ?>
				<?php foreach ($logs['rows'] as $row) { ?>
					<tr>
						<td><?= $escape($formatDateTime($row['created_at'] ?? null)) ?></td>
						<td>
							<strong><?= $escape($row['user_name'] ?: 'Système / inconnu') ?></strong>
							<?php if (!empty($row['user_email'])) { ?><small class="row-subtitle"><?= $escape($row['user_email']) ?></small><?php } ?>
						</td>
						<td><span class="type-badge"><?= $escape($actionLabel((string) $row['action'])) ?></span></td>
						<td><?= $escape(($row['entity'] ?: '—') . ($row['entity_id'] ? ' #' . (int) $row['entity_id'] : '')) ?></td>
						<td><?= $escape($formatDetails($row['details'] ?? null)) ?></td>
						<td><?= $escape($row['ip'] ?: '—') ?></td>
					</tr>
				<?php } ?>
			</tbody>
		</table>
	</div>
	<div class="pagination">
		<span><?= $logs['total'] === 0 ? 0 : (($logs['page'] - 1) * 20) + 1 ?>–<?= min($logs['page'] * 20, $logs['total']) ?> sur <?= number_format($logs['total'], 0, ',', ' ') ?></span>
		<div class="pagination-actions">
			<?php if ($logs['page'] > 1) { ?><a href="<?= $pageUrl($logs['page'] - 1) ?>" aria-label="Page précédente">← Précédent</a><?php } else { ?><span class="is-disabled">← Précédent</span><?php } ?>
			<strong><?= $logs['page'] ?></strong>
			<?php if ($logs['page'] < $logs['pages']) { ?><a href="<?= $pageUrl($logs['page'] + 1) ?>" aria-label="Page suivante">Suivant →</a><?php } else { ?><span class="is-disabled">Suivant →</span><?php } ?>
		</div>
	</div>
</section>
<?php include __DIR__ . '/_footer.php'; ?>
