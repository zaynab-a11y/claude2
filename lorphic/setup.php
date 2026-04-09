<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Lorphic SEO – Setup</title>
<style>
body { font-family: -apple-system, sans-serif; background: #0F172A; color: #fff; margin: 0; padding: 40px; }
.box { max-width: 700px; margin: 0 auto; }
h1 { color: #14B8A6; margin-bottom: 8px; }
pre { background: #1E293B; padding: 20px; border-radius: 10px; overflow-x: auto; font-size: 13px; line-height: 1.6; border: 1px solid #334155; }
.ok   { color: #22C55E; }
.fail { color: #EF4444; }
.info { color: #9CA3AF; font-size: 14px; margin-bottom: 8px; }
.step { background: #1E293B; border: 1px solid #334155; border-radius: 10px; padding: 20px; margin-bottom: 16px; }
h3 { color: #14B8A6; margin-bottom: 8px; }
.btn { display: inline-block; background: #14B8A6; color: #fff; padding: 10px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; margin-top: 8px; }
</style>
</head>
<body>
<div class="box">
    <h1>Lorphic SEO Dashboard — Setup</h1>
    <p class="info">Run this page once to check requirements and set up the database.</p>

    <?php
    // Requirements check
    $checks = [
        'PHP 7.4+' => version_compare(PHP_VERSION, '7.4.0', '>='),
        'PDO extension' => extension_loaded('pdo'),
        'PDO MySQL' => extension_loaded('pdo_mysql'),
        'Session support' => function_exists('session_start'),
        'JSON support' => function_exists('json_encode'),
    ];
    ?>

    <div class="step">
        <h3>1. Requirements</h3>
        <?php foreach ($checks as $name => $pass): ?>
        <div style="margin: 4px 0; font-size: 14px">
            <span class="<?= $pass ? 'ok' : 'fail' ?>"><?= $pass ? '✓' : '✗' ?></span> <?= $name ?>
            <?php if ($name === 'PHP 7.4+') echo ' (current: ' . PHP_VERSION . ')'; ?>
        </div>
        <?php endforeach; ?>
    </div>

    <?php
    // Try DB connection
    $dbOk = false;
    $dbMsg = '';
    try {
        $pdo = new PDO('mysql:host=localhost;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $dbOk = true;
        $dbMsg = 'Connected to MySQL successfully.';
    } catch (PDOException $e) {
        $dbMsg = 'Cannot connect: ' . $e->getMessage();
    }
    ?>

    <div class="step">
        <h3>2. Database Connection</h3>
        <p class="<?= $dbOk ? 'ok' : 'fail' ?>" style="font-size:14px"><?= htmlspecialchars($dbMsg) ?></p>

        <?php if ($dbOk && isset($_GET['install'])): ?>
        <?php
            try {
                $schema = file_get_contents(__DIR__ . '/sql/schema.sql');
                $demo   = file_get_contents(__DIR__ . '/sql/demo_data.sql');
                foreach (explode(';', $schema) as $stmt) {
                    $stmt = trim($stmt);
                    if ($stmt) $pdo->exec($stmt);
                }
                foreach (explode(';', $demo) as $stmt) {
                    $stmt = trim($stmt);
                    if ($stmt) $pdo->exec($stmt);
                }
                echo '<p class="ok" style="font-size:14px">✓ Database and demo data installed successfully!</p>';
            } catch (PDOException $e) {
                echo '<p class="fail" style="font-size:14px">Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
            }
        ?>
        <?php elseif ($dbOk): ?>
        <a href="setup.php?install=1" class="btn" onclick="return confirm('This will create the database and insert demo data. Continue?')">
            Install Database + Demo Data
        </a>
        <?php endif; ?>
    </div>

    <div class="step">
        <h3>3. Login Credentials</h3>
        <pre><strong>Admin:</strong>
  Email:    admin@lorphic.com
  Password: password

<strong>Client (Acme Corp):</strong>
  Email:    john@acmecorp.com
  Password: password

<strong>Client (TechStart):</strong>
  Email:    sarah@techstart.io
  Password: password</pre>
        <a href="login.php" class="btn" style="margin-top:12px">Go to Login →</a>
    </div>

    <div class="step">
        <h3>4. Configuration</h3>
        <p class="info">Edit <code>includes/config.php</code> to change:</p>
        <pre>DB_HOST  = 'localhost'   (your MySQL host)
DB_NAME  = 'lorphic_seo' (database name)
DB_USER  = 'root'        (MySQL username)
DB_PASS  = ''            (MySQL password)
APP_URL  = 'http://localhost/lorphic' (your URL)</pre>
    </div>

    <div class="step" style="border-color: rgba(239,68,68,0.3)">
        <h3 style="color:#EF4444">⚠ Security Warning</h3>
        <p style="font-size:13px;color:#9CA3AF">
            Delete or protect <code>setup.php</code> after installation to prevent unauthorized access.
        </p>
        <?php if (file_exists(__DIR__ . '/setup.php')): ?>
        <a href="setup.php?delete=1" onclick="return confirm('Delete setup.php?')" class="btn" style="background:#EF4444;margin-top:8px">Delete setup.php</a>
        <?php endif; ?>
    </div>
</div>
<?php if (isset($_GET['delete'])): unlink(__FILE__); header('Location: login.php'); exit; endif; ?>
</body>
</html>
