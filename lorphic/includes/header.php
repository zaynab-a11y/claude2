<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
requireLogin();
$currentUser = getCurrentUser();
$pageTitle = $pageTitle ?? 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitize($pageTitle) ?> – <?= APP_NAME ?></title>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/main.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="app-layout">

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-logo">
            <div class="logo-mark">L</div>
            <span class="logo-text"><?= APP_NAME ?></span>
        </div>

        <?php if (isAdmin()): ?>
        <div class="client-switcher">
            <label class="form-label-sm">Viewing as client</label>
            <?php
            $db = DB::getInstance();
            $allClients = $db->fetchAll("SELECT id, name FROM clients ORDER BY name");
            $activeClientId = getCurrentClientId();
            ?>
            <select class="select-sm" onchange="switchClient(this.value)">
                <option value="">— All clients —</option>
                <?php foreach ($allClients as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $activeClientId == $c['id'] ? 'selected' : '' ?>>
                    <?= sanitize($c['name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>

        <nav class="sidebar-nav">
            <a href="<?= APP_URL ?>/dashboard.php" class="nav-item <?= ($pageTitle === 'Dashboard') ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                Dashboard
            </a>
            <a href="<?= APP_URL ?>/gsc.php" class="nav-item <?= ($pageTitle === 'GSC Updates') ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22,12 18,12 15,21 9,3 6,12 2,12"/></svg>
                GSC Updates
            </a>
            <a href="<?= APP_URL ?>/rankings.php" class="nav-item <?= ($pageTitle === 'Rankings') ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                Rankings
            </a>
            <a href="<?= APP_URL ?>/activity.php" class="nav-item <?= ($pageTitle === 'Activity') ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14,2 14,8 20,8"/></svg>
                Activity
            </a>
            <a href="<?= APP_URL ?>/reports.php" class="nav-item <?= ($pageTitle === 'Reports') ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12,6 12,12 16,14"/></svg>
                Reports
            </a>

            <?php if (isAdmin()): ?>
            <div class="nav-divider"></div>
            <p class="nav-section-label">Admin</p>
            <a href="<?= APP_URL ?>/admin/index.php" class="nav-item <?= (strpos($pageTitle, 'Admin') !== false) ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                Manage Clients
            </a>
            <a href="<?= APP_URL ?>/admin/keywords.php" class="nav-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                Keywords
            </a>
            <a href="<?= APP_URL ?>/admin/activity.php" class="nav-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                Add Activity
            </a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <div class="user-info">
                <div class="user-avatar"><?= strtoupper(substr($currentUser['name'], 0, 1)) ?></div>
                <div class="user-details">
                    <span class="user-name"><?= sanitize($currentUser['name']) ?></span>
                    <span class="user-role"><?= ucfirst($currentUser['role']) ?></span>
                </div>
            </div>
            <a href="<?= APP_URL ?>/logout.php" class="logout-btn" title="Logout">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16,17 21,12 16,7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            </a>
        </div>
    </aside>

    <!-- Main content -->
    <main class="main-content">
        <div class="topbar">
            <button class="menu-toggle" onclick="toggleSidebar()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            <h1 class="page-title"><?= sanitize($pageTitle) ?></h1>
            <div class="topbar-right">
                <?php if ($currentUser['client_name']): ?>
                <span class="client-badge"><?= sanitize($currentUser['client_name']) ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="page-content">
