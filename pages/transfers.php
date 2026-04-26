<?php
require_once __DIR__ . '/../includes/config.php';
if (!isLoggedIn()) { header('Location: index.php'); exit; }

$stmt = $pdo->query("SELECT * FROM fund_transfers ORDER BY id DESC");
$transfers = $stmt->fetchAll(PDO::FETCH_ASSOC);

function logAudit($pdo, $user_id, $action, $details) {
    $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, details) VALUES (?, ?, ?)");
    $stmt->execute([$user_id, $action, $details]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_transfer'])) {
    $stmt = $pdo->prepare("INSERT INTO fund_transfers (from_investor, to_investor, amount, transfer_type) VALUES (?, ?, ?, ?)");
    $stmt->execute([$_POST['from_investor'], $_POST['to_investor'], $_POST['amount'], $_POST['transfer_type']]);
    logAudit($pdo, $_SESSION['user_id'], 'Fund Transfer', "Transfer of {$_POST['amount']} between investors");
    header('Location: transfers.php');
    exit;
}

$investors = $pdo->query("SELECT investor_name FROM investor_allocations")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fund Transfers - PAMM</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <div class="nav">
            <a href="dashboard.php">Dashboard</a>
            <a href="investors.php">Investors</a>
            <a href="wallet.php">Wallet</a>
            <a href="invoices.php">Invoices</a>
            <a href="withdrawals.php">Withdrawals</a>
            <a href="ib.php">IB</a>
            <a href="transfers.php" class="active">Transfers</a>
            <a href="audit.php">Audit</a>
            <a href="settings.php">Settings</a>
            <a href="?theme=<?= $theme == 'light' ? 'dark' : 'light' ?>">🌙</a>
            <a href="logout.php">Logout</a>
        </div>
        
        <h2>Fund Transfer Log</h2>
        
        <div class="card" style="margin-bottom: 20px;">
            <h3>Add Transfer</h3>
            <form method="post">
                <input type="hidden" name="add_transfer" value="1">
                <div class="form-group">
                    <label>Type</label>
                    <select name="transfer_type" required>
                        <option value="deposit">Deposit</option>
                        <option value="withdrawal">Withdrawal</option>
                        <option value="transfer">Transfer</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>From Investor</label>
                    <select name="from_investor">
                        <option value="">-- Select --</option>
                        <?php foreach ($investors as $name): ?>
                        <option value="<?= $name ?>"><?= $name ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>To Investor</label>
                    <select name="to_investor">
                        <option value="">-- Select --</option>
                        <?php foreach ($investors as $name): ?>
                        <option value="<?= $name ?>"><?= $name ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Amount (USD)</label>
                    <input type="number" step="0.01" name="amount" required>
                </div>
                <button type="submit" class="btn btn-primary">Record Transfer</button>
            </form>
        </div>
        
        <div class="card">
            <h3>Transfer History</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th>Type</th>
                        <th>From</th>
                        <th>To</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transfers as $t): ?>
                    <tr>
                        <td><?= $t['id'] ?></td>
                        <td><?= date('Y-m-d', strtotime($t['created_at'])) ?></td>
                        <td><?= $t['transfer_type'] ?></td>
                        <td><?= $t['from_investor'] ?: '-' ?></td>
                        <td><?= $t['to_investor'] ?: '-' ?></td>
                        <td>$<?= number_format($t['amount'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>