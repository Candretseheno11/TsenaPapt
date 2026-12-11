<?php
$title = 'Tableau de bord';
$activeNav = 'dashboard';
$periodLabels = [30 => '30 derniers jours', 90 => '90 derniers jours', 365 => '12 derniers mois'];
$formatMoney = static function ($amount): string {
	return number_format((float) $amount, 0, ',', ' ') . ' Ar';
};
$formatDate = static function ($date): string {
	$parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $date);
	return $parsed ? $parsed->format('d/m/Y') : (string) $date;
};
$points = $data['chart']['points'];
$chartLine = implode(' ', array_map(
	static fn(array $point): string => $point['x'] . ',' . $point['y'],
	$points
));
$firstPoint = $points[0];
$lastPoint = $points[count($points) - 1];
$chartArea = 'M ' . $firstPoint['x'] . ',166 L ' . $chartLine . ' L ' . $lastPoint['x'] . ',166 Z';
include __DIR__ . '/_header.php';
?>
<div class="page-heading">
	<div>
		<p class="eyebrow">VUE D'ENSEMBLE</p>
		<h1>Bonjour, <?= $escape($user['name']) ?> <span aria-hidden="true">✳</span></h1>
		<p>Voici ce qui se passe dans votre papeterie.</p>
	</div>
	<form class="period-form" method="get" action="/admin">
		<label for="period">Période du chiffre d'affaires</label>
		<select id="period" name="period">
			<?php foreach ($periodLabels as $days => $label) { ?>
				<option value="<?= $days ?>" <?= $period === $days ? 'selected' : '' ?>><?= $escape($label) ?></option>
			<?php } ?>
		</select>
		<button class="period-submit" type="submit">Actualiser</button>
	</form>
</div>

<section class="metric-grid" aria-label="Indicateurs clés">
	<article class="metric-card metric-revenue">
		<div class="metric-card-top"><span class="metric-icon">Ar</span><span class="metric-caption">CHIFFRE D'AFFAIRES</span></div>
		<strong class="metric-value"><?= $formatMoney($data['revenue']) ?></strong>
		<span class="metric-note">Commandes payées ou livrées · <?= $periodLabels[$period] ?></span>
	</article>
	<article class="metric-card">
		<div class="metric-card-top"><span class="metric-icon icon-green">◉</span><span class="metric-caption">CLIENTS ACTIFS</span></div>
		<strong class="metric-value"><?= number_format($data['customers'], 0, ',', ' ') ?></strong>
		<span class="metric-note">Clients dans votre fichier</span>
		<a class="metric-link" href="/admin/clients">Voir les clients <span>→</span></a>
	</article>
	<article class="metric-card">
		<div class="metric-card-top"><span class="metric-icon icon-peach">▤</span><span class="metric-caption">PRODUITS ACTIFS</span></div>
		<strong class="metric-value"><?= number_format($data['products'], 0, ',', ' ') ?></strong>
		<span class="metric-note">Références disponibles</span>
		<a class="metric-link" href="/admin/produits">Voir les produits <span>→</span></a>
	</article>
	<article class="metric-card">
		<div class="metric-card-top"><span class="metric-icon icon-lilac">↗</span><span class="metric-caption">COMMANDES</span></div>
		<strong class="metric-value"><?= number_format($data['orders'], 0, ',', ' ') ?></strong>
		<span class="metric-note">Commandes non supprimées</span>
		<a class="metric-link" href="/admin/commandes">Voir les commandes <span>→</span></a>
	</article>
</section>

