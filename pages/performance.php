<?php
require_once __DIR__ . '/../includes/config.php';
if (!isLoggedIn()) { header('Location: index.php'); exit; }

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $stmt = $pdo->query("SELECT * FROM investor_allocations");
    $investors = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="investors.csv"');
    
    $out = fopen('php://output', 'w');
    if ($investors) {
        fputcsv($out, array_keys($investors[0]));
        foreach ($investors as $row) {
            fputcsv($out, $row);
        }
    }
    fclose($out);
    exit;
}

$stmt = $pdo->query("SELECT * FROM broker_log ORDER BY log_date LIMIT 30");
$chart_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Performance - PAMM</title>
    <link rel="stylesheet" href="../css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            <a href="performance.php" class="active">Performance</a>
            <a href="export.php">Export</a>
            <a href="settings.php">Settings</a>
            <a href="?theme=<?= $theme == 'light' ? 'dark' : 'light' ?>">🌙</a>
            <a href="logout.php">Logout</a>
        </div>
        
        <h2>Performance Charts - Equity Curve</h2>
        
        <div class="card">
            <canvas id="equityChart" height="100"></canvas>
        </div>
        
        <div class="card" style="margin-top: 20px;">
            <h3>Broker Log</h3>
            <form method="post">
                <input type="hidden" name="add_log" value="1">
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="log_date" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label>Balance Before</label>
                    <input type="number" step="0.01" name="balance_before" required>
                </div>
                <div class="form-group">
                    <label>Balance After</label>
                    <input type="number" step="0.01" name="balance_after" required>
                </div>
                <button type="submit" class="btn btn-primary">Record Day</button>
            </form>
        </div>
        
        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_log'])) {
            $profit = $_POST['balance_after'] - $_POST['balance_before'];
            $fee = $profit * 0.20;
            $roi = $_POST['balance_before'] > 0 ? ($profit / $_POST['balance_before']) * 100 : 0;
            $stmt = $pdo->prepare("INSERT INTO broker_log (log_date, balance_before, balance_after, pool_profit, fees_earned, roi_percent) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$_POST['log_date'], $_POST['balance_before'], $_POST['balance_after'], $profit, $fee, $roi]);
            
            $stmt = $pdo->query("SELECT COALESCE(SUM(cash_payouts), 0) as total FROM investor_allocations");
            $cash = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            $stmt = $pdo->prepare("UPDATE broker_log SET cash_payouts = ? WHERE log_date = ?");
            $stmt->execute([$cash, $_POST['log_date']]);
            header('Location: performance.php');
            exit;
        }
        ?>
        
        <script>
        const ctx = document.getElementById('equityChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?= json_encode(array_column($chart_data, 'log_date')) ?>,
                datasets: [{
                    label: 'Broker Balance',
                    data: <?= json_encode(array_column($chart_data, 'balance_after')) ?>,
                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37,99,235,0.1)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: true } },
                scales: { y: { beginAtZero: false } }
            }
        });
        </script>
    </div>
</body>
</html>