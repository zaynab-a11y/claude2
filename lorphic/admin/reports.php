<?php
$pageTitle = 'Admin – Reports';
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

$db = DB::getInstance();

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $db->execute("DELETE FROM reports WHERE id = ?", [$id]);
    redirect(APP_URL . '/reports.php');
}

redirect(APP_URL . '/reports.php');
