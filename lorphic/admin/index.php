<?php
$pageTitle = 'Admin – Clients';
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

$db = DB::getInstance();

$msg = '';
$err = '';

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $err = 'Invalid request.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'add_client') {
            $name    = sanitize(trim($_POST['name'] ?? ''));
            $website = sanitize(trim($_POST['website'] ?? ''));
            $email   = sanitize(trim($_POST['contact_email'] ?? ''));
            if (!$name) {
                $err = 'Client name is required.';
            } else {
                $db->insert(
                    "INSERT INTO clients (name, website, contact_email) VALUES (?, ?, ?)",
                    [$name, $website, $email]
                );
                $msg = 'Client "' . $name . '" added successfully.';
            }
        }

        if ($action === 'add_user') {
            $cid    = (int)($_POST['client_id'] ?? 0);
            $uname  = sanitize(trim($_POST['uname'] ?? ''));
            $email  = sanitize(trim($_POST['email'] ?? ''));
            $pass   = $_POST['password'] ?? '';
            $role   = $_POST['role'] ?? 'client';

            if (!$uname || !$email || !$pass) {
                $err = 'Name, email and password are required.';
            } elseif (strlen($pass) < 6) {
                $err = 'Password must be at least 6 characters.';
            } else {
                $existing = $db->fetch("SELECT id FROM users WHERE email = ?", [$email]);
                if ($existing) {
                    $err = 'Email already in use.';
                } else {
                    $db->insert(
                        "INSERT INTO users (client_id, name, email, password, role) VALUES (?, ?, ?, ?, ?)",
                        [$cid ?: null, $uname, $email, hashPassword($pass), $role]
                    );
                    $msg = 'User "' . $uname . '" created successfully.';
                }
            }
        }

        if ($action === 'delete_client') {
            $cid = (int)($_POST['cid'] ?? 0);
            if ($cid) {
                $db->execute("DELETE FROM clients WHERE id = ?", [$cid]);
                $msg = 'Client deleted.';
            }
        }
    }
}

$clients = $db->fetchAll(
    "SELECT c.*, COUNT(DISTINCT u.id) as user_count,
            COUNT(DISTINCT k.id) as keyword_count
     FROM clients c
     LEFT JOIN users u ON u.client_id = c.id
     LEFT JOIN keywords k ON k.client_id = c.id
     GROUP BY c.id ORDER BY c.created_at DESC"
);

$users = $db->fetchAll(
    "SELECT u.*, c.name as client_name FROM users u
     LEFT JOIN clients c ON u.client_id = c.id
     ORDER BY u.created_at DESC"
);

$allClients = $db->fetchAll("SELECT id, name FROM clients ORDER BY name");

// Stats
$totalClients  = count($clients);
$totalUsers    = count($users);
$totalKeywords = (int)$db->fetch("SELECT COUNT(*) as n FROM keywords")['n'];
$totalActivities = (int)$db->fetch("SELECT COUNT(*) as n FROM activities")['n'];
?>

<!-- Stats Row -->
<div class="admin-grid">
    <div class="admin-card">
        <div class="admin-card-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                <circle cx="9" cy="7" r="4"/>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
            </svg>
        </div>
        <div>
            <div class="admin-card-num"><?= $totalClients ?></div>
            <div class="admin-card-label">Total Clients</div>
        </div>
    </div>
    <div class="admin-card">
        <div class="admin-card-icon" style="background:rgba(249,115,22,.1);color:var(--orange)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                <circle cx="12" cy="7" r="4"/>
            </svg>
        </div>
        <div>
            <div class="admin-card-num"><?= $totalUsers ?></div>
            <div class="admin-card-label">Total Users</div>
        </div>
    </div>
    <div class="admin-card">
        <div class="admin-card-icon" style="background:rgba(139,92,246,.1);color:var(--purple)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
        </div>
        <div>
            <div class="admin-card-num"><?= $totalKeywords ?></div>
            <div class="admin-card-label">Keywords Tracked</div>
        </div>
    </div>
    <div class="admin-card">
        <div class="admin-card-icon" style="background:rgba(59,130,246,.1);color:var(--blue)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <polyline points="14,2 14,8 20,8"/>
            </svg>
        </div>
        <div>
            <div class="admin-card-num"><?= $totalActivities ?></div>
            <div class="admin-card-label">Activities Logged</div>
        </div>
    </div>
</div>

