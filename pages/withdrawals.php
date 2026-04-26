<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();

$csrf = generateCSRF();
$filter = $_GET['filter'] ?? 'all';
$tab = $_GET['tab'] ?? 'pending';

function getKPIs($pdo) {
    $stmt = $pdo->query("SELECT 
        COALESCE(SUM(starting_capital), 0) as total_capital,
        COALESCE(SUM(individual_profit), 0) as total_profit,
        COALESCE(SUM(manager_fee), 0) as total_fee,
        COALESCE(SUM(unpaid_fee), 0) as unpaid_fee,
        COUNT(*) as investor_count
        FROM investor_allocations");
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $broker = $pdo->query("SELECT balance FROM broker_balance ORDER BY recorded_at DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $wallet = $pdo->query("SELECT closing_balance FROM manager_wallet ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $myr = $pdo->query("SELECT rate_to_usd FROM currency_rates WHERE currency_code = 'MYR'")->fetch(PDO::FETCH_ASSOC);
    
    $roi = $data['total_capital'] > 0 ? ($data['total_profit'] / $data['total_capital']) * 100 : 0;
    
    return [
        'broker_balance' => $broker['balance'] ?? 0,
        'total_capital' => $data['total_capital'],
        'total_profit' => $data['total_profit'],
        'total_fee' => $data['total_fee'],
        'unpaid_fee' => $data['unpaid_fee'],
        'wallet_balance' => $wallet['closing_balance'] ?? 0,
        'investor_count' => $data['investor_count'],
        'myr_rate' => $myr['rate_to_usd'] ?? 4.2,
        'roi' => $roi
    ];
}

$investors = $pdo->query("SELECT investor_name FROM investor_allocations")->fetchAll(PDO::FETCH_COLUMN);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = 'Invalid request';
        header('Location: withdrawals.php');
        exit;
    }
    
    if (isset($_POST['request_withdrawal'])) {
        $amount = floatval($_POST['amount']);
        if ($amount <= 0) {
            $_SESSION['error'] = 'Amount must be positive';
        } else {
            $stmt = $pdo->prepare("INSERT INTO withdrawals (investor_name, amount, requested_by) VALUES (?, ?, ?)");
            $stmt->execute([$_POST['investor_name'], $amount, $_SESSION['user_id']]);
            logAudit($pdo, $_SESSION['user_id'], 'Request Withdrawal', "Requested $$amount for {$_POST['investor_name']}");
            $_SESSION['success'] = 'Withdrawal requested';
        }
    } elseif (isset($_POST['approve_id'])) {
        $stmt = $pdo->prepare("UPDATE withdrawals SET status = 'approved', approved_by = ? WHERE id = ?");
        $stmt->execute([$_SESSION['user_id'], $_POST['approve_id']]);
        logAudit($pdo, $_SESSION['user_id'], 'Approve Withdrawal', 'Approved ID: ' . $_POST['approve_id']);
        $_SESSION['success'] = 'Withdrawal approved';
    } elseif (isset($_POST['reject_id'])) {
        $stmt = $pdo->prepare("UPDATE withdrawals SET status = 'rejected', approved_by = ? WHERE id = ?");
        $stmt->execute([$_SESSION['user_id'], $_POST['reject_id']]);
        logAudit($pdo, $_SESSION['user_id'], 'Reject Withdrawal', 'Rejected ID: ' . $_POST['reject_id']);
        $_SESSION['success'] = 'Withdrawal rejected';
    }
    header('Location: withdrawals.php?tab=' . $tab);
    exit;
}

$where = $tab === 'pending' ? "WHERE status = 'pending'" : ($tab === 'approved' ? "WHERE status = 'approved'" : ($tab === 'rejected' ? "WHERE status = 'rejected'" : ""));
$stmt = $pdo->query("SELECT w.*, u.username as requested_by_user FROM withdrawals w LEFT JOIN users u ON w.requested_by = u.id ORDER BY w.id DESC");
$withdrawals = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stats = [
    'pending' => $pdo->query("SELECT COUNT(*) as cnt, COALESCE(SUM(amount), 0) as total FROM withdrawals WHERE status = 'pending'")->fetch(PDO::FETCH_ASSOC),
    'approved' => $pdo->query("SELECT COUNT(*) as cnt, COALESCE(SUM(amount), 0) as total FROM withdrawals WHERE status = 'approved'")->fetch(PDO::FETCH_ASSOC),
    'rejected' => $pdo->query("SELECT COUNT(*) as cnt, COALESCE(SUM(amount), 0) as total FROM withdrawals WHERE status = 'rejected'")->fetch(PDO::FETCH_ASSOC)
];

