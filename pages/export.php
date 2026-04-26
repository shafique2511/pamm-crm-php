<?php
require_once __DIR__ . '/../includes/config.php';
if (!isLoggedIn()) { header('Location: index.php'); exit; }

function exportCSV($pdo, $table, $filename) {
    $stmt = $pdo->query("SELECT * FROM $table");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!$rows) return false;
    
    header('Content-Type: text/csv');
    header("Content-Disposition: attachment; filename=$filename.csv");
    
    $out = fopen('php://output', 'w');
    fputcsv($out, array_keys($rows[0]));
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    return true;
}

if (isset($_GET['download'])) {
    $downloads = [
        'investors' => 'investor_allocations',
        'invoices' => 'invoices',
        'wallets' => 'manager_wallet',
        'transfers' => 'fund_transfers',
        'withdrawals' => 'withdrawals',
        'audit' => 'audit_logs'
    ];
    
    if (isset($downloads[$_GET['download']])) {
        exportCSV($pdo, $downloads[$_GET['download']], $_GET['download']);
        exit;
    }
}
?>
<!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Export - PAMM</title>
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
            <a href="export.php" class="active">Export</a>
            <a href="settings.php">Settings</a>
            <a href="?theme=<?= $theme == 'light' ? 'dark' : 'light' ?>">🌙</a>
            <a href="logout.php">Logout</a>
        </div>
        
        <h2>Export - CSV/Excel</h2>
        
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-label">Investor Allocations</div>
                <a href="export.php?download=investors" class="btn btn-primary">Download CSV</a>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Invoices</div>
                <a href="export.php?download=invoices" class="btn btn-primary">Download CSV</a>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Wallets</div>
                <a href="export.php?download=wallets" class="btn btn-primary">Download CSV</a>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Fund Transfers</div>
                <a href="export.php?download=transfers" class="btn btn-primary">Download CSV</a>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Withdrawals</div>
                <a href="export.php?download=withdrawals" class="btn btn-primary">Download CSV</a>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Audit Logs</div>
                <a href="export.php?download=audit" class="btn btn-primary">Download CSV</a>
            </div>
        </div>
        
        <div class="card">
            <h3>Export All Data</h3>
            <p>Click any button above to download that table as CSV. Open in Excel for full formatting.</p>
        </div>
    </div>
</body>
</html>