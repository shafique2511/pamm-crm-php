<?php
require_once __DIR__ . '/../includes/config.php';
if (!isLoggedIn()) { header('Location: index.php'); exit; }

$stmt = $pdo->query("SELECT * FROM ib_referrals ORDER BY id DESC");
$referrals = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_referral'])) {
        $stmt = $pdo->prepare("INSERT INTO ib_referrals (referrer_name, referred_name, commission_rate) VALUES (?, ?, ?)");
        $stmt->execute([$_POST['referrer_name'], $_POST['referred_name'], $_POST['commission_rate']]);
    } elseif (isset($_POST['delete_id'])) {
        $stmt = $pdo->prepare("DELETE FROM ib_referrals WHERE id = ?");
        $stmt->execute([$_POST['delete_id']]);
    }
    header('Location: ib.php');
    exit;
}

$investors = $pdo->query("SELECT investor_name FROM investor_allocations")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IB Referrals - PAMM</title>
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
            <a href="ib.php" class="active">IB</a>
            <a href="settings.php">Settings</a>
            <a href="?theme=<?= $theme == 'light' ? 'dark' : 'light' ?>">🌙</a>
            <a href="logout.php">Logout</a>
        </div>
        
        <h2>IB Module - Referrals & Commissions</h2>
        
        <div class="card" style="margin-bottom: 20px;">
            <h3>Add Referral</h3>
            <form method="post">
                <input type="hidden" name="add_referral" value="1">
                <div class="form-group">
                    <label>Referrer (IB)</label>
                    <select name="referrer_name" required>
                        <?php foreach ($investors as $name): ?>
                        <option value="<?= $name ?>"><?= $name ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Referred Client</label>
                    <select name="referred_name" required>
                        <?php foreach ($investors as $name): ?>
                        <option value="<?= $name ?>"><?= $name ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Commission Rate (%)</label>
                    <input type="number" step="0.01" name="commission_rate" value="1.00" required>
                </div>
                <button type="submit" class="btn btn-primary">Add Referral</button>
            </form>
        </div>
        
        <div class="card">
            <h3>Referral List</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Referrer (IB)</th>
                        <th>Referred</th>
                        <th>Commission %</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($referrals as $r): ?>
                    <tr>
                        <td><?= $r['id'] ?></td>
                        <td><?= $r['referrer_name'] ?></td>
                        <td><?= $r['referred_name'] ?></td>
                        <td><?= $r['commission_rate'] ?>%</td>
                        <td><?= date('Y-m-d', strtotime($r['created_at'])) ?></td>
                        <td>
                            <form method="post" style="display: inline;">
                                <input type="hidden" name="delete_id" value="<?= $r['id'] ?>">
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