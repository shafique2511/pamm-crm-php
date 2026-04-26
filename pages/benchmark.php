<?php
require_once __DIR__ . '/../includes/config.php';
if (!isLoggedIn()) { header('Location: index.php'); exit; }

$stmt = $pdo->query("SELECT * FROM benchmarks ORDER BY recorded_at DESC LIMIT 30");
$benchmarks = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_benchmark'])) {
    $stmt = $pdo->prepare("INSERT INTO benchmarks (benchmark_type, value, recorded_at) VALUES (?, ?, ?)");
    $stmt->execute([$_POST['benchmark_type'], $_POST['value'], $_POST['recorded_at']]);
    header('Location: benchmark.php');
    exit;
}
?>
<!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Benchmark - PAMM</title>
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
            <a href="settings.php">Settings</a>
            <a href="security.php">Security</a>
            <a href="documents.php">Documents</a>
            <a href="messages.php">Messages</a>
            <a href="benchmark.php" class="active">Benchmark</a>
            <a href="api.php">API</a>
            <a href="?theme=<?= $theme == 'light' ? 'dark' : 'light' ?>">🌙</a>
            <a href="logout.php">Logout</a>
        </div>
        
        <h2>Benchmark - S&P500 / BTC</h2>
        
        <div class="card" style="margin-bottom: 20px;">
            <h3>Update Benchmark</h3>
            <form method="post">
                <input type="hidden" name="update_benchmark" value="1">
                <div class="form-group">
                    <label>Benchmark</label>
                    <select name="benchmark_type" required>
                        <option value="SP500">S&P500</option>
                        <option value="BTC">Bitcoin</option>
                        <option value="ETH">Ethereum</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Value</label>
                    <input type="number" step="0.01" name="value" required>
                </div>
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="recorded_at" value="<?= date('Y-m-d') ?>" required>
                </div>
                <button type="submit" class="btn btn-primary">Update</button>
            </form>
        </div>
        
        <div class="card">
            <h3>Benchmark Chart</h3>
            <canvas id="benchmarkChart" height="80"></canvas>
        </div>
        
        <div class="card" style="margin-top: 20px;">
            <h3>History</h3>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>S&P500</th>
                        <th>BTC</th>
                    </tr>
                </thead>
                <tbody>
                    <?php for ($i = 0; $i < min(10, count($benchmarks)); $i++): ?>
                    <tr>
                        <td><?= $benchmarks[$i]['recorded_at'] ?></td>
                        <td><?= $benchmarks[$i]['benchmark_type'] === 'SP500' ? $benchmarks[$i]['value'] : '-' ?></td>
                        <td><?= $benchmarks[$i]['benchmark_type'] === 'BTC' ? $benchmarks[$i]['value'] : '-' ?></td>
                    </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
        </div>
        
        <script>
        const ctx = document.getElementById('benchmarkChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?= json_encode(array_column($benchmarks, 'recorded_at')) ?>,
                datasets: [{
                    label: 'S&P500',
                    data: <?= json_encode(array_column($benchmarks, 'value')) ?>,
                    borderColor: '#2563eb',
                    tension: 0.4
                }]
            },
            options: { responsive: true }
        });
        </script>
    </div>
</body>
</html>