<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();

if (!isAdmin()) {
    $_SESSION['error'] = 'Admin access required';
    header('Location: dashboard.php');
    exit;
}

$csrf = generateCSRF();

$stmt = $pdo->query("SELECT * FROM users ORDER BY id");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->query("SELECT action, COUNT(*) as cnt FROM audit_logs WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR) GROUP BY action ORDER BY cnt DESC");
$recent_actions = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = 'Invalid request';
        header('Location: users.php');
        exit;
    }
    
    if (isset($_POST['add_user'])) {
        $username = trim($_POST['username']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = $_POST['role'];
        
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $_SESSION['error'] = 'Username already exists';
        } else {
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $stmt->execute([$username, $password, $role]);
            logAudit($pdo, $_SESSION['user_id'], 'Add User', "Added user: $username as $role");
            $_SESSION['success'] = 'User created';
        }
    } elseif (isset($_POST['update_role'])) {
        $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stmt->execute([$_POST['role'], $_POST['user_id']]);
        logAudit($pdo, $_SESSION['user_id'], 'Update User', "Updated user ID: {$_POST['user_id']} role to {$_POST['role']}");
        $_SESSION['success'] = 'User updated';
    } elseif (isset($_POST['delete_user'])) {
        if ($_POST['user_id'] == $_SESSION['user_id']) {
            $_SESSION['error'] = 'Cannot delete yourself';
        } else {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$_POST['user_id']]);
            logAudit($pdo, $_SESSION['user_id'], 'Delete User', 'Deleted user ID: ' . $_POST['user_id']);
            $_SESSION['success'] = 'User deleted';
        }
    } elseif (isset($_POST['reset_password'])) {
        $new_pass = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$new_pass, $_POST['user_id']]);
        logAudit($pdo, $_SESSION['user_id'], 'Reset Password', 'Reset password for user ID: ' . $_POST['user_id']);
        $_SESSION['success'] = 'Password reset to default';
    }
    header('Location: users.php');
    exit;
}

$error = $_SESSION['error'] ?? null;
$success = $_SESSION['success'] ?? null;
unset($_SESSION['error'], $_SESSION['success']);
?>
<!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - PAMM</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <div class="nav">
            <a href="dashboard.php"><?= t('dashboard') ?></a>
            <a href="investors.php"><?= t('investors') ?></a>
            <a href="wallet.php"><?= t('wallet') ?></a>
            <a href="invoices.php"><?= t('invoices') ?></a>
            <a href="settings.php"><?= t('settings') ?></a>
            <a href="users.php" class="active">Users</a>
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
        
        <h2>User Management</h2>
        
        <div class="card" style="margin-bottom: 1rem;">
            <h3>Add User</h3>
            <form method="post" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <input type="hidden" name="add_user" value="1">
                <input type="text" name="username" placeholder="Username" required style="flex: 1;">
                <input type="password" name="password" placeholder="Password" required style="width: 120px;">
                <select name="role" required style="width: 100px;">
                    <option value="investor">Investor</option>
                    <option value="manager">Manager</option>
                    <option value="admin">Admin</option>
                </select>
                <button type="submit" class="btn btn-success">Add User</button>
            </form>
        </div>
        
        <div class="card">
            <h3>Users (<?= count($users) ?>)</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>2FA</th>
                        <th>Last Login</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= $u['id'] ?></td>
                        <td><?= htmlspecialchars($u['username']) ?></td>
                        <td>
                            <form method="post" style="display: inline;">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <input type="hidden" name="update_role" value="1">
                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                <select name="role" onchange="this.form.submit()" style="width: 90px; padding: 4px;">
                                    <option value="investor" <?= $u['role'] === 'investor' ? 'selected' : '' ?>>Investor</option>
                                    <option value="manager" <?= $u['role'] === 'manager' ? 'selected' : '' ?>>Manager</option>
                                    <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                </select>
                            </form>
                        </td>
                        <td><?= $u['totp_enabled'] ? 'Yes' : 'No' ?></td>
                        <td><?= $u['created_at'] ?></td>
                        <td>
                            <form method="post" style="display: inline;">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <input type="hidden" name="reset_password" value="1">
                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                <button type="submit" class="btn btn-secondary btn-sm" onclick="return confirm('Reset password?')">Reset</button>
                            </form>
                            <?php if ($u['id'] != $_SESSION['user_id']): ?>
                            <form method="post" style="display: inline;">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <input type="hidden" name="delete_user" value="1">
                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Delete?')">Del</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>