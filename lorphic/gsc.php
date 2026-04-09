<?php
$pageTitle = 'GSC Updates';
require_once __DIR__ . '/includes/header.php';

$clientId = getCurrentClientId();
$db = DB::getInstance();

$days = isset($_GET['days']) ? (int)$_GET['days'] : 30;
$days = in_array($days, [7, 14, 30, 90]) ? $days : 30;

if (!$clientId && !isAdmin()) {
    echo '<div class="alert alert-info">Please select a client to view GSC data.</div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$params = $clientId ? [$clientId, $days] : [$days];
$clientFilter = $clientId ? "WHERE g.client_id = ? AND" : "WHERE";

// Summary
$summary = $db->fetch(
    "SELECT SUM(clicks) as clicks, SUM(impressions) as impressions,
            AVG(ctr) as ctr, AVG(avg_position) as avg_pos,
            COUNT(DISTINCT date) as days_tracked
     FROM gsc_data g
     $clientFilter date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)" . ($clientId ? "" : ""),
    $clientId ? [$clientId, $days] : [$days]
);

// Daily trend
$trend = $db->fetchAll(
    "SELECT date, SUM(clicks) as clicks, SUM(impressions) as impressions,
            AVG(ctr) as ctr, AVG(avg_position) as avg_pos
     FROM gsc_data g
     $clientFilter date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
     GROUP BY date ORDER BY date ASC",
    $clientId ? [$clientId, $days] : [$days]
);

// Top queries
$topQueries = $db->fetchAll(
    "SELECT query, SUM(clicks) as clicks, SUM(impressions) as impressions,
            AVG(ctr) as ctr, AVG(avg_position) as avg_pos
     FROM gsc_data g
     $clientFilter query IS NOT NULL AND query != ''
       AND date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
     GROUP BY query ORDER BY clicks DESC LIMIT 20",
    $clientId ? [$clientId, $days] : [$days]
);

// Top pages
$topPages = $db->fetchAll(
    "SELECT page, SUM(clicks) as clicks, SUM(impressions) as impressions,
            AVG(ctr) as ctr, AVG(avg_position) as avg_pos
     FROM gsc_data g
     $clientFilter page IS NOT NULL AND page != ''
       AND date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
     GROUP BY page ORDER BY clicks DESC LIMIT 10",
    $clientId ? [$clientId, $days] : [$days]
);

// Chart data
$dates       = array_map(fn($r) => date('M j', strtotime($r['date'])), $trend);
$clicksData  = array_map(fn($r) => (int)$r['clicks'], $trend);
$impData     = array_map(fn($r) => (int)$r['impressions'], $trend);
$ctrData     = array_map(fn($r) => round((float)$r['ctr'], 2), $trend);
$posData     = array_map(fn($r) => round((float)$r['avg_pos'], 1), $trend);
?>

<!-- Filter bar -->
<div class="filter-bar">
    <span style="color:var(--gray);font-size:13px;">Date range:</span>
    <?php foreach ([7 => '7 days', 14 => '14 days', 30 => '30 days', 90 => '90 days'] as $d => $label): ?>
    <a href="?days=<?= $d ?>"
       class="btn btn-sm <?= $days === $d ? 'btn-primary' : 'btn-ghost' ?>">
       <?= $label ?>
    </a>
    <?php endforeach; ?>
</div>

<!-- Stats -->
<div class="stats-grid" style="margin-bottom:24px">
    <div class="stat-card">
        <div class="stat-icon teal">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/>
            </svg>
        </div>
        <p class="stat-label">Total Clicks</p>
        <p class="stat-value"><?= formatNumber((int)($summary['clicks'] ?? 0)) ?></p>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
            </svg>
        </div>
        <p class="stat-label">Impressions</p>
        <p class="stat-value"><?= formatNumber((int)($summary['impressions'] ?? 0)) ?></p>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="22,12 18,12 15,21 9,3 6,12 2,12"/>
            </svg>
        </div>
        <p class="stat-label">Avg CTR</p>
        <p class="stat-value"><?= formatCtr((float)($summary['ctr'] ?? 0)) ?></p>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/>
                <line x1="6" y1="20" x2="6" y2="14"/>
            </svg>
        </div>
        <p class="stat-label">Avg Position</p>
        <p class="stat-value"><?= formatPosition((float)($summary['avg_pos'] ?? 0)) ?></p>
    </div>
</div>

