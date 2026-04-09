<?php
$pageTitle = 'Rankings';
require_once __DIR__ . '/includes/header.php';

$clientId = getCurrentClientId();
$db = DB::getInstance();

// Get keywords with latest rankings
if ($clientId) {
    $keywords = $db->fetchAll(
        "SELECT k.id, k.keyword, k.target_url,
                r.position, r.previous_position, r.change_value, r.date as last_updated
         FROM keywords k
         LEFT JOIN rankings r ON r.keyword_id = k.id
           AND r.date = (SELECT MAX(r2.date) FROM rankings r2 WHERE r2.keyword_id = k.id)
         WHERE k.client_id = ?
         ORDER BY r.position ASC NULLS LAST",
        [$clientId]
    );

    // Get history for a keyword (for chart - default to first keyword)
    $kwId = isset($_GET['kw']) ? (int)$_GET['kw'] : (empty($keywords) ? 0 : $keywords[0]['id']);

    $rankHistory = $kwId ? $db->fetchAll(
        "SELECT date, position FROM rankings WHERE keyword_id = ?
         ORDER BY date ASC LIMIT 30",
        [$kwId]
    ) : [];

    $selectedKw = $kwId ? $db->fetch("SELECT keyword FROM keywords WHERE id = ?", [$kwId]) : null;
} else {
    // Admin: show all keywords
    $keywords = $db->fetchAll(
        "SELECT k.id, k.keyword, k.target_url, c.name as client_name,
                r.position, r.previous_position, r.change_value, r.date as last_updated
         FROM keywords k
         INNER JOIN clients c ON k.client_id = c.id
         LEFT JOIN rankings r ON r.keyword_id = k.id
           AND r.date = (SELECT MAX(r2.date) FROM rankings r2 WHERE r2.keyword_id = k.id)
         ORDER BY r.position ASC"
    );
    $kwId = isset($_GET['kw']) ? (int)$_GET['kw'] : 0;
    $rankHistory = $kwId ? $db->fetchAll(
        "SELECT date, position FROM rankings WHERE keyword_id = ?
         ORDER BY date ASC LIMIT 30",
        [$kwId]
    ) : [];
    $selectedKw = $kwId ? $db->fetch("SELECT keyword FROM keywords WHERE id = ?", [$kwId]) : null;
}

// Stats
$total     = count($keywords);
$top3      = count(array_filter($keywords, fn($k) => ($k['position'] ?? 999) <= 3));
$top10     = count(array_filter($keywords, fn($k) => ($k['position'] ?? 999) <= 10));
$improved  = count(array_filter($keywords, fn($k) => ($k['change_value'] ?? 0) > 0));

// Chart data
$histDates = array_map(fn($r) => date('M j', strtotime($r['date'])), $rankHistory);
$histPos   = array_map(fn($r) => (float)$r['position'], $rankHistory);
?>

<!-- Stats -->
<div class="stats-grid mb-24">
    <div class="stat-card">
        <div class="stat-icon teal">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
        </div>
        <p class="stat-label">Total Keywords</p>
        <p class="stat-value"><?= $total ?></p>
    </div>
    <div class="stat-card">
        <div class="stat-icon teal">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polygon points="12,2 15.09,8.26 22,9.27 17,14.14 18.18,21.02 12,17.77 5.82,21.02 7,14.14 2,9.27 8.91,8.26 12,2"/>
            </svg>
        </div>
        <p class="stat-label">Top 3 Positions</p>
        <p class="stat-value" style="color:var(--teal)"><?= $top3 ?></p>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/>
                <line x1="6" y1="20" x2="6" y2="14"/>
            </svg>
        </div>
        <p class="stat-label">Top 10 Positions</p>
        <p class="stat-value" style="color:var(--orange)"><?= $top10 ?></p>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="23,6 13.5,15.5 8.5,10.5 1,18"/>
                <polyline points="17,6 23,6 23,12"/>
            </svg>
        </div>
        <p class="stat-label">Keywords Improved</p>
        <p class="stat-value" style="color:var(--orange)"><?= $improved ?></p>
    </div>
</div>