$error = $_SESSION['error'] ?? null;
$success = $_SESSION['success'] ?? null;
unset($_SESSION['error'], $_SESSION['success']);
?>
<!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('withdrawals') ?> - PAMM</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <div class="nav">
            <a href="dashboard.php"><?= t('dashboard') ?></a>
            <a href="investors.php"><?= t('investors') ?></a>
            <a href="wallet.php"><?= t('wallet') ?></a>
            <a href="invoices.php"><?= t('invoices') ?></a>
            <a href="withdrawals.php" class="active"><?= t('withdrawals') ?></a>
            <a href="reports.php"><?= t('reports') ?></a>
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
        
        <h2><?= t('withdrawals') ?></h2>
        
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-label">Pending</div>
                <div class="kpi-value"><?= $stats['pending']['cnt'] ?> <small>(<?= formatCurrency($stats['pending']['total']) ?>)</small></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Approved</div>
                <div class="kpi-value green"><?= $stats['approved']['cnt'] ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Rejected</div>
                <div class="kpi-value red"><?= $stats['rejected']['cnt'] ?></div>
            </div>
        </div>
        
        <div class="filter-bar">
            <a href="?tab=pending" class="<?= $tab === 'pending' ? 'btn btn-primary' : 'btn' ?>">Pending (<?= $stats['pending']['cnt'] ?>)</a>
            <a href="?tab=approved" class="<?= $tab === 'approved' ? 'btn btn-primary' : 'btn' ?>">Approved (<?= $stats['approved']['cnt'] ?>)</a>
            <a href="?tab=rejected" class="<?= $tab === 'rejected' ? 'btn btn-primary' : 'btn' ?>">Rejected (<?= $stats['rejected']['cnt'] ?>)</a>
            <a href="?tab=all" class="<?= $tab === 'all' ? 'btn btn-primary' : 'btn' ?>">All</a>
        </div>
        
        <?php if ($tab === 'pending'): ?>
        <div class="card" style="margin-bottom: 1rem;">
            <h3>Request Withdrawal</h3>
            <form method="post" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <input type="hidden" name="request_withdrawal" value="1">
                <div class="form-group">
                    <label>Investor</label>
                    <select name="investor_name" required>
                        <option value="">-- Select --</option>
                        <?php foreach ($investors as $name): ?>
                        <option value="<?= $name ?>"><?= $name ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Amount (USD)</label>
                    <input type="number" step="0.01" name="amount" required min="0.01">
                </div>
                <button type="submit" class="btn btn-success">Request</button>
            </form>
        </div>
        <?php endif; ?>
        
        <div class="card">
            <h3><?= ucfirst($tab) ?> Withdrawals</h3>
            
            <?php if ($withdrawals): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Investor</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Requested By</th>
                        <th>Date</th>
                        <?php if ($tab === 'pending'): ?>
                        <th>Actions</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($withdrawals as $w): ?>
                    <tr>
                        <td><?= $w['id'] ?></td>
                        <td><?= htmlspecialchars($w['investor_name']) ?></td>
                        <td><?= formatCurrency($w['amount']) ?></td>
                        <td>
                            <span class="invoice-status <?= $w['status'] ?>"><?= $w['status'] ?></span>
                        </td>
                        <td><?= $w['requested_by_user'] ?? $w['requested_by'] ?></td>
                        <td><?= date('Y-m-d H:i', strtotime($w['created_at'])) ?></td>
                        <?php if ($tab === 'pending'): ?>
                        <td>
                            <form method="post" style="display: inline;">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <input type="hidden" name="approve_id" value="<?= $w['id'] ?>">
                                <button type="submit" class="btn btn-success btn-sm">Approve</button>
                            </form>
                            <form method="post" style="display: inline;">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <input type="hidden" name="reject_id" value="<?= $w['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                            </form>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <p>No withdrawals found</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>