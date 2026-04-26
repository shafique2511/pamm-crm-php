<?php
require_once __DIR__ . '/../includes/config.php';
if (!isLoggedIn()) { header('Location: index.php'); exit; }

$filter = $_GET['filter'] ?? 'all';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_report'])) {
    $stmt = $pdo->prepare("INSERT INTO monthly_reports (report_month, total_capital, total_profit, total_fees, investor_count) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$_POST['report_month'], $_POST['total_capital'], $_POST['total_profit'], $_POST['total_fees'], $_POST['investor_count']]);
    header('Location: reports.php');
    exit;
}

if ($filter === 'me' && isset($_SESSION['username'])) {
    $username = $_SESSION['username'];
    $stmt = $pdo->prepare("SELECT * FROM investor_allocations WHERE investor_name = ? ORDER BY id");
    $stmt->execute([$username]);
} else {
    $stmt = $pdo->query("SELECT * FROM investor_allocations ORDER BY id");
}
$investors = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->query("SELECT * FROM monthly_reports ORDER BY report_month DESC");
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_capital = array_sum(array_column($investors, 'starting_capital'));
$total_profit = array_sum(array_column($investors, 'individual_profit'));
$total_fees = array_sum(array_column($investors, 'manager_fee'));
$investor_count = count($investors);
?>
<!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - PAMM</title>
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
            <a href="groups.php">Groups</a>
            <a href="fee_tiers.php">Fee Tiers</a>
            <a href="transfers.php">Transfers</a>
            <a href="audit.php">Audit</a>
            <a href="performance.php">Performance</a>
            <a href="reports.php" class="active">Reports</a>
            <a href="settings.php">Settings</a>
            <a href="?theme=<?= $theme == 'light' ? 'dark' : 'light' ?>">🌙</a>
            <a href="logout.php">Logout</a>
        </div>
        
        <h2>Monthly Reports</h2>
        
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-label">Total Capital</div>
                <div class="kpi-value">$<?= number_format($total_capital, 2) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Total Profit</div>
                <div class="kpi-value">$<?= number_format($total_profit, 2) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Total Fees</div>
                <div class="kpi-value">$<?= number_format($total_fees, 2) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Investor Count</div>
                <div class="kpi-value"><?= $investor_count ?></div>
            </div>
        </div>
        
        <div class="card" style="margin-bottom: 20px;">
            <h3>Create Monthly Report</h3>
            <form method="post">
                <input type="hidden" name="add_report" value="1">
                <div class="form-group">
                    <label>Report Month</label>
                    <input type="month" name="report_month" value="<?= date('Y-m') ?>" required>
                </div>
                <div class="form-group">
                    <label>Total Capital</label>
                    <input type="number" step="0.01" name="total_capital" value="<?= $total_capital ?>" required>
                </div>
                <div class="form-group">
                    <label>Total Profit</label>
                    <input type="number" step="0.01" name="total_profit" value="<?= $total_profit ?>" required>
                </div>
                <div class="form-group">
                    <label>Total Fees</label>
                    <input type="number" step="0.01" name="total_fees" value="<?= $total_fees ?>" required>
                </div>
                <div class="form-group">
                    <label>Investor Count</label>
                    <input type="number" name="investor_count" value="<?= $investor_count ?>" required>
                </div>
                <button type="submit" class="btn btn-primary">Generate Report</button>
            </form>
        </div>
        
        <div class="card">
            <h3>Report History</h3>
            <table>
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Total Capital</th>
                        <th>Total Profit</th>
                        <th>Total Fees</th>
                        <th>Investors</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reports as $r): ?>
                    <tr>
                        <td><?= $r['report_month'] ?></td>
                        <td>$<?= number_format($r['total_capital'], 2) ?></td>
                        <td>$<?= number_format($r['total_profit'], 2) ?></td>
                        <td>$<?= number_format($r['total_fees'], 2) ?></td>
                        <td><?= $r['investor_count'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>