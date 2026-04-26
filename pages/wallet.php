<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();

$csrf = generateCSRF();

$stmt = $pdo->query("SELECT COALESCE(SUM(fees_added), 0) as total FROM manager_wallet");
$total_fees = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->query("SELECT * FROM manager_wallet ORDER BY id DESC");
$wallets = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) as pending FROM withdrawals WHERE status = 'pending'");
$pending_with = $stmt->fetch(PDO::FETCH_ASSOC)['pending'];

$error = $_SESSION['error'] ?? null;
$success = $_SESSION['success'] ?? null;
unset($_SESSION['error'], $_SESSION['success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = 'Invalid request';
        header('Location: wallet.php');
        exit;
    }
    
    if (isset($_POST['add_fee'])) {
        $fee = floatval($_POST['fees_added']);
        if ($fee <= 0) {
            $_SESSION['error'] = 'Fee must be positive';
        } else {
            $prev = $wallets[0]['closing_balance'] ?? 0;
            $stmt = $pdo->prepare("INSERT INTO manager_wallet (opening_balance, closing_balance, fees_added) VALUES (?, ?, ?)");
            $stmt->execute([$prev, $prev + $fee, $fee]);
            logAudit($pdo, $_SESSION['user_id'], 'Add Fee', "Added fee: $$fee");
            $_SESSION['success'] = 'Fee added successfully';
        }
        header('Location: wallet.php');
        exit;
    }
    
    if (isset($_POST['withdraw_fee'])) {
        $amount = floatval($_POST['withdraw_amount']);
        $current = $wallets[0]['closing_balance'] ?? 0;
        if ($amount <= 0) {
            $_SESSION['error'] = 'Amount must be positive';
        } elseif ($amount > $current) {
            $_SESSION['error'] = 'Insufficient balance';
        } else {
            $stmt = $pdo->prepare("INSERT INTO manager_wallet (opening_balance, closing_balance, fees_added) VALUES (?, ?, ?)");
            $stmt->execute([$current, $current - $amount, -$amount]);
            logAudit($pdo, $_SESSION['user_id'], 'Withdraw Fee', "Withdrew fee: $$amount");
            $_SESSION['success'] = 'Fee withdrawn successfully';
        }
        header('Location: wallet.php');
        exit;
    }
}

$current_balance = $wallets[0]['closing_balance'] ?? 0;
?>
<!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('wallet') ?> - PAMM</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <div class="nav">
            <a href="dashboard.php"><?= t('dashboard') ?></a>
            <a href="investors.php"><?= t('investors') ?></a>
            <a href="wallet.php" class="active"><?= t('wallet') ?></a>
            <a href="invoices.php"><?= t('invoices') ?></a>
            <a href="withdrawals.php"><?= t('withdrawals') ?></a>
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
        
        <h2>Manager <?= t('wallet') ?> - Fee Queue</h2>
        
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-label">Total Fees Collected</div>
                <div class="kpi-value"><?= formatCurrency($total_fees) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Current Balance</div>
                <div class="kpi-value"><?= formatCurrency($current_balance) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Pending Withdrawals</div>
                <div class="kpi-value"><?= formatCurrency($pending_with) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Available to Withdraw</div>
                <div class="kpi-value green"><?= formatCurrency(max(0, $current_balance - $pending_with)) ?></div>
            </div>
        </div>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1rem;">
            <div class="card">
                <h3>Add Fee</h3>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <input type="hidden" name="add_fee" value="1">
                    <div class="form-group">
                        <label>Fee Amount (USD)</label>
                        <input type="number" step="0.01" name="fees_added" required min="0.01">
                    </div>
                    <button type="submit" class="btn btn-success">Add Fee</button>
                </form>
            </div>
            
            <div class="card">
                <h3>Withdraw to Bank</h3>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <input type="hidden" name="withdraw_fee" value="1">
                    <div class="form-group">
                        <label>Amount (USD)</label>
                        <input type="number" step="0.01" name="withdraw_amount" required min="0.01" max="<?= $current_balance ?>">
                    </div>
                    <button type="submit" class="btn btn-primary">Withdraw</button>
                </form>
            </div>
        </div>
        
        <div class="card" style="margin-top: 1rem;">
            <h3><?= t('wallet') ?> Log</h3>
            <?php if ($wallets): ?>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Opening</th>
                        <th>Change</th>
                        <th>Closing</th>
                        <th>Type</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($wallets as $w): ?>
                    <tr>
                        <td><?= date('Y-m-d H:i', strtotime($w['created_at'])) ?></td>
                        <td><?= formatCurrency($w['opening_balance']) ?></td>
                        <td style="color: <?= $w['fees_added'] >= 0 ? 'var(--success)' : 'var(--danger)' ?>;">
                            <?= $w['fees_added'] >= 0 ? '+' : '' ?><?= formatCurrency($w['fees_added']) ?>
                        </td>
                        <td><?= formatCurrency($w['closing_balance']) ?></td>
                        <td><?= $w['fees_added'] >= 0 ? 'Credit' : 'Debit' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <p>No transactions yet</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>