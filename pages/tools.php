<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();

$csrf = generateCSRF();

function validateInput($data, $rules) {
    $errors = [];
    foreach ($rules as $field => $rule) {
        $value = $data[$field] ?? '';
        
        if ($rule['required'] && empty($value)) {
            $errors[] = "$field is required";
            continue;
        }
        
        if (!empty($value)) {
            if ($rule['type'] === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Invalid email format";
            }
            if ($rule['type'] === 'number' && !is_numeric($value)) {
                $errors[] = "$field must be a number";
            }
            if ($rule['type'] === 'positive' && $value < 0) {
                $errors[] = "$field must be positive";
            }
            if ($rule['min'] && strlen($value) < $rule['min']) {
                $errors[] = "$field must be at least {$rule['min']} characters";
            }
            if ($rule['max'] && strlen($value) > $rule['max']) {
                $errors[] = "$field must be at most {$rule['max']} characters";
            }
            if ($rule['pattern'] && !preg_match($rule['pattern'], $value)) {
                $errors[] = "$field format is invalid";
            }
        }
    }
    return $errors;
}

function sanitizeInput($data) {
    foreach ($data as $key => $value) {
        if (is_string($value)) {
            $data[$key] = htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
        }
    }
    return $data;
}

function formatBytes($bytes) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }
    return number_format($bytes, 2) . ' ' . $units[$i];
}

function getBackupSize($pdo) {
    $tables = ['investor_allocations', 'invoices', 'withdrawals', 'broker_log', 'audit_logs', 'manager_wallet'];
    $total = 0;
    foreach ($tables as $table) {
        try {
            $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM $table");
            $cnt = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'] ?? 0;
            $total += $cnt * 500;
        } catch (Exception $e) {
            continue;
        }
    }
    return formatBytes($total);
}

function exportDatabase($pdo, $tables) {
    $output = "-- PAMM Database Export\n-- " . date('Y-m-d H:i:s') . "\n\n";
    
    foreach ($tables as $table) {
        try {
            $stmt = $pdo->query("SELECT * FROM $table");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if ($rows) {
                $output .= "-- Table: $table\n";
                $output .= "TRUNCATE TABLE $table;\n";
                foreach ($rows as $row) {
                    $cols = array_keys($row);
                    $vals = array_map(function($v) use ($pdo) {
                        return $v === null ? 'NULL' : $pdo->quote($v);
                    }, array_values($row));
                    $output .= "INSERT INTO $table (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ");\n";
                }
                $output .= "\n";
            }
        } catch (Exception $e) {
            continue;
        }
    }
    return $output;
}

$error = $_SESSION['error'] ?? null;
$success = $_SESSION['success'] ?? null;
unset($_SESSION['error'], $_SESSION['success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = 'Invalid request';
        header('Location: tools.php');
        exit;
    }
    
    if (isset($_POST['backup'])) {
        $tables = ['investor_allocations', 'invoices', 'withdrawals', 'broker_log', 'audit_logs', 'manager_wallet'];
        $backup = exportDatabase($pdo, $tables);
        
        header('Content-Type: text/plain');
        header('Content-Disposition: attachment; filename="pamm_backup_' . date('Ymd_His') . '.sql"');
        echo $backup;
        exit;
    }
    
    if (isset($_POST['clear_audit'])) {
        if (!isAdmin()) {
            $_SESSION['error'] = 'Admin required';
        } else {
            $stmt = $pdo->query("DELETE FROM audit_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
            logAudit($pdo, $_SESSION['user_id'], 'Clear Audit', 'Cleared audit logs older than 30 days');
            $_SESSION['success'] = 'Old audit logs cleared';
        }
    }
    
    header('Location: tools.php');
    exit;
}
?>
<!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tools - PAMM</title>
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
            <a href="tools.php" class="active">Tools</a>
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
        
        <h2>Database Tools</h2>
        
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-label">Data Size</div>
                <div class="kpi-value"><?= getBackupSize($pdo) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Total Investors</div>
                <div class="kpi-value"><?= $pdo->query("SELECT COUNT(*) FROM investor_allocations")->fetchColumn() ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Total Invoices</div>
                <div class="kpi-value"><?= $pdo->query("SELECT COUNT(*) FROM invoices")->fetchColumn() ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Audit Entries</div>
                <div class="kpi-value"><?= $pdo->query("SELECT COUNT(*) FROM audit_logs")->fetchColumn() ?></div>
            </div>
        </div>
        
        <?php if (isAdmin()): ?>
        <div class="card" style="margin-bottom: 1rem;">
            <h3>Backup & Restore</h3>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <input type="hidden" name="backup" value="1">
                <button type="submit" class="btn btn-primary">Download Database Backup</button>
            </form>
            <p style="font-size: 0.875rem; color: var(--text-muted); margin-top: 0.5rem;">
                Downloads a .sql file with all data that can be imported into MySQL.
            </p>
        </div>
        
        <div class="card" style="margin-bottom: 1rem;">
            <h3>Maintenance</h3>
            <form method="post" onclick="return confirm('Delete audit logs older than 30 days?')">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <input type="hidden" name="clear_audit" value="1">
                <button type="submit" class="btn btn-danger">Clear Old Audit Logs</button>
            </form>
            <p style="font-size: 0.875rem; color: var(--text-muted); margin-top: 0.5rem;">
                Removes audit logs older than 30 days to free up space.
            </p>
        </div>
        <?php endif; ?>
        
        <div class="card">
            <h3>System Info</h3>
            <table>
                <tr>
                    <td>PHP Version</td>
                    <td><?= phpversion() ?></td>
                </tr>
                <tr>
                    <td>Server Time</td>
                    <td><?= date('Y-m-d H:i:s') ?></td>
                </tr>
                <tr>
                    <td>Timezone</td>
                    <td><?= date('T') ?></td>
                </tr>
                <tr>
                    <td>Current User</td>
                    <td><?= htmlspecialchars($_SESSION['username'] ?? 'N/A') ?> (<?= $_SESSION['role'] ?? 'N/A' ?>)</td>
                </tr>
                <tr>
                    <td>Session Timeout</td>
                    <td><?= defined('SESSION_TIMEOUT') ? SESSION_TIMEOUT / 60 : 60 ?> minutes</td>
                </tr>
            </table>
        </div>
        
        <div class="card" style="margin-top: 1rem;">
            <h3>Quick Reference</h3>
            <ul>
                <li>Broker Balance = Total Starting Capital + Total Profit</li>
                <li>Manager Fee = 20% of Individual Profit</li>
                <li>Net Profit = Individual Profit - Manager Fee</li>
                <li>Cash Payout = Net Profit - Reinvest Amount</li>
                <li>Ending Capital = Starting Capital + Reinvest Amount</li>
            </ul>
        </div>
    </div>
</body>
</html>