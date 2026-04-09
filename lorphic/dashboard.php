<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';

$clientId = getCurrentClientId();
$db = DB::getInstance();

// Handle admin client_id from query param
if (isAdmin() && isset($_GET['client_id'])) {
    $_SESSION['view_client_id'] = (int)$_GET['client_id'];
    $clientId = (int)$_GET['client_id'];
}

// GSC summary (last 30 days vs prior 30 days)
if ($clientId) {
    $gscCurrent = $db->fetch(
        "SELECT SUM(clicks) as clicks, SUM(impressions) as impressions,
                AVG(ctr) as ctr, AVG(avg_position) as avg_pos
         FROM gsc_data WHERE client_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)",
        [$clientId]
    );
    $gscPrior = $db->fetch(
        "SELECT SUM(clicks) as clicks, SUM(impressions) as impressions,
                AVG(ctr) as ctr, AVG(avg_position) as avg_pos
         FROM gsc_data WHERE client_id = ?
           AND date >= DATE_SUB(CURDATE(), INTERVAL 60 DAY)
           AND date < DATE_SUB(CURDATE(), INTERVAL 30 DAY)",
        [$clientId]
    );

    // Rankings summary
    $rankingsSummary = $db->fetch(
        "SELECT COUNT(DISTINCT k.id) as total_kw,
                SUM(CASE WHEN r.position <= 3 THEN 1 ELSE 0 END) as top3,
                SUM(CASE WHEN r.position <= 10 THEN 1 ELSE 0 END) as top10,
                AVG(r.change_value) as avg_change
         FROM keywords k
         LEFT JOIN rankings r ON r.keyword_id = k.id
           AND r.date = (SELECT MAX(r2.date) FROM rankings r2 WHERE r2.keyword_id = k.id)
         WHERE k.client_id = ?",
        [$clientId]
    );

    // Recent activities
    $recentActivities = $db->fetchAll(
        "SELECT * FROM activities WHERE client_id = ? ORDER BY created_at DESC LIMIT 5",
        [$clientId]
    );

    // GSC trend (last 14 days)
    $gscTrend = $db->fetchAll(
        "SELECT date, SUM(clicks) as clicks, SUM(impressions) as impressions
         FROM gsc_data WHERE client_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)
         GROUP BY date ORDER BY date ASC",
        [$clientId]
    );

    // Top keywords
    $topKeywords = $db->fetchAll(
        "SELECT k.keyword, r.position, r.change_value, r.date
         FROM keywords k
         INNER JOIN rankings r ON r.keyword_id = k.id
           AND r.date = (SELECT MAX(r2.date) FROM rankings r2 WHERE r2.keyword_id = k.id)
         WHERE k.client_id = ?
         ORDER BY r.position ASC LIMIT 5",
        [$clientId]
    );
} else {
    // Admin overview - all clients
    $gscCurrent = $db->fetch(
        "SELECT SUM(clicks) as clicks, SUM(impressions) as impressions,
                AVG(ctr) as ctr, AVG(avg_position) as avg_pos
         FROM gsc_data WHERE date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)"
    );
    $gscPrior = $db->fetch(
        "SELECT SUM(clicks) as clicks, SUM(impressions) as impressions,
                AVG(ctr) as ctr, AVG(avg_position) as avg_pos
         FROM gsc_data WHERE date >= DATE_SUB(CURDATE(), INTERVAL 60 DAY)
           AND date < DATE_SUB(CURDATE(), INTERVAL 30 DAY)"
    );
    $rankingsSummary = $db->fetch(
        "SELECT COUNT(DISTINCT k.id) as total_kw,
                SUM(CASE WHEN r.position <= 3 THEN 1 ELSE 0 END) as top3,
                SUM(CASE WHEN r.position <= 10 THEN 1 ELSE 0 END) as top10,
                AVG(r.change_value) as avg_change
         FROM keywords k
         LEFT JOIN rankings r ON r.keyword_id = k.id
           AND r.date = (SELECT MAX(r2.date) FROM rankings r2 WHERE r2.keyword_id = k.id)"
    );
    $recentActivities = $db->fetchAll(
        "SELECT a.*, c.name as client_name FROM activities a
         LEFT JOIN clients c ON a.client_id = c.id
         ORDER BY a.created_at DESC LIMIT 5"
    );
    $gscTrend = $db->fetchAll(
        "SELECT date, SUM(clicks) as clicks, SUM(impressions) as impressions
         FROM gsc_data WHERE date >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)
         GROUP BY date ORDER BY date ASC"
    );
    $topKeywords = $db->fetchAll(
        "SELECT k.keyword, r.position, r.change_value, r.date, c.name as client_name
         FROM keywords k
         INNER JOIN rankings r ON r.keyword_id = k.id
           AND r.date = (SELECT MAX(r2.date) FROM rankings r2 WHERE r2.keyword_id = k.id)
         INNER JOIN clients c ON k.client_id = c.id
         ORDER BY r.position ASC LIMIT 5"
    );
}