<?php if ($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error"><?= $err ?></div><?php endif; ?>

<!-- Tab Bar -->
<div class="tab-bar mb-24">
    <button class="tab-btn active" data-tab-btn="admin" data-tab="clients" onclick="switchTab('admin','clients')">Clients</button>
    <button class="tab-btn" data-tab-btn="admin" data-tab="users" onclick="switchTab('admin','users')">Users</button>
</div>

<!-- Clients Tab -->
<div id="admin-clients" data-tab-group="admin" style="display:block">
    <div style="display:flex;justify-content:flex-end;margin-bottom:16px">
        <button class="btn btn-primary" onclick="openModal('addClientModal')">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
            Add Client
        </button>
    </div>
    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Client Name</th>
                        <th>Website</th>
                        <th>Contact</th>
                        <th>Users</th>
                        <th>Keywords</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clients as $c): ?>
                    <tr>
                        <td><strong><?= sanitize($c['name']) ?></strong></td>
                        <td><span class="text-teal"><?= sanitize($c['website'] ?? '—') ?></span></td>
                        <td class="text-muted"><?= sanitize($c['contact_email'] ?? '—') ?></td>
                        <td><span class="badge badge-gray"><?= $c['user_count'] ?></span></td>
                        <td><span class="badge badge-teal"><?= $c['keyword_count'] ?></span></td>
                        <td class="text-muted"><?= date('M j, Y', strtotime($c['created_at'])) ?></td>
                        <td>
                            <div style="display:flex;gap:6px">
                                <a href="../dashboard.php?client_id=<?= $c['id'] ?>" class="btn btn-ghost btn-sm">View</a>
                                <a href="keywords.php?client_id=<?= $c['id'] ?>" class="btn btn-ghost btn-sm">Keywords</a>
                                <form method="POST" style="display:inline" onsubmit="return confirm('Delete this client and ALL their data?')">
                                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                    <input type="hidden" name="action" value="delete_client">
                                    <input type="hidden" name="cid" value="<?= $c['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($clients)): ?>
                    <tr><td colspan="7" style="text-align:center;padding:32px;color:var(--gray)">No clients yet</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Users Tab -->
<div id="admin-users" data-tab-group="admin" style="display:none">
    <div style="display:flex;justify-content:flex-end;margin-bottom:16px">
        <button class="btn btn-primary" onclick="openModal('addUserModal')">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
            Add User
        </button>
    </div>
    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Client</th>
                        <th>Last Login</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:8px">
                                <div style="width:28px;height:28px;border-radius:50%;background:linear-gradient(135deg,var(--teal),var(--teal-dark));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:12px;flex-shrink:0">
                                    <?= strtoupper(substr($u['name'], 0, 1)) ?>
                                </div>
                                <?= sanitize($u['name']) ?>
                            </div>
                        </td>
                        <td class="text-muted"><?= sanitize($u['email']) ?></td>
                        <td>
                            <span class="badge <?= $u['role'] === 'admin' ? 'badge-orange' : 'badge-teal' ?>">
                                <?= ucfirst($u['role']) ?>
                            </span>
                        </td>
                        <td><?= sanitize($u['client_name'] ?? '—') ?></td>
                        <td class="text-muted">
                            <?= $u['last_login'] ? timeAgo($u['last_login']) : 'Never' ?>
                        </td>
                        <td>
                            <span class="badge <?= $u['is_active'] ? 'badge-success' : 'badge-danger' ?>">
                                <?= $u['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Client Modal -->
<div class="modal-overlay" id="addClientModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Add New Client</span>
            <button class="modal-close" onclick="closeModal('addClientModal')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="add_client">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Company Name *</label>
                    <input type="text" name="name" class="form-input" placeholder="Acme Corporation" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Website</label>
                    <input type="text" name="website" class="form-input" placeholder="example.com">
                </div>
                <div class="form-group">
                    <label class="form-label">Contact Email</label>
                    <input type="email" name="contact_email" class="form-input" placeholder="contact@example.com">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeModal('addClientModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Client</button>
            </div>
        </form>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal-overlay" id="addUserModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Add New User</span>
            <button class="modal-close" onclick="closeModal('addUserModal')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="add_user">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="uname" class="form-input" placeholder="John Doe" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-input" placeholder="john@example.com" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Password *</label>
                    <input type="password" name="password" class="form-input" placeholder="Min 6 characters" required>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                    <div class="form-group">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-input">
                            <option value="client">Client</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Assign to Client</label>
                        <select name="client_id" class="form-input">
                            <option value="">None (Admin)</option>
                            <?php foreach ($allClients as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= sanitize($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeModal('addUserModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Create User</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
