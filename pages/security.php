<?php
require_once __DIR__ . '/../includes/config.php';
if (!isLoggedIn()) { header('Location: index.php'); exit; }

function generateTOTP($secret) {
    $t = floor(time() / 30);
    $hash = hash_hmac('sha1', pack('J', $t), $secret);
    $offset = ord($hash[19]) & 0xf;
    $code = ((ord($hash[$offset]) & 0x7f) << 24) |
            ((ord($hash[$offset + 1]) & 0xff) << 16) |
            ((ord($hash[$offset + 2]) & 0xff) << 8) |
            (ord($hash[$offset + 3]) & 0xff);
    return str_pad($code % 1000000, 6, '0', STR_PAD_LEFT);
}

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT totp_enabled FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enable_2fa'])) {
    $secret = bin2hex(random_bytes(16));
    $stmt = $pdo->prepare("UPDATE users SET totp_secret = ?, totp_enabled = 1 WHERE id = ?");
    $stmt->execute([$secret, $user_id]);
    header('Location: security.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['disable_2fa'])) {
    $stmt = $pdo->prepare("UPDATE users SET totp_secret = NULL, totp_enabled = 0 WHERE id = ?");
    $stmt->execute([$user_id]);
    header('Location: security.php');
    exit;
}
?>
<!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Security - PAMM</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <div class="nav">
            <a href="dashboard.php">Dashboard</a>
            <a href="investors.php">Investors</a>
            <a href="wallet.php">Wallet</a>
            <a href="invoices.php">Invoices</a>
            <a href="settings.php">Settings</a>
            <a href="security.php" class="active">Security</a>
            <a href="documents.php">Documents</a>
            <a href="messages.php">Messages</a>
            <a href="benchmark.php">Benchmark</a>
            <a href="api.php">API</a>
            <a href="?theme=<?= $theme == 'light' ? 'dark' : 'light' ?>">🌙</a>
            <a href="logout.php">Logout</a>
        </div>
        
        <h2>Security - 2FA Login</h2>
        
        <div class="card">
            <h3>Two-Factor Authentication</h3>
            <?php if ($user['totp_enabled']): ?>
            <p>Status: <strong style="color: var(--success);">Enabled</strong></p>
            <form method="post">
                <input type="hidden" name="disable_2fa" value="1">
                <button type="submit" class="btn btn-danger">Disable 2FA</button>
            </form>
            <?php else: ?>
            <p>Status: <strong>Disabled</strong></p>
            <p>Enable 2FA for extra security. You'll need an authenticator app (Google Auth, Authy).</p>
            <form method="post">
                <input type="hidden" name="enable_2fa" value="1">
                <button type="submit" class="btn btn-primary">Enable 2FA</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>