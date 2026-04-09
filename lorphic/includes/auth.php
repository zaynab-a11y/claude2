<?php
require_once __DIR__ . '/db.php';

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin(): bool {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/login.php');
        exit;
    }
}

function requireAdmin(): void {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ' . APP_URL . '/dashboard.php');
        exit;
    }
}

function getCurrentUser(): ?array {
    if (!isLoggedIn()) return null;
    $db = DB::getInstance();
    return $db->fetch(
        "SELECT u.*, c.name as client_name, c.website as client_website
         FROM users u
         LEFT JOIN clients c ON u.client_id = c.id
         WHERE u.id = ? AND u.is_active = 1",
        [$_SESSION['user_id']]
    );
}

function getCurrentClientId(): ?int {
    if (!isLoggedIn()) return null;
    if (isAdmin()) {
        return isset($_SESSION['view_client_id']) ? (int)$_SESSION['view_client_id'] : null;
    }
    return isset($_SESSION['client_id']) ? (int)$_SESSION['client_id'] : null;
}

function login(string $email, string $password): array {
    $db = DB::getInstance();
    $user = $db->fetch(
        "SELECT * FROM users WHERE email = ? AND is_active = 1",
        [trim($email)]
    );

    if (!$user) {
        return ['success' => false, 'message' => 'Invalid email or password.'];
    }

    if (!password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'Invalid email or password.'];
    }

    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['name'] = $user['name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['client_id'] = $user['client_id'];

    // Update last login
    $db->execute("UPDATE users SET last_login = NOW() WHERE id = ?", [$user['id']]);

    return ['success' => true, 'role' => $user['role']];
}

function logout(): void {
    $_SESSION = [];
    session_destroy();
    header('Location: ' . APP_URL . '/login.php');
    exit;
}

function hashPassword(string $password): string {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

function sanitize(string $input): string {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
