<?php
$pageTitle = 'Reports';
require_once __DIR__ . '/includes/header.php';

$clientId = getCurrentClientId();
$db = DB::getInstance();

// Get reports
if ($clientId) {
    $reports = $db->fetchAll(
        "SELECT r.*, u.name as created_by_name
         FROM reports r LEFT JOIN users u ON r.created_by = u.id
         WHERE r.client_id = ? ORDER BY r.report_year DESC, r.report_month DESC",
        [$clientId]
    );
} else {
    $reports = $db->fetchAll(
        "SELECT r.*, u.name as created_by_name, c.name as client_name
         FROM reports r
         LEFT JOIN users u ON r.created_by = u.id
         LEFT JOIN clients c ON r.client_id = c.id
         ORDER BY r.created_at DESC"
    );
}

// GSC summary for report preview
$gscSummary = null;
if ($clientId) {
    $gscSummary = $db->fetch(
        "SELECT SUM(clicks) as clicks, SUM(impressions) as impressions,
                AVG(ctr) as ctr, AVG(avg_position) as avg_pos
         FROM gsc_data WHERE client_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)",
        [$clientId]
    );
    $rankSummary = $db->fetch(
        "SELECT COUNT(DISTINCT k.id) as total,
                SUM(CASE WHEN r.position <= 3 THEN 1 ELSE 0 END) as top3,
                SUM(CASE WHEN r.position <= 10 THEN 1 ELSE 0 END) as top10
         FROM keywords k
         LEFT JOIN rankings r ON r.keyword_id = k.id
           AND r.date = (SELECT MAX(r2.date) FROM rankings r2 WHERE r2.keyword_id = k.id)
         WHERE k.client_id = ?",
        [$clientId]
    );
    $activityCount = (int)$db->fetch(
        "SELECT COUNT(*) as cnt FROM activities WHERE client_id = ?
         AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)",
        [$clientId]
    )['cnt'];
}
?>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px">
    <div>
        <h2 style="font-size:16px;margin-bottom:4px">Monthly SEO Reports</h2>
        <p style="color:var(--gray);font-size:13px">Download and view SEO performance reports</p>
    </div>
    <?php if (isAdmin()): ?>
    <button class="btn btn-primary" onclick="openModal('generateModal')">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
            <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Generate Report
    </button>
    <?php endif; ?>
</div>

<!-- Current Month Preview -->
<?php if ($clientId && $gscSummary): ?>
<div class="card mb-24" style="border-color: rgba(20,184,166,0.3);">
    <div class="card-header" style="background: rgba(20,184,166,0.05)">
        <span class="card-title">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px;margin-right:6px;display:inline">
                <circle cx="12" cy="12" r="10"/><polyline points="12,6 12,12 16,14"/>
            </svg>
            <?= date('F Y') ?> — Current Month Summary
        </span>
        <span class="badge badge-teal">Live</span>
    </div>
    <div class="card-body">
        <div class="grid-3" style="gap:20px">
            <div>
                <p style="font-size:11px;color:var(--gray);text-transform:uppercase;letter-spacing:.6px;margin-bottom:8px">GSC Performance</p>
                <div style="display:flex;flex-direction:column;gap:8px">
                    <div style="display:flex;justify-content:space-between;font-size:13px">
                        <span style="color:var(--gray)">Clicks</span>
                        <strong><?= formatNumber((int)($gscSummary['clicks'] ?? 0)) ?></strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:13px">
                        <span style="color:var(--gray)">Impressions</span>
                        <strong><?= formatNumber((int)($gscSummary['impressions'] ?? 0)) ?></strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:13px">
                        <span style="color:var(--gray)">Avg CTR</span>
                        <strong><?= formatCtr((float)($gscSummary['ctr'] ?? 0)) ?></strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:13px">
                        <span style="color:var(--gray)">Avg Position</span>
                        <strong><?= formatPosition((float)($gscSummary['avg_pos'] ?? 0)) ?></strong>
                    </div>
                </div>
            </div>
            <div>
                <p style="font-size:11px;color:var(--gray);text-transform:uppercase;letter-spacing:.6px;margin-bottom:8px">Keyword Rankings</p>
                <div style="display:flex;flex-direction:column;gap:8px">
                    <div style="display:flex;justify-content:space-between;font-size:13px">
                        <span style="color:var(--gray)">Total Keywords</span>
                        <strong><?= (int)($rankSummary['total'] ?? 0) ?></strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:13px">
                        <span style="color:var(--gray)">Top 3</span>
                        <strong style="color:var(--teal)"><?= (int)($rankSummary['top3'] ?? 0) ?></strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:13px">
                        <span style="color:var(--gray)">Top 10</span>
                        <strong style="color:var(--orange)"><?= (int)($rankSummary['top10'] ?? 0) ?></strong>
                    </div>
                </div>
            </div>
            <div>
                <p style="font-size:11px;color:var(--gray);text-transform:uppercase;letter-spacing:.6px;margin-bottom:8px">SEO Work Done</p>
                <div style="display:flex;flex-direction:column;gap:8px">
                    <div style="display:flex;justify-content:space-between;font-size:13px">
                        <span style="color:var(--gray)">Activities (30d)</span>
                        <strong style="color:var(--orange)"><?= $activityCount ?></strong>
                    </div>
                </div>
                <div style="margin-top:16px">
                    <button onclick="window.print()" class="btn btn-ghost btn-sm" style="width:100%;justify-content:center">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
                            <polyline points="6,9 6,2 18,2 18,9"/><path d="M6,18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                            <rect x="6" y="14" width="12" height="8"/>
                        </svg>
                        Print Summary
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Reports Grid -->
<?php if (empty($reports)): ?>
<div class="card">
    <div class="empty-state" style="padding:60px">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
            <polyline points="14,2 14,8 20,8"/>
        </svg>
        <h3>No reports yet</h3>
        <p>Monthly reports will appear here once generated.</p>
        <?php if (isAdmin()): ?>
        <button class="btn btn-primary" onclick="openModal('generateModal')" style="margin-top:16px">Generate First Report</button>
        <?php endif; ?>
    </div>
