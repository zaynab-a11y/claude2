<?php
$pageTitle = 'Admin – Keywords';
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

$db = DB::getInstance();
$msg = '';
$err = '';
$clientFilter = isset($_GET['client_id']) ? (int)$_GET['client_id'] : 0;

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $err = 'Invalid request.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'add_keyword') {
            $cid     = (int)($_POST['client_id'] ?? 0);
            $keyword = sanitize(trim($_POST['keyword'] ?? ''));
            $url     = sanitize(trim($_POST['target_url'] ?? ''));
            if (!$cid || !$keyword) {
                $err = 'Client and keyword are required.';
            } else {
                $kwId = $db->insert(
                    "INSERT INTO keywords (client_id, keyword, target_url) VALUES (?, ?, ?)",
                    [$cid, $keyword, $url]
                );
                $msg = 'Keyword added.';
            }
        }

        if ($action === 'add_ranking') {
            $kwId = (int)($_POST['keyword_id'] ?? 0);
            $pos  = (float)($_POST['position'] ?? 0);
            $prev = (float)($_POST['prev_position'] ?? 0);
            $date = $_POST['date'] ?? date('Y-m-d');
            if (!$kwId || !$pos) {
                $err = 'Keyword and position are required.';
            } else {
                $change = $prev > 0 ? round($prev - $pos, 1) : 0;
                $db->insert(
                    "INSERT INTO rankings (keyword_id, position, previous_position, change_value, date) VALUES (?,?,?,?,?)
                     ON DUPLICATE KEY UPDATE position=VALUES(position), previous_position=VALUES(previous_position), change_value=VALUES(change_value)",
                    [$kwId, $pos, $prev ?: null, $change, $date]
                );
                $msg = 'Ranking updated.';
            }
        }

        if ($action === 'delete_keyword') {
            $kwId = (int)($_POST['kw_id'] ?? 0);
            if ($kwId) {
                $db->execute("DELETE FROM keywords WHERE id = ?", [$kwId]);
                $msg = 'Keyword deleted.';
            }
        }

        if ($action === 'bulk_rankings') {
            $bulkData = $_POST['bulk'] ?? '';
            $cid = (int)($_POST['bulk_client'] ?? 0);
            $date = $_POST['bulk_date'] ?? date('Y-m-d');
            if ($bulkData && $cid) {
                $lines = explode("\n", trim($bulkData));
                $added = 0;
                foreach ($lines as $line) {
                    $parts = preg_split('/[\t,]+/', trim($line));
                    if (count($parts) >= 2) {
                        $keyword = trim($parts[0]);
                        $pos = (float)trim($parts[1]);
                        $prev = isset($parts[2]) ? (float)trim($parts[2]) : 0;
                        if ($keyword && $pos > 0) {
                            // Find or create keyword
                            $kw = $db->fetch("SELECT id FROM keywords WHERE client_id = ? AND keyword = ?", [$cid, $keyword]);
                            if (!$kw) {
                                $kwId = $db->insert("INSERT INTO keywords (client_id, keyword) VALUES (?,?)", [$cid, $keyword]);
                            } else {
                                $kwId = $kw['id'];
                            }
                            $change = $prev > 0 ? round($prev - $pos, 1) : 0;
                            $db->insert(
                                "INSERT INTO rankings (keyword_id, position, previous_position, change_value, date) VALUES (?,?,?,?,?)",
                                [$kwId, $pos, $prev ?: null, $change, $date]
                            );
                            $added++;
                        }
                    }
                }
                $msg = "Imported $added rankings.";
            }
        }
    }
}

$allClients = $db->fetchAll("SELECT id, name FROM clients ORDER BY name");

// Get keywords
$kwWhere = $clientFilter ? "WHERE k.client_id = $clientFilter" : "";
$keywords = $db->fetchAll(
    "SELECT k.*, c.name as client_name,
            r.position, r.change_value, r.date as last_updated
     FROM keywords k
     INNER JOIN clients c ON k.client_id = c.id
     LEFT JOIN rankings r ON r.keyword_id = k.id
       AND r.date = (SELECT MAX(r2.date) FROM rankings r2 WHERE r2.keyword_id = k.id)
     $kwWhere ORDER BY c.name, k.keyword"
);
?>

