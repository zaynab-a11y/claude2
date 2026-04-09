<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? '')) {
    redirect(APP_URL . '/reports.php');
}

$db = DB::getInstance();
$clientId = (int)($_POST['client_id'] ?? 0);
$title    = sanitize(trim($_POST['title'] ?? ''));
$month    = (int)($_POST['month'] ?? date('n'));
$year     = (int)($_POST['year'] ?? date('Y'));
$summary  = sanitize(trim($_POST['summary'] ?? ''));

if (!$clientId || !$title) {
    redirect(APP_URL . '/reports.php');
}

// Create report entry
$db->insert(
    "INSERT INTO reports (client_id, title, report_month, report_year, summary, created_by) VALUES (?,?,?,?,?,?)",
    [$clientId, $title, $month, $year, $summary, $_SESSION['user_id']]
);

redirect(APP_URL . '/reports.php');
