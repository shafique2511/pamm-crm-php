<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();

$csrf = generateCSRF();
$filter = $_GET['filter'] ?? 'all';
$date_range = $_GET['date_range'] ?? '30';

function getKPIs($pdo, $filter, $date_range) {
    $username = $_SESSION['username'] ?? '';
    $params = [];
    
    if ($filter === 'me') {
        $where = "WHERE investor_name = ?";
        $params[] = $username;
    } elseif ($filter === 'other') {
        $where = "WHERE investor_name != ?";
        $params[] = $username;
    } else {
        $where = "1=1";
    }
    
    $stmt = $pdo->prepare("SELECT 
        COALESCE(SUM(starting_capital), 0) as total_capital,
        COALESCE(SUM(individual_profit), 0) as total_profit,
        COALESCE(SUM(manager_fee), 0) as total_fee,
        COALESCE(SUM(unpaid_fee), 0) as unpaid_fee,
        COALESCE(SUM(cash_payout), 0) as cash_payout,
        COUNT(*) as investor_count
        FROM investor_allocations WHERE $where");
    $stmt->execute($params);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $broker_stmt = $pdo->query("SELECT balance, recorded_at FROM broker_balance ORDER BY recorded_at DESC LIMIT 1");
    $broker = $broker_stmt->fetch(PDO::FETCH_ASSOC);
    $broker_balance = $broker['balance'] ?? 0;
    
    $wallet_stmt = $pdo->query("SELECT closing_balance FROM manager_wallet ORDER BY id DESC LIMIT 1");
    $wallet_balance = $wallet_stmt->fetch(PDO::FETCH_ASSOC)['closing_balance'] ?? 0;
    
    $myr_stmt = $pdo->query("SELECT rate_to_usd FROM currency_rates WHERE currency_code = 'MYR'");
    $myr_rate = $myr_stmt->fetch(PDO::FETCH_ASSOC)['rate_to_usd'] ?? 4.2;
    
    $pending_with = $pdo->query("SELECT COUNT(*) as cnt, COALESCE(SUM(amount), 0) as total FROM withdrawals WHERE status = 'pending'")->fetch(PDO::FETCH_ASSOC);
    
    $total_investors = $pdo->query("SELECT COUNT(*) as cnt FROM investor_allocations")->fetch(PDO::FETCH_ASSOC);
    
    $roi = $data['total_capital'] > 0 ? ($data['total_profit'] / $data['total_capital']) * 100 : 0;
    $reconciliation = abs(($data['total_capital'] + $data['total_profit']) - $broker_balance) < 0.01;
    
    $date_range = intval($date_range);
    if ($date_range < 1 || $date_range > 365) $date_range = 30;
    $history_stmt = $pdo->prepare("SELECT * FROM broker_log ORDER BY log_date DESC LIMIT ?");
    $history_stmt->bindValue(1, $date_range, PDO::PARAM_INT);
    $history_stmt->execute();
    $history = $history_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    return [
        'broker_balance' => $broker_balance,
        'recorded_at' => $broker['recorded_at'] ?? null,
        'total_capital' => $data['total_capital'],
        'total_profit' => $data['total_profit'],
        'total_fee' => $data['total_fee'],
        'unpaid_fee' => $data['unpaid_fee'],
        'wallet_balance' => $wallet_balance,
        'cash_payout' => $data['cash_payout'],
        'investor_count' => $data['investor_count'],
        'total_investors' => $total_investors['cnt'],
        'myr_rate' => $myr_rate,
        'roi' => $roi,
        'reconciliation' => $reconciliation,
        'pending_withdrawals' => $pending_with['cnt'],
        'pending_with_amount' => $pending_with['total'],
        'history' => $history
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = 'Invalid request';
        header('Location: dashboard.php?filter=' . $filter);
        exit;
    }
    
    if (isset($_POST['update_balance'])) {
        $balance = floatval($_POST['broker_balance']);
        if ($balance < 0) {
            $_SESSION['error'] = 'Balance cannot be negative';
        } else {
            $stmt = $pdo->prepare("INSERT INTO broker_balance (balance) VALUES (?)");
            $stmt->execute([$balance]);
            recalcAll($pdo);
            logAudit($pdo, $_SESSION['user_id'], 'Update Balance', "Updated broker balance to $$balance");
            $_SESSION['success'] = 'Balance updated successfully';
        }
        header('Location: dashboard.php?filter=' . $filter);
        exit;
    } elseif (isset($_POST['recalc'])) {
        recalcAll($pdo);
        logAudit($pdo, $_SESSION['user_id'], 'Recalculate', 'Manual recalculation');
        $_SESSION['success'] = 'Recalculation complete';
        header('Location: dashboard.php?filter=' . $filter);
        exit;
    }
}

$kpis = getKPIs($pdo, $filter, $date_range);
$error = $_SESSION['error'] ?? null;
$success = $_SESSION['success'] ?? null;
unset($_SESSION['error'], $_SESSION['success']);
?>
<!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('dashboard') ?> - PAMM</title>
    <link rel="stylesheet" href="../css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
    .kpi-row { display: flex; gap: 0.5rem; flex-wrap: wrap; }
    .chart-container { position: relative; height: 300px; }
    .stat-change { font-size: 0.75rem; margin-left: 0.5rem; }
    .stat-change.positive { color: var(--success); }
    .stat-change.negative { color: var(--danger); }
    </style>
</head>
<body>
    <div class="container">
        <div class="nav">
            <a href="dashboard.php" class="active"><?= t('dashboard') ?></a>
            <a href="investors.php"><?= t('investors') ?></a>
            <a href="wallet.php"><?= t('wallet') ?></a>
            <a href="invoices.php"><?= t('invoices') ?></a>
            <a href="withdrawals.php"><?= t('withdrawals') ?></a>
            <a href="reports.php"><?= t('reports') ?></a>
            <a href="settings.php"><?= t('settings') ?></a>
            <a href="?theme=<?= $theme == 'light' ? 'dark' : 'light' ?>">🌙</a>
            <a href="?lang=<?= $lang == 'en' ? 'my' : 'en' ?>">🌐</a>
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
        
        <div class="filter-bar">
            <span>Filter:</span>
            <a href="?filter=all&date_range=<?= $date_range ?>" class="<?= $filter === 'all' ? 'btn btn-primary' : 'btn' ?>">All</a>
            <a href="?filter=me&date_range=<?= $date_range ?>" class="<?= $filter === 'me' ? 'btn btn-primary' : 'btn' ?>">Me</a>
            <a href="?filter=other&date_range=<?= $date_range ?>" class="<?= $filter === 'other' ? 'btn btn-primary' : 'btn' ?>">Other</a>
            <span style="margin-left: auto;">Period:</span>
            <select onchange="window.location.href='?filter=<?= $filter ?>&date_range='+this.value" style="width: auto;">
                <option value="7" <?= $date_range === '7' ? 'selected' : '' ?>>7 days</option>
                <option value="30" <?= $date_range === '30' ? 'selected' : '' ?>>30 days</option>
                <option value="90" <?= $date_range === '90' ? 'selected' : '' ?>>90 days</option>
            </select>
        </div>
        
        <h2><?= t('dashboard') ?></h2>
        
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-label"><?= t('broker_balance') ?></div>
                <div class="kpi-value">$<?= number_format($kpis['broker_balance'], 2) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label"><?= t('total_capital') ?></div>
                <div class="kpi-value">$<?= number_format($kpis['total_capital'], 2) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label"><?= t('total_profit') ?></div>
                <div class="kpi-value <?= $kpis['total_profit'] >= 0 ? 'green' : 'red' ?>">$<?= number_format($kpis['total_profit'], 2) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Total Fee</div>
                <div class="kpi-value">$<?= number_format($kpis['total_fee'], 2) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label"><?= t('unpaid_fee') ?></div>
                <div class="kpi-value">$<?= number_format($kpis['unpaid_fee'], 2) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Wallet</div>
                <div class="kpi-value">$<?= number_format($kpis['wallet_balance'], 2) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Cash Payout</div>
                <div class="kpi-value">$<?= number_format($kpis['cash_payout'], 2) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label"><?= t('roi') ?> %</div>
                <div class="kpi-value <?= $kpis['roi'] >= 0 ? 'green' : 'red' ?>"><?= number_format($kpis['roi'], 4) ?>%</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Investors</div>
                <div class="kpi-value"><?= $kpis['investor_count'] ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">MYR Rate</div>
                <div class="kpi-value"><?= number_format($kpis['myr_rate'], 4) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Pending Withdrawals</div>
                <div class="kpi-value"><?= $kpis['pending_withdrawals'] ?> <small>(<?= formatCurrency($kpis['pending_with_amount']) ?>)</small></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label"><?= t('reconciliation') ?></div>
                <div class="reconciliation <?= $kpis['reconciliation'] ? 'matched' : 'error' ?>">
                    <?= $kpis['reconciliation'] ? 'MATCHED ✅' : 'ERROR ❌' ?>
                </div>
            </div>
        </div>
        
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1rem;">
            <div class="card">
                <h3>Equity Curve</h3>
                <div class="chart-container">
                    <canvas id="equityChart"></canvas>
                </div>
            </div>
            
            <div class="card">
                <h3>Quick Actions</h3>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <input type="hidden" name="update_balance" value="1">
                    <div class="form-group">
                        <label>Update Balance</label>
                        <input type="number" step="0.01" name="broker_balance" value="<?= $kpis['broker_balance'] ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Update</button>
                </form>
                <hr style="margin: 1rem 0; border-color: var(--border);">
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <input type="hidden" name="recalc" value="1">
                    <button type="submit" class="btn btn-secondary btn-sm">🔄 Recalculate</button>
                </form>
                <div style="margin-top: 1rem;">
                    <a href="investors.php" class="btn btn-secondary btn-sm">Investors</a>
                    <a href="withdrawals.php" class="btn btn-secondary btn-sm">Withdrawals (<?= $kpis['pending_withdrawals'] ?>)</a>
                </div>
            </div>
        </div>
        
        <div class="card" style="margin-top: 1rem;">
            <h3>Recent Activity</h3>
            <?php
            $activity = $pdo->query("SELECT * FROM audit_logs ORDER BY id DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
            if ($activity): ?>
            <table>
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($activity as $a): ?>
                    <tr>
                        <td><?= date('H:i:s', strtotime($a['created_at'])) ?></td>
                        <td><?= $a['user_id'] ?></td>
                        <td><?= htmlspecialchars($a['action']) ?></td>
                        <td><?= htmlspecialchars($a['details'] ?? '-') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <p>No recent activity</p>
            <?php endif; ?>
        </div>
        
        <script>
        const historyData = <?= json_encode(array_reverse(array_map(function($h) { return ['date' => $h['log_date'], 'balance' => floatval($h['balance_after'] ?? 0)]; }, $kpis['history']))) ?>;
        
        if (historyData.length > 0) {
            const ctx = document.getElementById('equityChart').getContext('2d');
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: historyData.map(d => d.date),
                    datasets: [{
                        label: 'Balance',
                        data: historyData.map(d => d.balance),
                        borderColor: '<?= $theme === 'dark' ? '#3b82f6' : '#2563eb' ?>',
                        backgroundColor: 'rgba(37, 99, 235, 0.1)',
                        fill: true,
                        tension: 0.4,
                        pointRadius: 3,
                        pointHoverRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return '$' + context.parsed.y.toFixed(2);
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: false,
                            ticks: {
                                callback: function(value) {
                                    return '$' + value.toFixed(0);
                                }
                            }
                        }
                    }
                }
            });
        }
        </script>
    </div>
</body>
</html>