</div>
<?php else: ?>
<div class="reports-grid">
    <?php foreach ($reports as $report): ?>
    <div class="report-card">
        <div class="report-card-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <polyline points="14,2 14,8 20,8"/>
                <line x1="16" y1="13" x2="8" y2="13"/>
                <line x1="16" y1="17" x2="8" y2="17"/>
                <polyline points="10,9 9,9 8,9"/>
            </svg>
        </div>
        <div>
            <div class="report-card-title"><?= sanitize($report['title']) ?></div>
            <div class="report-card-meta">
                <?php if ($report['report_month'] && $report['report_year']): ?>
                    <?= getMonthName($report['report_month']) ?> <?= $report['report_year'] ?>
                <?php endif; ?>
                <?php if (!$clientId && ($report['client_name'] ?? '')): ?>
                    · <?= sanitize($report['client_name']) ?>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($report['summary']): ?>
        <p style="font-size:12px;color:var(--gray);line-height:1.5"><?= sanitize(substr($report['summary'], 0, 120)) ?>...</p>
        <?php endif; ?>
        <div class="report-card-actions">
            <?php if ($report['file_path'] && file_exists($report['file_path'])): ?>
            <a href="<?= APP_URL ?>/api/download_report.php?id=<?= $report['id'] ?>" class="btn btn-primary btn-sm">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="7,10 12,15 17,10"/><line x1="12" y1="15" x2="12" y2="3"/>
                </svg>
                Download PDF
            </a>
            <?php endif; ?>
            <button onclick="showReportDetails(<?= htmlspecialchars(json_encode($report), ENT_QUOTES) ?>)" class="btn btn-ghost btn-sm">View</button>
            <?php if (isAdmin()): ?>
            <a href="admin/reports.php?delete=<?= $report['id'] ?>" class="btn btn-danger btn-sm"
               onclick="return confirm('Delete this report?')">Del</a>
            <?php endif; ?>
        </div>
        <div style="font-size:11px;color:var(--gray-dark)">
            Generated <?= timeAgo($report['created_at']) ?>
            <?php if ($report['created_by_name']): ?>by <?= sanitize($report['created_by_name']) ?><?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Generate Report Modal -->
<?php if (isAdmin()): ?>
<div class="modal-overlay" id="generateModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Generate Report</span>
            <button class="modal-close" onclick="closeModal('generateModal')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <form method="POST" action="api/generate_report.php">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Client</label>
                    <?php
                    $allClients = $db->fetchAll("SELECT id, name FROM clients ORDER BY name");
                    ?>
                    <select name="client_id" class="form-input" required>
                        <option value="">Select client...</option>
                        <?php foreach ($allClients as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= ($clientId == $c['id']) ? 'selected' : '' ?>>
                            <?= sanitize($c['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Report Title</label>
                    <input type="text" name="title" class="form-input"
                           placeholder="e.g., March 2025 SEO Report"
                           value="<?= sanitize(date('F Y')) ?> SEO Performance Report">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                    <div class="form-group">
                        <label class="form-label">Month</label>
                        <select name="month" class="form-input">
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?= $m ?>" <?= $m == date('n') ? 'selected' : '' ?>>
                                <?= getMonthName($m) ?>
                            </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Year</label>
                        <select name="year" class="form-input">
                            <?php for ($y = date('Y'); $y >= date('Y') - 2; $y--): ?>
                            <option value="<?= $y ?>" <?= $y == date('Y') ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Summary / Notes</label>
                    <textarea name="summary" class="form-input" placeholder="Key highlights and notes for this month's report..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeModal('generateModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Generate Report</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Report Detail Modal -->
<div class="modal-overlay" id="reportDetailModal">
    <div class="modal" style="max-width:600px">
        <div class="modal-header">
            <span class="modal-title" id="reportDetailTitle">Report Details</span>
            <button class="modal-close" onclick="closeModal('reportDetailModal')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body" id="reportDetailBody"></div>
    </div>
</div>

<script>
function showReportDetails(report) {
    document.getElementById('reportDetailTitle').textContent = report.title;
    document.getElementById('reportDetailBody').innerHTML = `
        <div style="display:flex;flex-direction:column;gap:12px">
            <div style="display:flex;justify-content:space-between;font-size:13px">
                <span style="color:var(--gray)">Period</span>
                <strong>${report.report_month ? monthName(report.report_month) + ' ' + report.report_year : '—'}</strong>
            </div>
            ${report.summary ? `
            <div>
                <p style="font-size:12px;color:var(--gray);margin-bottom:6px">Summary</p>
                <p style="font-size:13px;line-height:1.6;color:var(--white)">${report.summary.replace(/\n/g,'<br>')}</p>
            </div>` : ''}
            <div style="display:flex;justify-content:space-between;font-size:13px">
                <span style="color:var(--gray)">Generated</span>
                <span>${report.created_at}</span>
            </div>
        </div>
    `;
    openModal('reportDetailModal');
}

function monthName(m) {
    const months = ['','January','February','March','April','May','June','July','August','September','October','November','December'];
    return months[parseInt(m)] || '';
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