<section class="dashboard-grid">
	<article class="panel revenue-panel">
		<div class="panel-heading">
			<div><p class="eyebrow">ACTIVITÉ COMMERCIALE</p><h2>Évolution du chiffre d'affaires</h2></div>
			<span class="panel-period"><?= $formatDate($data['chart']['start']) ?> — <?= $formatDate($data['chart']['end']) ?></span>
		</div>
		<p class="chart-caption">Montants des commandes payées ou livrées</p>
		<div class="chart-wrap">
			<div class="chart-y-labels" aria-hidden="true">
				<span><?= $formatMoney($data['chart']['max']) ?></span>
				<span><?= $formatMoney((int) round($data['chart']['max'] / 2)) ?></span>
				<span>0 Ar</span>
			</div>
			<svg class="revenue-chart" viewBox="0 0 760 205" role="img" aria-label="Graphique du chiffre d'affaires sur <?= $periodLabels[$period] ?>">
				<defs><linearGradient id="revenueFill" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" stop-color="#6b876d" stop-opacity=".24"/><stop offset="100%" stop-color="#6b876d" stop-opacity="0"/></linearGradient></defs>
				<line class="chart-gridline" x1="28" y1="34" x2="732" y2="34"/>
				<line class="chart-gridline" x1="28" y1="100" x2="732" y2="100"/>
				<line class="chart-gridline" x1="28" y1="166" x2="732" y2="166"/>
				<path class="chart-area" d="<?= $chartArea ?>"/>
				<polyline class="chart-line" points="<?= $chartLine ?>"/>
				<?php foreach ($points as $point) { ?>
					<circle class="chart-point" cx="<?= $point['x'] ?>" cy="<?= $point['y'] ?>" r="4">
						<title><?= $formatMoney($point['value']) ?></title>
					</circle>
				<?php } ?>
				<?php foreach ($data['chart']['labels'] as $label) { ?>
					<text class="chart-label" x="<?= $label['x'] ?>" y="194" text-anchor="middle"><?= $escape($label['label']) ?></text>
				<?php } ?>
			</svg>
		</div>
	</article>

	<article class="panel activity-panel">
		<div class="panel-heading">
			<div><p class="eyebrow">À SUIVRE</p><h2>Activité du jour</h2></div>
			<span class="today-dot" aria-hidden="true"></span>
		</div>
		<div class="activity-stat"><span class="activity-icon">↗</span><div><strong><?= number_format($data['today_orders'], 0, ',', ' ') ?></strong><span>commande<?= $data['today_orders'] === 1 ? '' : 's' ?> aujourd'hui</span></div></div>
		<div class="activity-stat"><span class="activity-icon icon-wait">◷</span><div><strong><?= number_format($data['pending_orders'], 0, ',', ' ') ?></strong><span>en attente de traitement</span></div></div>
		<div class="activity-stat"><span class="activity-icon icon-alert">!</span><div><strong><?= number_format($data['low_stock'], 0, ',', ' ') ?></strong><span>produit<?= $data['low_stock'] === 1 ? '' : 's' ?> en alerte de stock</span></div></div>
		<a class="activity-link" href="/admin/commandes">Consulter les commandes <span>→</span></a>
	</article>
</section>

<section class="panel recent-panel">
	<div class="panel-heading">
		<div><p class="eyebrow">DERNIÈRES VENTES</p><h2>Commandes récentes</h2></div>
		<a class="panel-link" href="/admin/commandes">Toutes les commandes <span>→</span></a>
	</div>
	<div class="table-scroll">
		<table class="data-table">
			<thead><tr><th>Référence</th><th>Client</th><th>Date</th><th>Statut</th><th class="align-right">Montant</th></tr></thead>
			<tbody>
				<?php if (empty($data['recent_orders'])) { ?>
					<tr><td class="empty-state" colspan="5">Aucune commande pour le moment.</td></tr>
				<?php } else { ?>
					<?php foreach ($data['recent_orders'] as $order) { ?>
						<tr>
							<td><strong class="order-reference"><?= $escape($order['reference']) ?></strong></td>
							<td><?= $escape($order['customer_name']) ?></td>
							<td><?= $formatDate($order['order_date']) ?></td>
							<td><span class="status-badge status-<?= $escape($order['status']) ?>"><?= $escape([
								'en_attente' => 'En attente',
								'payee' => 'Payée',
								'livree' => 'Livrée',
								'annulee' => 'Annulée',
							][$order['status']] ?? $order['status']) ?></span></td>
							<td class="align-right"><?= $formatMoney($order['total_amount']) ?></td>
						</tr>
					<?php } ?>
				<?php } ?>
			</tbody>
		</table>
	</div>
</section>
<?php include __DIR__ . '/_footer.php'; ?>
