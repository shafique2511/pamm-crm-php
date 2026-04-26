<?php
session_name('PAMM_SESSION');
session_start([
    'cookie_lifetime' => 3600,
    'cookie_secure' => isset($_SERVER['HTTPS']),
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict'
]);

$host = 'localhost';
$dbname = 'pamm_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    die("Database connection failed: " . $e->getMessage());
}

define('SESSION_TIMEOUT', 3600);

function generateCSRF() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRF($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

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

function getSetting($pdo, $key, $default = null) {
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? $row['setting_value'] : $default;
}

$theme = getSetting($pdo, 'theme', 'light');
$error = '';
$notice = $_SESSION['notice'] ?? '';
$csrf = generateCSRF();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request';
    } else {
        $user = trim($_POST['username'] ?? '');
        $pass = $_POST['password'] ?? '';
        $totp = $_POST['totp_code'] ?? '';
        
        if (empty($user) || empty($pass)) {
            $error = 'Please enter username and password';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$user]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($row && password_verify($pass, $row['password'])) {
                if (!empty($row['totp_secret'])) {
                    $expected = generateTOTP($row['totp_secret']);
                    if ($totp !== $expected) {
                        $error = 'Invalid 2FA code';
                    } else {
                        session_regenerate_id(true);
                        $_SESSION['user_id'] = $row['id'];
                        $_SESSION['username'] = $row['username'];
                        $_SESSION['role'] = $row['role'];
                        $_SESSION['login_time'] = time();
                        $_SESSION['ip'] = $_SERVER['REMOTE_ADDR'] ?? '';
                        
                        $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, details) VALUES (?, ?, ?)");
                        $stmt->execute([$row['id'], 'Login', 'User logged in']);
                        
                        header('Location: dashboard.php');
                        exit;
                    }
                } else {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['username'] = $row['username'];
                    $_SESSION['role'] = $row['role'];
                    $_SESSION['login_time'] = time();
                    $_SESSION['ip'] = $_SERVER['REMOTE_ADDR'] ?? '';
                    
                    $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, details) VALUES (?, ?, ?)");
                    $stmt->execute([$row['id'], 'Login', 'User logged in']);
                    
                    header('Location: dashboard.php');
                    exit;
                }
            } else {
                $error = 'Invalid credentials';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Login - PAMM</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
    .login-wrapper { 
        min-height: 100vh; display: flex; align-items: center; justify-content: center; 
        background: var(--bg); padding: 1rem;
    }
    .login-container { 
        max-width: 400px; width: 100%; 
        background: var(--card-bg); border-radius: 12px; padding: 2rem;
        box-shadow: var(--shadow);
    }
    .login-container h1 { text-align: center; margin-bottom: 1.5rem; }
    .login-container input { 
        width: 100%; padding: 12px; margin-bottom: 12px; 
        border: 1px solid var(--border); border-radius: 6px; 
        font-size: 1rem;
    }
    .login-container button { 
        width: 100%; padding: 12px; 
        background: var(--primary); color: #fff; border: none; 
        border-radius: 6px; cursor: pointer; font-size: 1rem; font-weight: 500;
    }
    .login-container button:hover { opacity: 0.9; }
    .error { color: var(--danger); margin-bottom: 12px; text-align: center; }
    .notice { color: var(--success); margin-bottom: 12px; text-align: center; }
    .hint { text-align: center; font-size: 0.875rem; color: var(--text-muted); margin-top: 1rem; }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <div class="login-container">
            <h1>PAMM Login</h1>
            <?php if ($notice): ?><p class="notice"><?= htmlspecialchars($notice) ?></p><?php endif; ?>
            <?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
            <form method="post" autocomplete="on">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <input type="text" name="username" placeholder="Username" required autocomplete="username">
                <input type="password" name="password" placeholder="Password" required autocomplete="current-password">
                <input type="text" name="totp_code" placeholder="2FA Code (optional)" maxlength="6" autocomplete="one-time-code">
                <button type="submit">Login</button>
            </form>
            <p class="hint">Demo: admin / admin123</p>
        </div>
    </div>
</body>
</html>