// Calc changes
$clicks = (int)($gscCurrent['clicks'] ?? 0);
$impressions = (int)($gscCurrent['impressions'] ?? 0);
$ctr = round((float)($gscCurrent['ctr'] ?? 0), 2);
$avgPos = round((float)($gscCurrent['avg_pos'] ?? 0), 1);

$priorClicks = (int)($gscPrior['clicks'] ?? 1);
$priorImpressions = (int)($gscPrior['impressions'] ?? 1);
$clicksChange = $priorClicks > 0 ? round((($clicks - $priorClicks) / $priorClicks) * 100, 1) : 0;
$impChange = $priorImpressions > 0 ? round((($impressions - $priorImpressions) / $priorImpressions) * 100, 1) : 0;

// Chart data
$trendDates     = array_map(fn($r) => date('M j', strtotime($r['date'])), $gscTrend);
$trendClicks    = array_map(fn($r) => (int)$r['clicks'], $gscTrend);
$trendImpressions = array_map(fn($r) => (int)$r['impressions'], $gscTrend);
?>

<!-- Stats Grid -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon teal">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/>
            </svg>
        </div>
        <p class="stat-label">Total Clicks</p>
        <p class="stat-value"><?= formatNumber($clicks) ?></p>
        <span class="stat-change <?= getChangeClass($clicksChange) ?>">
            <?= getChangeIcon($clicksChange) ?> <?= abs($clicksChange) ?>% vs last month
        </span>
    </div>

    <div class="stat-card">
        <div class="stat-icon orange">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                <circle cx="12" cy="12" r="3"/>
            </svg>
        </div>
        <p class="stat-label">Impressions</p>
        <p class="stat-value"><?= formatNumber($impressions) ?></p>
        <span class="stat-change <?= getChangeClass($impChange) ?>">
            <?= getChangeIcon($impChange) ?> <?= abs($impChange) ?>% vs last month
        </span>
    </div>

    <div class="stat-card">
        <div class="stat-icon purple">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="22,12 18,12 15,21 9,3 6,12 2,12"/>
            </svg>
        </div>
        <p class="stat-label">Avg CTR</p>
        <p class="stat-value"><?= formatCtr($ctr) ?></p>
        <span class="stat-change neutral">Last 30 days</span>
    </div>

    <div class="stat-card">
        <div class="stat-icon blue">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/>
                <line x1="6" y1="20" x2="6" y2="14"/>
            </svg>
        </div>
        <p class="stat-label">Avg Position</p>
        <p class="stat-value"><?= $avgPos ?></p>
        <?php $posChange = round((float)($rankingsSummary['avg_change'] ?? 0), 1); ?>
        <span class="stat-change <?= $posChange > 0 ? 'positive' : ($posChange < 0 ? 'negative' : 'neutral') ?>">
            <?= $posChange > 0 ? '↑' : ($posChange < 0 ? '↓' : '–') ?> <?= abs($posChange) ?> avg change
        </span>
    </div>
</div>

<!-- Charts Row -->
<div class="grid-2 mb-24">
    <div class="card">
        <div class="card-header">
            <span class="card-title">Clicks & Impressions (14 days)</span>
            <span class="badge badge-teal">Live</span>
        </div>
        <div class="card-body">
            <div class="chart-container">
                <canvas id="trendChart"></canvas>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <span class="card-title">Keyword Rankings Overview</span>
        </div>
        <div class="card-body">
            <div class="chart-container">
                <canvas id="rankingsChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Bottom Row -->