<!-- Charts -->
<div class="grid-2 mb-24">
    <div class="card">
        <div class="card-header"><span class="card-title">Clicks Over Time</span></div>
        <div class="card-body">
            <div class="chart-container">
                <canvas id="clicksChart"></canvas>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><span class="card-title">Average Position Over Time</span></div>
        <div class="card-body">
            <div class="chart-container">
                <canvas id="positionChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Tabs: Queries / Pages -->
<div class="mb-16">
    <div class="tab-bar">
        <button class="tab-btn active" data-tab-btn="gsc" data-tab="queries" onclick="switchTab('gsc','queries')">
            Top Queries
        </button>
        <button class="tab-btn" data-tab-btn="gsc" data-tab="pages" onclick="switchTab('gsc','pages')">
            Top Pages
        </button>
    </div>
</div>

<!-- Queries Table -->
<div id="gsc-queries" data-tab-group="gsc" class="card" style="display:block">
    <div class="card-header">
        <span class="card-title">Top Queries</span>
        <span class="badge badge-gray"><?= count($topQueries) ?> queries</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Query</th>
                    <th>Clicks</th>
                    <th>Impressions</th>
                    <th>CTR</th>
                    <th>Avg Position</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($topQueries as $i => $q): ?>
                <tr>
                    <td>
                        <span style="color:var(--gray-dark);margin-right:8px;font-size:12px"><?= $i+1 ?></span>
                        <?= sanitize($q['query']) ?>
                    </td>
                    <td style="color:var(--teal);font-weight:600"><?= formatNumber((int)$q['clicks']) ?></td>
                    <td><?= formatNumber((int)$q['impressions']) ?></td>
                    <td><?= formatCtr((float)$q['ctr']) ?></td>
                    <td>
                        <?php $p = (float)$q['avg_pos'];
                        $cls = $p <= 3 ? 'pos-top3' : ($p <= 10 ? 'pos-top10' : ($p <= 20 ? 'pos-top20' : 'pos-lower')); ?>
                        <span class="position-pill <?= $cls ?>"><?= formatPosition($p) ?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($topQueries)): ?>
                <tr><td colspan="5" class="text-muted" style="text-align:center;padding:32px">No GSC data available</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Pages Table -->
<div id="gsc-pages" data-tab-group="gsc" class="card" style="display:none">
    <div class="card-header">
        <span class="card-title">Top Pages</span>
        <span class="badge badge-gray"><?= count($topPages) ?> pages</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Page</th>
                    <th>Clicks</th>
                    <th>Impressions</th>
                    <th>CTR</th>
                    <th>Avg Position</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($topPages as $i => $pg): ?>
                <tr>
                    <td style="color:var(--gray-dark)"><?= $i+1 ?></td>
                    <td class="td-url" title="<?= sanitize($pg['page']) ?>"><?= sanitize($pg['page']) ?></td>
                    <td style="color:var(--teal);font-weight:600"><?= formatNumber((int)$pg['clicks']) ?></td>
                    <td><?= formatNumber((int)$pg['impressions']) ?></td>
                    <td><?= formatCtr((float)$pg['ctr']) ?></td>
                    <td>
                        <?php $p = (float)$pg['avg_pos'];
                        $cls = $p <= 3 ? 'pos-top3' : ($p <= 10 ? 'pos-top10' : ($p <= 20 ? 'pos-top20' : 'pos-lower')); ?>
                        <span class="position-pill <?= $cls ?>"><?= formatPosition($p) ?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Clicks chart
(function() {
    const ctx = document.getElementById('clicksChart').getContext('2d');
    const opts = getChartDefaults();
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($dates) ?>,
            datasets: [{
                label: 'Clicks',
                data: <?= json_encode($clicksData) ?>,
                borderColor: chartColors.teal,
                backgroundColor: chartColors.tealAlpha,
                fill: true, tension: 0.4, pointRadius: 3
            }]
        },
        options: { ...opts, plugins: { ...opts.plugins, legend: { display: false } } }
    });
})();

// Position chart (lower is better - invert)
(function() {
    const ctx = document.getElementById('positionChart').getContext('2d');
    const opts = getChartDefaults();
    opts.scales.y.reverse = true;
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($dates) ?>,
            datasets: [{
                label: 'Avg Position',
                data: <?= json_encode($posData) ?>,
                borderColor: chartColors.orange,
                backgroundColor: chartColors.orangeAlpha,
                fill: true, tension: 0.4, pointRadius: 3
            }]
        },
        options: {
            ...opts,
            plugins: { ...opts.plugins, legend: { display: false } }
        }
    });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
