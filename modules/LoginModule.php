<?php
class LoginModule extends Module {
    private $error = '';
    private $notice = '';
    
    public function getName() {
        return 'Login';
    }
    
    public function getRoute() {
        return 'login';
    }
    
    public function getNavItem() {
        return ['label' => 'Login', 'icon' => '🔑'];
    }
    
    public function getPermissions() {
        return ['guest', 'admin', 'manager', 'investor'];
    }
    
    public function beforeAction($action) {
        if (isset($_SESSION['user_id'])) {
            ModuleLoader::redirect('dashboard');
            return false;
        }
        return true;
    }
    
    public function isEnabled() {
        return true;
    }
    
    public function getPrefix() {
        return 'auth';
    }
    
    public function handleRequest($action) {
        if ($action === 'login') {
            $this->handleLogin();
        } elseif ($action === 'logout') {
            $this->handleLogout();
        }
    }
    
    public function render($action) {
        $theme = $this->getTheme();
        ?><!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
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
            <?php if ($this->notice): ?><p class="notice"><?= htmlspecialchars($this->notice) ?></p><?php endif; ?>
            <?php if ($this->error): ?><p class="error"><?= htmlspecialchars($this->error) ?></p><?php endif; ?>
            <form method="post" action="?m=login&action=login" autocomplete="on">
                <input type="hidden" name="csrf_token" value="<?= $this->csrf() ?>">
                <input type="text" name="username" placeholder="Username" required autocomplete="username">
                <input type="password" name="password" placeholder="Password" required autocomplete="current-password">
                <input type="text" name="totp_code" placeholder="2FA Code (optional)" maxlength="6" autocomplete="one-time-code">
                <button type="submit">Login</button>
            </form>
            <p class="hint">Demo: admin / admin123</p>
        </div>
    </div>
</body>
</html><?php
    }
    
    private function handleLogin() {
        $username = trim($this->post('username', ''));
        $password = $this->post('password', '');
        $totp = $this->post('totp_code', '');
        
        if (empty($username) || empty($password)) {
            $this->error = 'Please enter username and password';
            return;
        }
        
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$row || !password_verify($password, $row['password'])) {
            $this->error = 'Invalid credentials';
            return;
        }
        
        if (!empty($row['totp_secret'])) {
            $expected = $this->generateTOTP($row['totp_secret']);
            if ($totp !== $expected) {
                $this->error = 'Invalid 2FA code';
                return;
            }
        }
        
        session_regenerate_id(true);
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['username'] = $row['username'];
        $_SESSION['role'] = $row['role'];
        $_SESSION['login_time'] = time();
        $_SESSION['ip'] = $_SERVER['REMOTE_ADDR'] ?? '';
        
        $stmt = $this->pdo->prepare("INSERT INTO audit_logs (user_id, action, details) VALUES (?, ?, ?)");
        $stmt->execute([$row['id'], 'Login', 'User logged in']);
        
        ModuleLoader::redirect('dashboard');
        exit;
    }
    
    private function handleLogout() {
        $user_id = $_SESSION['user_id'] ?? null;
        
        session_unset();
        session_destroy();
        
        if ($user_id && $this->pdo) {
            $stmt = $this->pdo->prepare("INSERT INTO audit_logs (user_id, action, details) VALUES (?, ?, ?)");
            $stmt->execute([$user_id, 'Logout', 'User logged out']);
        }
        
        ModuleLoader::redirect('login');
        exit;
    }
    
    private function generateTOTP($secret) {
        $t = floor(time() / 30);
        $hash = hash_hmac('sha1', pack('J', $t), $secret);
        $offset = ord($hash[19]) & 0xf;
        $code = ((ord($hash[$offset]) & 0x7f) << 24) |
                ((ord($hash[$offset + 1]) & 0xff) << 16) |
                ((ord($hash[$offset + 2]) & 0xff) << 8) |
                (ord($hash[$offset + 3]) & 0xff);
        return str_pad($code % 1000000, 6, '0', STR_PAD_LEFT);
    }
    
    public function __construct($pdo = null, $config = []) {
        parent::__construct($pdo, $config);
        
        $this->notice = $_SESSION['notice'] ?? '';
        if (isset($_SESSION['notice'])) {
            unset($_SESSION['notice']);
        }
    }
}