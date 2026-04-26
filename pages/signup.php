<?php
require_once __DIR__ . '/../includes/config.php';
if (!isLoggedIn()) { header('Location: index.php'); exit; }

$allow_signup = getSetting($pdo, 'allow_investor_signup') ?: '0';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_signup'])) {
    updateSetting($pdo, 'allow_investor_signup', $allow_signup === '1' ? '0' : '1');
    header('Location: signup.php');
    exit;
}

if ($allow_signup === '1' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'investor')");
    $stmt->execute([$username, $password]);
    
    $stmt = $pdo->prepare("INSERT INTO investor_allocations (investor_name, starting_capital) VALUES (?, 0)");
    $stmt->execute([$username]);
    
    header('Location: index.php?registered=1');
    exit;
}
?>
<!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - PAMM</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <?php if ($_SESSION['role'] === 'admin'): ?>
        <div class="card" style="margin-bottom: 20px;">
            <h3>Investor Self-Signup</h3>
            <p>Status: <strong><?= $allow_signup === '1' ? 'Enabled' : 'Disabled' ?></strong></p>
            <form method="post">
                <input type="hidden" name="toggle_signup" value="1">
                <button type="submit" class="btn <?= $allow_signup === '1' ? 'btn-danger' : 'btn-primary' ?>">
                    <?= $allow_signup === '1' ? 'Disable Signup' : 'Enable Signup' ?>
                </button>
            </form>
        </div>
        <?php endif; ?>
        
        <?php if ($allow_signup === '1'): ?>
        <div class="login-container">
            <h1>Investor Sign Up</h1>
            <?php if (isset($error)): ?><p class="error"><?= $error ?></p><?php endif; ?>
            <form method="post">
                <input type="hidden" name="register" value="1">
                <input type="text" name="username" placeholder="Username" required>
                <input type="password" name="password" placeholder="Password" required>
                <button type="submit">Register</button>
            </form>
        </div>
        <?php else: ?>
        <div class="card">
            <p>Signup is currently disabled. Please contact the administrator.</p>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>