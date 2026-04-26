<?php
require_once __DIR__ . '/../includes/config.php';
if (!isLoggedIn()) { header('Location: index.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_group'])) {
    $stmt = $pdo->prepare("INSERT INTO investor_groups (group_name, description) VALUES (?, ?)");
    $stmt->execute([$_POST['group_name'], $_POST['description']]);
    header('Location: groups.php');
    exit;
}

$groups = $pdo->query("SELECT * FROM investor_groups ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Investor Groups - PAMM</title>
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
            <a href="groups.php" class="active">Groups</a>
            <a href="fee_tiers.php">Fee Tiers</a>
            <a href="transfers.php">Transfers</a>
            <a href="audit.php">Audit</a>
            <a href="settings.php">Settings</a>
            <a href="?theme=<?= $theme == 'light' ? 'dark' : 'light' ?>">🌙</a>
            <a href="logout.php">Logout</a>
        </div>
        
        <h2>Investor Groups</h2>
        
        <div class="card" style="margin-bottom: 20px;">
            <h3>Create Group</h3>
            <form method="post">
                <input type="hidden" name="add_group" value="1">
                <div class="form-group">
                    <label>Group Name</label>
                    <input type="text" name="group_name" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="2"></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Create</button>
            </form>
        </div>
        
        <div class="card">
            <h3>Groups</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Group Name</th>
                        <th>Description</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($groups as $g): ?>
                    <tr>
                        <td><?= $g['id'] ?></td>
                        <td><?= $g['group_name'] ?></td>
                        <td><?= $g['description'] ?></td>
                        <td><?= date('Y-m-d', strtotime($g['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>