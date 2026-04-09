<?php
$pageTitle = 'Activity';
require_once __DIR__ . '/includes/header.php';

$clientId = getCurrentClientId();
$db = DB::getInstance();

$typeFilter = $_GET['type'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

// Build query
$where = [];
$params = [];

if ($clientId) {
    $where[] = 'a.client_id = ?';
    $params[] = $clientId;
}
if ($typeFilter && in_array($typeFilter, ['backlink', 'technical', 'content', 'report', 'other'])) {
    $where[] = 'a.type = ?';
    $params[] = $typeFilter;
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total = (int)$db->fetch(
    "SELECT COUNT(*) as cnt FROM activities a $whereSQL",
    $params
)['cnt'];

$activities = $db->fetchAll(
    "SELECT a.*, c.name as client_name, u.name as author_name
     FROM activities a
     LEFT JOIN clients c ON a.client_id = c.id
     LEFT JOIN users u ON a.created_by = u.id
     $whereSQL
     ORDER BY a.created_at DESC
     LIMIT $perPage OFFSET $offset",
    $params
);

$totalPages = ceil($total / $perPage);

// Summary by type
$typeCounts = $db->fetchAll(
    "SELECT type, COUNT(*) as cnt FROM activities a " .
    ($clientId ? "WHERE client_id = ?" : "") .
    " GROUP BY type",
    $clientId ? [$clientId] : []
);
$typeMap = array_column($typeCounts, 'cnt', 'type');
?>

<!-- Filters -->
<div class="filter-bar mb-24">
    <a href="activity.php" class="btn btn-sm <?= !$typeFilter ? 'btn-primary' : 'btn-ghost' ?>">All</a>
    <a href="activity.php?type=backlink" class="btn btn-sm <?= $typeFilter === 'backlink' ? 'btn-primary' : 'btn-ghost' ?>">
        Backlinks <?php if ($typeMap['backlink'] ?? 0): ?><span class="badge badge-teal" style="margin-left:4px"><?= $typeMap['backlink'] ?></span><?php endif; ?>
    </a>
    <a href="activity.php?type=technical" class="btn btn-sm <?= $typeFilter === 'technical' ? 'btn-primary' : 'btn-ghost' ?>">
        Technical <?php if ($typeMap['technical'] ?? 0): ?><span class="badge badge-orange" style="margin-left:4px"><?= $typeMap['technical'] ?></span><?php endif; ?>
    </a>
    <a href="activity.php?type=content" class="btn btn-sm <?= $typeFilter === 'content' ? 'btn-primary' : 'btn-ghost' ?>">
        Content <?php if ($typeMap['content'] ?? 0): ?><span class="badge badge-purple" style="margin-left:4px"><?= $typeMap['content'] ?></span><?php endif; ?>
    </a>
    <a href="activity.php?type=report" class="btn btn-sm <?= $typeFilter === 'report' ? 'btn-primary' : 'btn-ghost' ?>">
        Reports
    </a>
    <?php if (isAdmin()): ?>
    <a href="admin/activity.php" class="btn btn-orange btn-sm" style="margin-left:auto">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
            <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Add Activity
    </a>
    <?php endif; ?>
</div>

<!-- Stats row -->
<div class="stats-grid mb-24">
    <div class="stat-card">
        <div class="stat-icon teal">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/>
                <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>
            </svg>
        </div>
        <p class="stat-label">Backlinks</p>
        <p class="stat-value"><?= (int)($typeMap['backlink'] ?? 0) ?></p>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="3"/>
                <path d="M19.07 4.93a10 10 0 0 1 0 14.14M4.93 4.93a10 10 0 0 0 0 14.14"/>
            </svg>
        </div>
        <p class="stat-label">Technical Fixes</p>
        <p class="stat-value"><?= (int)($typeMap['technical'] ?? 0) ?></p>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <polyline points="14,2 14,8 20,8"/>
            </svg>
        </div>
        <p class="stat-label">Content Updates</p>
        <p class="stat-value"><?= (int)($typeMap['content'] ?? 0) ?></p>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <polyline points="14,2 14,8 20,8"/>
                <line x1="16" y1="13" x2="8" y2="13"/>
                <line x1="16" y1="17" x2="8" y2="17"/>
            </svg>
        </div>
        <p class="stat-label">Total Activities</p>
        <p class="stat-value"><?= $total ?></p>
    </div>
</div>

<!-- Activity Feed -->
<div class="card">
    <div class="card-header">
        <span class="card-title">SEO Work Log</span>
        <span class="badge badge-gray"><?= $total ?> entries</span>
    </div>
    <div class="card-body" style="padding: 8px 20px">
        <?php if (empty($activities)): ?>
        <div class="empty-state">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
            </svg>
            <h3>No activities yet</h3>
            <p>SEO work will be logged here as it's completed.</p>
        </div>
        <?php endif; ?>

        <div class="activity-feed">
            <?php foreach ($activities as $act): ?>
            <?php $color = getActivityColor($act['type']); ?>
            <div class="activity-item">
                <div class="activity-icon-wrap" style="background:<?= $color ?>22; color:<?= $color ?>; width:40px; height:40px;">
                    <?= getActivityIcon($act['type']) ?>
                </div>
                <div class="activity-body">
                    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;">
                        <div>
                            <div class="activity-title"><?= sanitize($act['title']) ?></div>
                            <?php if ($act['description']): ?>
                            <div class="activity-desc" style="margin-top:4px"><?= nl2br(sanitize($act['description'])) ?></div>
                            <?php endif; ?>
                        </div>
                        <?php if (isAdmin()): ?>
                        <a href="admin/activity.php?delete=<?= $act['id'] ?>" class="btn btn-danger btn-sm"
                           onclick="return confirm('Delete this activity?')" style="flex-shrink:0">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13">
                                <polyline points="3,6 5,6 21,6"/><path d="M19,6l-1,14H6L5,6"/>
                                <path d="M10,11v6M14,11v6M9,6V4h6v2"/>
                            </svg>
                        </a>
                        <?php endif; ?>
                    </div>
                    <div class="activity-meta">
                        <span class="badge" style="background:<?= $color ?>18;color:<?= $color ?>;font-size:10px">
                            <?= ucfirst($act['type']) ?>
                        </span>
                        <?php if (!$clientId && $act['client_name']): ?>
                        <span class="badge badge-gray" style="font-size:10px"><?= sanitize($act['client_name']) ?></span>
                        <?php endif; ?>
                        <span class="activity-time">
                            <?= date('M j, Y \a\t g:i A', strtotime($act['created_at'])) ?>
                            (<?= timeAgo($act['created_at']) ?>)
                        </span>
                        <?php if ($act['author_name']): ?>
                        <span class="text-muted" style="font-size:11px">by <?= sanitize($act['author_name']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div style="padding:16px 20px;border-top:1px solid var(--border);display:flex;align-items:center;justify-content:space-between">
        <span style="font-size:13px;color:var(--gray)">
            Showing <?= ($offset + 1) ?>–<?= min($offset + $perPage, $total) ?> of <?= $total ?>
        </span>
        <div style="display:flex;gap:6px">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?page=<?= $i ?><?= $typeFilter ? '&type=' . $typeFilter : '' ?>"
               class="btn btn-sm <?= $i === $page ? 'btn-primary' : 'btn-ghost' ?>">
                <?= $i ?>
            </a>
            <?php endfor; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
