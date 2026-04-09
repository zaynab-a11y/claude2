<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Already logged in
if (isLoggedIn()) {
    redirect(APP_URL . '/dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$email || !$password) {
            $error = 'Please enter your email and password.';
        } else {
            $result = login($email, $password);
            if ($result['success']) {
                redirect(APP_URL . '/dashboard.php');
            } else {
                $error = $result['message'];
            }
        }
    }
}

$csrf = csrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login – <?= APP_NAME ?></title>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/main.css">
</head>
<body>
<div class="login-page">
    <div class="login-bg-glow"></div>

    <div class="login-card">
        <div class="login-logo">
            <div class="logo-mark">L</div>
            <span class="logo-text"><?= APP_NAME ?></span>
        </div>

        <h1 class="login-heading">Welcome back</h1>
        <p class="login-subheading">Sign in to your SEO dashboard</p>

        <?php if ($error): ?>
        <div class="alert alert-error"><?= sanitize($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="alert alert-success"><?= sanitize($success) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

            <div class="form-group">
                <label class="form-label">Email address</label>
                <div class="input-group">
                    <span class="input-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                            <polyline points="22,6 12,13 2,6"/>
                        </svg>
                    </span>
                    <input
                        type="email"
                        name="email"
                        class="form-input with-icon"
                        placeholder="you@example.com"
                        value="<?= sanitize($_POST['email'] ?? '') ?>"
                        required
                        autocomplete="email"
                    >
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                    </span>
                    <input
                        type="password"
                        name="password"
                        class="form-input with-icon"
                        placeholder="••••••••"
                        required
                        autocomplete="current-password"
                    >
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="margin-top: 8px;">
                Sign In
            </button>
        </form>

        <div class="login-footer" style="margin-top: 28px; padding-top: 20px; border-top: 1px solid var(--border);">
            <p style="font-size: 12px; color: var(--gray-dark);">
                Demo credentials:<br>
                Admin: <strong style="color:var(--teal)">admin@lorphic.com</strong> / <strong style="color:var(--teal)">password</strong><br>
                Client: <strong style="color:var(--teal)">john@acmecorp.com</strong> / <strong style="color:var(--teal)">password</strong>
            </p>
        </div>
    </div>
</div>
</body>
</html>
