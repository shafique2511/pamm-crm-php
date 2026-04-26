<?php
require_once __DIR__ . '/../includes/config.php';
if (!isLoggedIn()) { header('Location: index.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_tier'])) {
    $stmt = $pdo->prepare("INSERT INTO fee_tiers (tier_name, min_amount, max_amount, fee_percent) VALUES (?, ?, ?, ?)");
    $stmt->execute([$_POST['tier_name'], $_POST['min_amount'], $_POST['max_amount'], $_POST['fee_percent']]);
    header('Location: fee_tiers.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $stmt = $pdo->prepare("DELETE FROM fee_tiers WHERE id = ?");
    $stmt->execute([$_POST['delete_id']]);
    header('Location: fee_tiers.php');
    exit;
}

$tiers = $pdo->query("SELECT * FROM fee_tiers ORDER BY min_amount")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fee Structure - PAMM</title>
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
            <a href="fee_tiers.php" class="active">Fee Tiers</a>
            <a href="transfers.php">Transfers</a>
            <a href="audit.php">Audit</a>
            <a href="settings.php">Settings</a>
            <a href="?theme=<?= $theme == 'light' ? 'dark' : 'light' ?>">🌙</a>
            <a href="logout.php">Logout</a>
        </div>
        
        <h2>Fee Structure - Tiers & Overrides</h2>
        
        <div class="card" style="margin-bottom: 20px;">
            <h3>Add Fee Tier</h3>
            <form method="post">
                <input type="hidden" name="add_tier" value="1">
                <div class="form-group">
                    <label>Tier Name</label>
                    <input type="text" name="tier_name" placeholder="e.g. Bronze, Silver, Gold" required>
                </div>
                <div class="form-group">
                    <label>Min Amount (USD)</label>
                    <input type="number" step="0.01" name="min_amount" value="0" required>
                </div>
                <div class="form-group">
                    <label>Max Amount (USD)</label>
                    <input type="number" step="0.01" name="max_amount" required>
                </div>
                <div class="form-group">
                    <label>Fee %</label>
                    <input type="number" step="0.01" name="fee_percent" value="20" required>
                </div>
                <button type="submit" class="btn btn-primary">Add Tier</button>
            </form>
        </div>
        
        <div class="card">
            <h3>Fee Tiers</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tier Name</th>
                        <th>Min Amount</th>
                        <th>Max Amount</th>
                        <th>Fee %</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tiers as $t): ?>
                    <tr>
                        <td><?= $t['id'] ?></td>
                        <td><?= $t['tier_name'] ?></td>
                        <td>$<?= number_format($t['min_amount'], 2) ?></td>
                        <td>$<?= number_format($t['max_amount'], 2) ?></td>
                        <td><?= $t['fee_percent'] ?>%</td>
                        <td>
                            <form method="post" style="display: inline;">
                                <input type="hidden" name="delete_id" value="<?= $t['id'] ?>">
                                <button type="submit" class="btn btn-danger" onclick="return confirm('Delete?')">Del</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>