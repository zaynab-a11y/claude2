<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

if (!isLoggedIn() || !isAdmin()) {
    jsonResponse(['error' => 'Unauthorized'], 403);
}

$input = json_decode(file_get_contents('php://input'), true);
$clientId = isset($input['client_id']) ? (int)$input['client_id'] : null;

if ($clientId) {
    $_SESSION['view_client_id'] = $clientId;
} else {
    unset($_SESSION['view_client_id']);
}

jsonResponse(['success' => true]);
