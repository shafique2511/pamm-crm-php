<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();

$csrf = generateCSRF();
$tab = $_GET['tab'] ?? 'all';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = 'Invalid request';
        header('Location: audit.php');
        exit;
    }
    
    if (isset($_POST['clear_logs'])) {
        if (!isAdmin()) {
            $_SESSION['error'] = 'Admin required';
        } else {
            $days = intval($_POST['days'] ?? 30);
            $stmt = $pdo->prepare("DELETE FROM audit_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)");
            $stmt->execute([$days]);
            logAudit($pdo, $_SESSION['user_id'], 'Clear Audit', "Cleared logs older than $days days");
            $_SESSION['success'] = 'Logs cleared';
        }
    }
    header('Location: audit.php?tab=' . $tab);
    exit;
}

$days = intval($_GET['days'] ?? 30);
$where = "created_at > DATE_SUB(NOW(), INTERVAL $days DAY)";

$actions = $_GET['action'] ?? '';
if ($actions) {
    $where .= " AND action = '" . $pdo->quote($actions) . "'";
}

$stmt = $pdo->query("SELECT * FROM audit_logs WHERE $where ORDER BY id DESC LIMIT 100");
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->query("SELECT action, COUNT(*) as cnt FROM audit_logs WHERE $where GROUP BY action ORDER BY cnt DESC");
$action_counts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$error = $_SESSION['error'] ?? null;
$success = $_SESSION['success'] ?? null;
unset($_SESSION['error'], $_SESSION['success']);
?>
<!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('audit') ?> - PAMM</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <div class="nav">
            <a href="dashboard.php"><?= t('dashboard') ?></a>
            <a href="investors.php"><?= t('investors') ?></a>
            <a href="wallet.php"><?= t('wallet') ?></a>
            <a href="invoices.php"><?= t('invoices') ?></a>
            <a href="withdrawals.php"><?= t('withdrawals') ?></a>
            <a href="audit.php" class="active"><?= t('audit') ?></a>
            <a href="settings.php"><?= t('settings') ?></a>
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
        
        <h2><?= t('audit') ?></h2>
        
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-label">Total Entries</div>
                <div class="kpi-value"><?= $pdo->query("SELECT COUNT(*) FROM audit_logs")->fetchColumn() ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Last 24 Hours</div>
                <div class="kpi-value"><?= $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)")->fetchColumn() ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Actions Today</div>
                <div class="kpi-value"><?= $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE DATE(created_at) = CURDATE()")->fetchColumn() ?></div>
            </div>
        </div>
        
        <div class="filter-bar">
            <span>Show:</span>
            <a href="?tab=all&days=<?= $days ?>" class="<?= $tab === 'all' ? 'btn btn-primary' : 'btn' ?>">All</a>
            <form method="get" style="display: inline; flex-wrap: wrap; gap: 0.5rem;">
                <input type="hidden" name="tab" value="filter">
                <select name="days" onchange="this.form.submit()" style="width: auto;">
                    <option value="1" <?= $days === 1 ? 'selected' : '' ?>>24 hours</option>
                    <option value="7" <?= $days === 7 ? 'selected' : '' ?>>7 days</option>
                    <option value="30" <?= $days === 30 ? 'selected' : '' ?>>30 days</option>
                    <option value="90" <?= $days === 90 ? 'selected' : '' ?>>90 days</option>
                </select>
            </form>
            <?php if (isAdmin()): ?>
            <form method="post" style="margin-left: auto;">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <input type="hidden" name="clear_logs" value="1">
                <input type="hidden" name="days" value="30">
                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Clear logs older than 30 days?')">Clear Old</button>
            </form>
            <?php endif; ?>
        </div>
        
        <div class="card">
            <h3>Activity Summary</h3>
            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1rem;">
                <?php foreach ($action_counts as $ac): ?>
                <span class="btn" style="background: var(--bg);">
                    <?= htmlspecialchars($ac['action']) ?> (<?= $ac['cnt'] ?>)
                </span>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="card">
            <h3><?= t('audit') ?> Log</h3>
            <?php if ($logs): ?>
            <div style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Time</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?= $log['id'] ?></td>
                        <td><?= date('Y-m-d H:i:s', strtotime($log['created_at'])) ?></td>
                        <td><?= $log['user_id'] ?></td>
                        <td><?= htmlspecialchars($log['action']) ?></td>
                        <td><?= htmlspecialchars($log['details'] ?? '-') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <?php else: ?>
            <p>No audit logs found</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>