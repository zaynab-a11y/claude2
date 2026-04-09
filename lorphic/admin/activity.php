<?php
$pageTitle = 'Admin – Add Activity';
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

$db = DB::getInstance();
$msg = '';
$err = '';

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $db->execute("DELETE FROM activities WHERE id = ?", [$id]);
    redirect(APP_URL . '/activity.php');
}

// Handle form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $err = 'Invalid request.';
    } else {
        $cid   = (int)($_POST['client_id'] ?? 0);
        $type  = $_POST['type'] ?? 'other';
        $title = sanitize(trim($_POST['title'] ?? ''));
        $desc  = sanitize(trim($_POST['description'] ?? ''));

        if (!$cid || !$title) {
            $err = 'Client and title are required.';
        } elseif (!in_array($type, ['backlink', 'technical', 'content', 'report', 'other'])) {
            $err = 'Invalid activity type.';
        } else {
            $db->insert(
                "INSERT INTO activities (client_id, type, title, description, created_by) VALUES (?,?,?,?,?)",
                [$cid, $type, $title, $desc, $_SESSION['user_id']]
            );
            $msg = 'Activity logged successfully.';
        }
    }
}

$allClients = $db->fetchAll("SELECT id, name FROM clients ORDER BY name");
$preClient = (int)($_GET['client_id'] ?? getCurrentClientId() ?? 0);

// Recent activities
$recent = $db->fetchAll(
    "SELECT a.*, c.name as client_name, u.name as author_name
     FROM activities a
     LEFT JOIN clients c ON a.client_id = c.id
     LEFT JOIN users u ON a.created_by = u.id
     ORDER BY a.created_at DESC LIMIT 20"
);
?>

<div class="grid-2" style="gap:24px">
    <!-- Add Form -->
    <div>
        <?php if ($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
        <?php if ($err): ?><div class="alert alert-error"><?= $err ?></div><?php endif; ?>

        <div class="card">
            <div class="card-header">
                <span class="card-title">Log SEO Activity</span>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

                    <div class="form-group">
                        <label class="form-label">Client *</label>
                        <select name="client_id" class="form-input" required>
                            <option value="">Select client...</option>
                            <?php foreach ($allClients as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= $preClient == $c['id'] ? 'selected' : '' ?>>
                                <?= sanitize($c['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Activity Type *</label>
                        <select name="type" class="form-input">
                            <option value="backlink">🔗 Backlink</option>
                            <option value="technical">⚙️ Technical Fix</option>
                            <option value="content">📝 Content Update</option>
                            <option value="report">📊 Report</option>
                            <option value="other">📌 Other</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Title *</label>
                        <input type="text" name="title" class="form-input"
                               placeholder="e.g., High-DA Backlink Acquired from TechBlog.com"
                               required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-input"
                                  placeholder="Detailed description of the work done, results achieved, URLs, metrics..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                            <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                        </svg>
                        Log Activity
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Recent Activities -->
    <div>
        <div class="card">
            <div class="card-header">
                <span class="card-title">Recent Activities</span>
                <span class="badge badge-gray"><?= count($recent) ?></span>
            </div>
            <div class="card-body" style="padding:8px 16px">
                <div class="activity-feed">
                    <?php foreach ($recent as $act): ?>
                    <?php $color = getActivityColor($act['type']); ?>
                    <div class="activity-item">
                        <div class="activity-icon-wrap" style="background:<?= $color ?>22;color:<?= $color ?>;width:32px;height:32px">
                            <?= getActivityIcon($act['type']) ?>
                        </div>
                        <div class="activity-body">
                            <div class="activity-title" style="font-size:13px"><?= sanitize($act['title']) ?></div>
                            <div class="activity-meta" style="margin-top:3px">
                                <span class="badge" style="background:<?= $color ?>18;color:<?= $color ?>;font-size:10px"><?= ucfirst($act['type']) ?></span>
                                <span class="badge badge-gray" style="font-size:10px"><?= sanitize($act['client_name'] ?? '') ?></span>
                                <span class="activity-time"><?= timeAgo($act['created_at']) ?></span>
                            </div>
                        </div>
                        <a href="activity.php?delete=<?= $act['id'] ?>" class="btn btn-danger btn-sm"
                           onclick="return confirm('Delete?')" style="align-self:center">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13">
                                <polyline points="3,6 5,6 21,6"/>
                                <path d="M19,6l-1,14H6L5,6"/>
                            </svg>
                        </a>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($recent)): ?>
                    <p class="text-muted" style="text-align:center;padding:32px">No activities yet</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
