<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();

$csrf = generateCSRF();
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$error = $_SESSION['error'] ?? null;
$success = $_SESSION['success'] ?? null;
unset($_SESSION['error'], $_SESSION['success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = 'Invalid request';
        header('Location: profile.php');
        exit;
    }
    
    if (isset($_POST['update_profile'])) {
        $new_lang = $_POST['language'];
        
        if (!empty($_POST['new_password'])) {
            if (strlen($_POST['new_password']) < 6) {
                $_SESSION['error'] = 'Password must be at least 6 characters';
            } elseif ($_POST['new_password'] !== $_POST['confirm_password']) {
                $_SESSION['error'] = 'Passwords do not match';
            } else {
                $hash = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hash, $user_id]);
                $_SESSION['success'] = 'Profile updated';
            }
        }
        
        if (empty($_SESSION['error'])) {
            $stmt = $pdo->prepare("UPDATE users SET language = ? WHERE id = ?");
            $stmt->execute([$new_lang, $user_id]);
            $_SESSION['language'] = $new_lang;
            updateSetting($pdo, 'language', $new_lang);
            logAudit($pdo, $user_id, 'Update Profile', 'Profile updated');
            $_SESSION['success'] = 'Profile updated';
        }
        header('Location: profile.php');
        exit;
    }
    
    if (isset($_POST['setup_2fa'])) {
        $secret = bin2hex(random_bytes(16));
        $stmt = $pdo->prepare("UPDATE users SET totp_secret = ? WHERE id = ?");
        $stmt->execute([$secret, $user_id]);
        header('Location: security.php?setup=1');
        exit;
    }
}
?>
<!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('profile') ?> - PAMM</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
    .profile-header { display: flex; align-items: center; gap: 1rem; margin-bottom: 1.5rem; }
    .avatar { 
        width: 80px; height: 80px; border-radius: 50%; 
        background: var(--primary); color: white; display: flex; 
        align-items: center; justify-content: center; font-size: 2rem; font-weight: bold;
    }
    .profile-info h2 { margin: 0; }
    .profile-info p { margin: 0; color: var(--text-muted); }
    .security-badge { 
        display: inline-block; padding: 0.25rem 0.5rem; 
        border-radius: 4px; font-size: 0.75rem; 
    }
    .security-badge.enabled { background: #dcfce7; color: #166534; }
    .security-badge.disabled { background: #fef3c7; color: #92400e; }
    </style>
</head>
<body>
    <div class="container">
        <div class="nav">
            <a href="dashboard.php"><?= t('dashboard') ?></a>
            <a href="investors.php"><?= t('investors') ?></a>
            <a href="wallet.php"><?= t('wallet') ?></a>
            <a href="invoices.php"><?= t('invoices') ?></a>
            <a href="withdrawals.php"><?= t('withdrawals') ?></a>
            <a href="profile.php" class="active"><?= t('profile') ?></a>
            <a href="settings.php"><?= t('settings') ?></a>
            <a href="?theme=<?= $theme == 'light' ? 'dark' : 'light' ?>">🌙</a>
            <a href="logout.php"><?= t('logout') ?></a>
        </div>
        
        <?php if ($error): ?>
        <div class="card" style="background: #fee2e2; border-left: 4px solid #ef4444;">
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
        <div class="card" style="background: #dcfce7; border-left: 4px solid #22c55e;">
            <?= htmlspecialchars($success) ?>
        </div>
        <?php endif; ?>
        
        <h2><?= t('profile') ?></h2>
        
        <div class="profile-header">
            <div class="avatar"><?= strtoupper(substr($username, 0, 1)) ?></div>
            <div class="profile-info">
                <h2><?= htmlspecialchars($username) ?></h2>
                <p><?= ucfirst($user['role'] ?? 'investor') ?></p>
            </div>
        </div>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1rem;">
            <div class="card">
                <h3>Edit Profile</h3>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <input type="hidden" name="update_profile" value="1">
                    <div class="form-group">
                        <label><?= t('username') ?></label>
                        <input type="text" value="<?= htmlspecialchars($username) ?>" disabled>
                    </div>
                    <div class="form-group">
                        <label><?= t('language') ?></label>
                        <select name="language">
                            <option value="en" <?= $lang === 'en' ? 'selected' : '' ?>>English</option>
                            <option value="my" <?= $lang === 'my' ? 'selected' : '' ?>>Bahasa Melayu</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>New <?= t('password') ?> (leave blank to keep)</label>
                        <input type="password" name="new_password" minlength="6">
                    </div>
                    <div class="form-group">
                        <label>Confirm <?= t('password') ?></label>
                        <input type="password" name="confirm_password">
                    </div>
                    <button type="submit" class="btn btn-primary"><?= t('save') ?></button>
                </form>
            </div>
            
            <div class="card">
                <h3><?= t('security') ?></h3>
                <div style="margin-bottom: 1rem;">
                    <p>2FA: 
                        <span class="security-badge <?= $user['totp_enabled'] ? 'enabled' : 'disabled' ?>">
                            <?= $user['totp_enabled'] ? 'Enabled' : 'Disabled' ?>
                        </span>
                    </p>
                </div>
                <?php if (!$user['totp_enabled']): ?>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <input type="hidden" name="setup_2fa" value="1">
                    <button type="submit" class="btn btn-primary">Enable 2FA</button>
                </form>
                <?php else: ?>
                <p style="color: var(--text-muted); font-size: 0.875rem;">
                    Two-factor authentication is enabled. Use your authenticator app to log in.
                </p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card" style="margin-top: 1rem;">
            <h3>Account Info</h3>
            <table>
                <tr>
                    <td><?= t('username') ?></td>
                    <td><?= htmlspecialchars($username) ?></td>
                </tr>
                <tr>
                    <td>Role</td>
                    <td><?= ucfirst($user['role'] ?? 'investor') ?></td>
                </tr>
                <tr>
                    <td>Member Since</td>
                    <td><?= date('Y-m-d', strtotime($user['created_at'] ?? 'now')) ?></td>
                </tr>
                <tr>
                    <td>2FA</td>
                    <td><?= $user['totp_enabled'] ? 'Enabled' : 'Disabled' ?></td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>