<div class="grid-2">
    <!-- Top Keywords -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Top Keywords</span>
            <a href="<?= APP_URL ?>/rankings.php" class="btn btn-ghost btn-sm">View all</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Keyword</th>
                        <th>Position</th>
                        <th>Change</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($topKeywords as $kw): ?>
                    <?php
                        $pos = (float)$kw['position'];
                        $chg = (float)$kw['change_value'];
                        $posClass = $pos <= 3 ? 'pos-top3' : ($pos <= 10 ? 'pos-top10' : ($pos <= 20 ? 'pos-top20' : 'pos-lower'));
                    ?>
                    <tr>
                        <td>
                            <?= sanitize($kw['keyword']) ?>
                            <?php if (isset($kw['client_name'])): ?>
                            <span class="badge badge-gray" style="margin-left:6px;font-size:10px"><?= sanitize($kw['client_name']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><span class="position-pill <?= $posClass ?>">#<?= formatPosition($pos) ?></span></td>
                        <td>
                            <span class="rank-change <?= $chg > 0 ? 'up' : ($chg < 0 ? 'down' : 'flat') ?>">
                                <?= $chg > 0 ? '↑' : ($chg < 0 ? '↓' : '–') ?> <?= abs($chg) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($topKeywords)): ?>
                    <tr><td colspan="3" class="text-muted" style="text-align:center;padding:24px">No ranking data yet</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Recent Activity</span>
            <a href="<?= APP_URL ?>/activity.php" class="btn btn-ghost btn-sm">View all</a>
        </div>
        <div class="card-body">
            <div class="activity-feed">
                <?php foreach ($recentActivities as $act): ?>
                <div class="activity-item">
                    <div class="activity-icon-wrap" style="background:<?= getActivityColor($act['type']) ?>22; color:<?= getActivityColor($act['type']) ?>">
                        <?= getActivityIcon($act['type']) ?>
                    </div>
                    <div class="activity-body">
                        <div class="activity-title"><?= sanitize($act['title']) ?></div>
                        <?php if (!empty($act['description'])): ?>
                        <div class="activity-desc"><?= sanitize(substr($act['description'], 0, 90)) ?>...</div>
                        <?php endif; ?>
                        <div class="activity-meta">
                            <span class="badge badge-<?= $act['type'] === 'backlink' ? 'teal' : ($act['type'] === 'technical' ? 'orange' : 'purple') ?>" style="font-size:10px">
                                <?= ucfirst($act['type']) ?>
                            </span>
                            <span class="activity-time"><?= timeAgo($act['created_at']) ?></span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($recentActivities)): ?>
                <div class="empty-state">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/></svg>
                    <p>No activity yet</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// Trend chart
(function() {
    const ctx = document.getElementById('trendChart').getContext('2d');
    const opts = getChartDefaults();
    opts.plugins.legend.display = true;
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($trendDates) ?>,
            datasets: [
                {
                    label: 'Clicks',
                    data: <?= json_encode($trendClicks) ?>,
                    borderColor: chartColors.teal,
                    backgroundColor: chartColors.tealAlpha,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 3
                },
                {
                    label: 'Impressions',
                    data: <?= json_encode($trendImpressions) ?>,
                    borderColor: chartColors.orange,
                    backgroundColor: chartColors.orangeAlpha,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 3,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            ...opts,
            scales: {
                ...opts.scales,
                y: { ...opts.scales.y, position: 'left' },
                y1: {
                    position: 'right',
                    grid: { drawOnChartArea: false, color: chartColors.grid },
                    ticks: { color: chartColors.text, font: { size: 11 } }
                }
            }
        }
    });
})();

// Rankings doughnut
(function() {
    const ctx = document.getElementById('rankingsChart').getContext('2d');
    const top3  = <?= (int)($rankingsSummary['top3'] ?? 0) ?>;
    const top10 = <?= max(0, (int)($rankingsSummary['top10'] ?? 0) - (int)($rankingsSummary['top3'] ?? 0)) ?>;
    const total = <?= (int)($rankingsSummary['total_kw'] ?? 0) ?>;
    const rest  = Math.max(0, total - top3 - top10);
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Top 3', 'Top 10', 'Below 10'],
            datasets: [{
                data: [top3, top10, rest],
                backgroundColor: ['#14B8A6', '#F97316', '#334155'],
                borderWidth: 0,
                hoverOffset: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '70%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: chartColors.text,
                        font: { size: 12 },
                        padding: 16,
                        boxWidth: 12
                    }
                },
                tooltip: {
                    backgroundColor: '#1E293B',
                    borderColor: '#334155',
                    borderWidth: 1,
                    titleColor: '#fff',
                    bodyColor: '#9CA3AF',
                    padding: 10
                }
            }
        }
    });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