<div style="display:flex;align-items:center;gap:12px;margin-bottom:24px;flex-wrap:wrap">
    <div>
        <label class="form-label-sm">Filter by client</label>
        <select class="select-sm" onchange="window.location='keywords.php?client_id='+this.value" style="width:auto">
            <option value="">All clients</option>
            <?php foreach ($allClients as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $clientFilter == $c['id'] ? 'selected' : '' ?>>
                <?= sanitize($c['name']) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div style="margin-left:auto;display:flex;gap:8px">
        <button class="btn btn-ghost" onclick="openModal('bulkModal')">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                <polyline points="17,8 12,3 7,8"/><line x1="12" y1="3" x2="12" y2="15"/>
            </svg>
            Bulk Import
        </button>
        <button class="btn btn-primary" onclick="openModal('addKwModal')">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
            Add Keyword
        </button>
    </div>
</div>

<?php if ($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error"><?= $err ?></div><?php endif; ?>

<div class="card">
    <div class="card-header">
        <span class="card-title">Keywords (<?= count($keywords) ?>)</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Keyword</th>
                    <th>Client</th>
                    <th>Target URL</th>
                    <th>Position</th>
                    <th>Change</th>
                    <th>Last Updated</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($keywords as $kw): ?>
                <?php
                    $pos = $kw['position'] !== null ? (float)$kw['position'] : null;
                    $chg = (float)($kw['change_value'] ?? 0);
                ?>
                <tr>
                    <td><?= sanitize($kw['keyword']) ?></td>
                    <td><span class="badge badge-gray"><?= sanitize($kw['client_name']) ?></span></td>
                    <td class="td-url"><?= sanitize($kw['target_url'] ?? '—') ?></td>
                    <td>
                        <?php if ($pos !== null): ?>
                        <?php $cls = $pos <= 3 ? 'pos-top3' : ($pos <= 10 ? 'pos-top10' : ($pos <= 20 ? 'pos-top20' : 'pos-lower')); ?>
                        <span class="position-pill <?= $cls ?>">#<?= number_format($pos, 1) ?></span>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td>
                        <span class="rank-change <?= $chg > 0 ? 'up' : ($chg < 0 ? 'down' : 'flat') ?>">
                            <?= $chg > 0 ? '↑ ' . $chg : ($chg < 0 ? '↓ ' . abs($chg) : '–') ?>
                        </span>
                    </td>
                    <td class="text-muted"><?= $kw['last_updated'] ? date('M j, Y', strtotime($kw['last_updated'])) : '—' ?></td>
                    <td>
                        <div style="display:flex;gap:6px">
                            <button class="btn btn-ghost btn-sm" onclick="openRankModal(<?= $kw['id'] ?>, '<?= addslashes(sanitize($kw['keyword'])) ?>', <?= $pos ?? 0 ?>)">
                                Update Rank
                            </button>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Delete keyword and all rankings?')">
                                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                <input type="hidden" name="action" value="delete_keyword">
                                <input type="hidden" name="kw_id" value="<?= $kw['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Del</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($keywords)): ?>
                <tr><td colspan="7" style="text-align:center;padding:32px;color:var(--gray)">No keywords yet</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Keyword Modal -->
<div class="modal-overlay" id="addKwModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Add Keyword</span>
            <button class="modal-close" onclick="closeModal('addKwModal')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="add_keyword">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Client *</label>
                    <select name="client_id" class="form-input" required>
                        <option value="">Select client...</option>
                        <?php foreach ($allClients as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $clientFilter == $c['id'] ? 'selected' : '' ?>>
                            <?= sanitize($c['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Keyword *</label>
                    <input type="text" name="keyword" class="form-input" placeholder="e.g., best seo tools" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Target URL</label>
                    <input type="text" name="target_url" class="form-input" placeholder="https://example.com/page">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeModal('addKwModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Keyword</button>
            </div>
        </form>
    </div>
</div>

<!-- Update Ranking Modal -->
<div class="modal-overlay" id="rankModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Update Ranking: <span id="rankModalKw" style="color:var(--teal)"></span></span>
            <button class="modal-close" onclick="closeModal('rankModal')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="add_ranking">
            <input type="hidden" name="keyword_id" id="rankKwId">
            <div class="modal-body">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                    <div class="form-group">
                        <label class="form-label">Current Position *</label>
                        <input type="number" name="position" id="rankPos" class="form-input" min="1" max="1000" step="0.1" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Previous Position</label>
                        <input type="number" name="prev_position" id="rankPrev" class="form-input" min="1" max="1000" step="0.1">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Date</label>
                    <input type="date" name="date" class="form-input" value="<?= date('Y-m-d') ?>">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeModal('rankModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update</button>
            </div>
        </form>
    </div>
</div>

<!-- Bulk Import Modal -->
<div class="modal-overlay" id="bulkModal">
    <div class="modal" style="max-width:560px">
        <div class="modal-header">
            <span class="modal-title">Bulk Import Rankings</span>
            <button class="modal-close" onclick="closeModal('bulkModal')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="bulk_rankings">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Client *</label>
                    <select name="bulk_client" class="form-input" required>
                        <option value="">Select client...</option>
                        <?php foreach ($allClients as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= sanitize($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Date</label>
                    <input type="date" name="bulk_date" class="form-input" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Rankings Data</label>
                    <div class="alert alert-info" style="margin-bottom:8px;font-size:12px">
                        Format: one per line — <code>keyword, position, previous_position</code><br>
                        Example: <code>best seo tools, 5, 8</code>
                    </div>
                    <textarea name="bulk" class="form-input" style="height:160px;font-family:monospace;font-size:13px"
                              placeholder="best seo tools, 5, 8&#10;buy running shoes, 12, 15&#10;digital marketing agency, 3, 5"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeModal('bulkModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Import</button>
            </div>
        </form>
    </div>
</div>

<script>
function openRankModal(id, keyword, currentPos) {
    document.getElementById('rankKwId').value = id;
    document.getElementById('rankModalKw').textContent = keyword;
    document.getElementById('rankPos').value = '';
    document.getElementById('rankPrev').value = currentPos || '';
    openModal('rankModal');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