<!-- Rank History Chart -->
<?php if ($kwId && !empty($rankHistory)): ?>
<div class="card mb-24">
    <div class="card-header">
        <span class="card-title">
            Ranking History: <span style="color:var(--teal)"><?= sanitize($selectedKw['keyword'] ?? '') ?></span>
        </span>
        <select class="select-sm" onchange="window.location='rankings.php?kw='+this.value" style="width:auto">
            <?php foreach ($keywords as $kw): ?>
            <option value="<?= $kw['id'] ?>" <?= $kw['id'] == $kwId ? 'selected' : '' ?>>
                <?= sanitize($kw['keyword']) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="card-body">
        <div class="chart-container">
            <canvas id="rankHistoryChart"></canvas>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Keywords Table -->
<div class="card">
    <div class="card-header">
        <span class="card-title">All Keywords</span>
        <div style="display:flex;gap:8px;align-items:center">
            <input type="text" id="kwSearch" class="form-input" placeholder="Search keywords..." style="width:200px;padding:6px 12px">
        </div>
    </div>
    <div class="table-wrap">
        <table id="kwTable">
            <thead>
                <tr>
                    <th>Keyword</th>
                    <?php if (!$clientId): ?><th>Client</th><?php endif; ?>
                    <th>Target URL</th>
                    <th>Position</th>
                    <th>Change</th>
                    <th>Updated</th>
                    <th>History</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($keywords as $kw): ?>
                <?php
                    $pos = $kw['position'] !== null ? (float)$kw['position'] : null;
                    $chg = (float)($kw['change_value'] ?? 0);
                    $posClass = $pos === null ? 'pos-lower' : ($pos <= 3 ? 'pos-top3' : ($pos <= 10 ? 'pos-top10' : ($pos <= 20 ? 'pos-top20' : 'pos-lower')));
                ?>
                <tr class="kw-row">
                    <td><strong class="kw-name"><?= sanitize($kw['keyword']) ?></strong></td>
                    <?php if (!$clientId): ?>
                    <td><span class="badge badge-gray"><?= sanitize($kw['client_name'] ?? '') ?></span></td>
                    <?php endif; ?>
                    <td>
                        <?php if ($kw['target_url']): ?>
                        <span class="td-url"><?= sanitize($kw['target_url']) ?></span>
                        <?php else: ?>
                        <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($pos !== null): ?>
                        <span class="position-pill <?= $posClass ?>">#<?= formatPosition($pos) ?></span>
                        <?php else: ?>
                        <span class="text-muted">Not tracked</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="rank-change <?= $chg > 0 ? 'up' : ($chg < 0 ? 'down' : 'flat') ?>">
                            <?php if ($chg > 0): ?>
                                ↑ <?= abs($chg) ?> <small style="font-size:10px;opacity:.7">improved</small>
                            <?php elseif ($chg < 0): ?>
                                ↓ <?= abs($chg) ?> <small style="font-size:10px;opacity:.7">dropped</small>
                            <?php else: ?>
                                – no change
                            <?php endif; ?>
                        </span>
                    </td>
                    <td class="text-muted" style="font-size:12px">
                        <?= $kw['last_updated'] ? date('M j, Y', strtotime($kw['last_updated'])) : '—' ?>
                    </td>
                    <td>
                        <a href="rankings.php?kw=<?= $kw['id'] ?>" class="btn btn-ghost btn-sm">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
                                <polyline points="22,12 18,12 15,21 9,3 6,12 2,12"/>
                            </svg>
                            Chart
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($keywords)): ?>
                <tr><td colspan="7" style="text-align:center;padding:32px;color:var(--gray)">No keywords tracked yet</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Keyword search filter
document.getElementById('kwSearch').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('.kw-row').forEach(row => {
        const name = row.querySelector('.kw-name').textContent.toLowerCase();
        row.style.display = name.includes(q) ? '' : 'none';
    });
});

<?php if ($kwId && !empty($rankHistory)): ?>
// Rank history chart
(function() {
    const ctx = document.getElementById('rankHistoryChart').getContext('2d');
    const opts = getChartDefaults();
    opts.scales.y.reverse = true;
    opts.scales.y.title = { display: true, text: 'Position (lower = better)', color: chartColors.text };
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($histDates) ?>,
            datasets: [{
                label: 'Position',
                data: <?= json_encode($histPos) ?>,
                borderColor: chartColors.teal,
                backgroundColor: chartColors.tealAlpha,
                fill: true,
                tension: 0.4,
                pointRadius: 5,
                pointBackgroundColor: chartColors.teal
            }]
        },
        options: {
            ...opts,
            plugins: { ...opts.plugins, legend: { display: false } }
        }
    });
})();
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
