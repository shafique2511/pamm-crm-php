<?php
class DashboardModule extends Module {
    public function getName() {
        return 'Dashboard';
    }
    
    public function getRoute() {
        return 'dashboard';
    }
    
    public function getNavItem() {
        return ['label' => 'Dashboard', 'icon' => '📊'];
    }
    
    public function getPermissions() {
        return ['admin', 'manager', 'investor'];
    }
    
    public function handleRequest($action) {
        $this->requireLogin();
        
        if ($action === 'update_balance') {
            if (!$this->verifyCsrf($this->post('csrf_token'))) {
                $this->setError('Invalid request');
                return;
            }
            
            $balance = floatval($this->post('broker_balance', 0));
            if ($balance < 0) {
                $this->setError('Balance cannot be negative');
                return;
            }
            
            $stmt = $this->pdo->prepare("INSERT INTO broker_balance (balance) VALUES (?)");
            $stmt->execute([$balance]);
            
            recalcAll($this->pdo);
            logAudit($this->pdo, $_SESSION['user_id'], 'Update Balance', "Updated broker balance to $$balance");
            $this->success('Balance updated successfully', '?m=dashboard');
        }
        
        if ($action === 'recalc') {
            if (!$this->verifyCsrf($this->post('csrf_token'))) {
                $this->setError('Invalid request');
                return;
            }
            
            recalcAll($this->pdo);
            logAudit($this->pdo, $_SESSION['user_id'], 'Recalculate', 'Manual recalculation');
            $this->success('Recalculation complete', '?m=dashboard');
        }
    }
    
    public function render($action) {
        $this->requireLogin();
        
        $kpis = $this->fetchKPIs();
        $theme = $this->getTheme();
        $errors = $_SESSION['error'] ?? null;
        $success = $_SESSION['success'] ?? null;
        unset($_SESSION['error'], $_SESSION['success']);
        
        ?><!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - PAMM</title>
    <link rel="stylesheet" href="../css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
    .kpi-row { display: flex; gap: 0.5rem; flex-wrap: wrap; }
    .chart-container { position: relative; height: 300px; }
    </style>
</head>
<body>
    <div class="container">
        <?php $this->renderNav(ModuleLoader::getNavItems()); ?>
        
        <?php if ($errors): ?>
        <div class="card" style="background: #fee2e2; border-left: 4px solid #ef4444;">
            <?= htmlspecialchars($errors) ?>
        </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
        <div class="card" style="background: #dcfce7; border-left: 4px solid #22c55e;">
            <?= htmlspecialchars($success) ?>
        </div>
        <?php endif; ?>
        
        <h2>Dashboard</h2>
        
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-label">Broker Balance</div>
                <div class="kpi-value">$<?= number_format($kpis['broker_balance'], 2) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Total Capital</div>
                <div class="kpi-value">$<?= number_format($kpis['total_capital'], 2) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Total Profit</div>
                <div class="kpi-value <?= $kpis['total_profit'] >= 0 ? 'green' : 'red' ?>">$<?= number_format($kpis['total_profit'], 2) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Total Fee</div>
                <div class="kpi-value">$<?= number_format($kpis['total_fee'], 2) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Unpaid Fee</div>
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
                <div class="kpi-label">ROI %</div>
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
                <div class="kpi-value"><?= $kpis['pending_withdrawals'] ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Reconciliation</div>
                <div class="reconciliation <?= $kpis['reconciliation'] ? 'matched' : 'error' ?>">
                    <?= $kpis['reconciliation'] ? 'MATCHED' : 'ERROR' ?>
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
                <form method="post" action="?m=dashboard">
                    <input type="hidden" name="csrf_token" value="<?= $this->csrf() ?>">
                    <input type="hidden" name="action" value="update_balance">
                    <div class="form-group">
                        <label>Update Balance</label>
                        <input type="number" step="0.01" name="broker_balance" value="<?= $kpis['broker_balance'] ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Update</button>
                </form>
                <hr style="margin: 1rem 0;">
                <form method="post" action="?m=dashboard">
                    <input type="hidden" name="csrf_token" value="<?= $this->csrf() ?>">
                    <input type="hidden" name="action" value="recalc">
                    <button type="submit" class="btn btn-secondary btn-sm">Recalculate</button>
                </form>
            </div>
        </div>
        
        <script>
        const historyData = <?= json_encode(array_map(function($h) { 
            return ['date' => $h['log_date'], 'balance' => floatval($h['balance_after'] ?? 0)]; 
        }, $kpis['history'])) ?>;
        
        if (historyData.length > 0) {
            new Chart(document.getElementById('equityChart').getContext('2d'), {
                type: 'line',
                data: {
                    labels: historyData.map(d => d.date),
                    datasets: [{
                        label: 'Balance',
                        data: historyData.map(d => d.balance),
                        borderColor: '<?= $theme === 'dark' ? '#3b82f6' : '#2563eb' ?>',
                        backgroundColor: 'rgba(37, 99, 235, 0.1)',
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } }
                }
            });
        }
        </script>
    </div>
</body>
</html><?php
    }
    
    private function renderNav($items) {
        $theme = $this->getTheme();
        $lang = $this->getLang();
        ?><div class="nav">
        <?php foreach ($items as $route => $item): ?>
            <a href="?m=<?= $route ?>" class="<?= ($_GET['m'] ?? '') === $route ? 'active' : '' ?>">
                <?= $item['icon'] ?? '' ?> <?= $item['label'] ?? ucfirst($route) ?>
            </a>
        <?php endforeach; ?>
            <a href="?theme=<?= $theme === 'light' ? 'dark' : 'light' ?>">🌙</a>
            <a href="?lang=<?= $lang === 'en' ? 'my' : 'en' ?>">🌐</a>
            <a href="pages/logout.php">Logout</a>
        </div><?php
    }
    
    private function fetchKPIs() {
        $stmt = $this->pdo->query("SELECT 
            COALESCE(SUM(starting_capital), 0) as total_capital,
            COALESCE(SUM(individual_profit), 0) as total_profit,
            COALESCE(SUM(manager_fee), 0) as total_fee,
            COALESCE(SUM(unpaid_fee), 0) as unpaid_fee,
            COALESCE(SUM(cash_payout), 0) as cash_payout,
            COUNT(*) as investor_count
            FROM investor_allocations");
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $broker = $this->pdo->query("SELECT balance, recorded_at FROM broker_balance ORDER BY recorded_at DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $wallet = $this->pdo->query("SELECT closing_balance FROM manager_wallet ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $myr = $this->pdo->query("SELECT rate_to_usd FROM currency_rates WHERE currency_code = 'MYR'")->fetch(PDO::FETCH_ASSOC);
        $pending = $this->pdo->query("SELECT COUNT(*) as cnt FROM withdrawals WHERE status = 'pending'")->fetch(PDO::FETCH_ASSOC);
        $history = $this->pdo->query("SELECT * FROM broker_log ORDER BY log_date DESC LIMIT 30")->fetchAll(PDO::FETCH_ASSOC);
        
        $roi = $data['total_capital'] > 0 ? ($data['total_profit'] / $data['total_capital']) * 100 : 0;
        $reconciliation = abs(($data['total_capital'] + $data['total_profit']) - ($broker['balance'] ?? 0)) < 0.01;
        
        return [
            'broker_balance' => $broker['balance'] ?? 0,
            'recorded_at' => $broker['recorded_at'] ?? null,
            'total_capital' => $data['total_capital'],
            'total_profit' => $data['total_profit'],
            'total_fee' => $data['total_fee'],
            'unpaid_fee' => $data['unpaid_fee'],
            'wallet_balance' => $wallet['closing_balance'] ?? 0,
            'cash_payout' => $data['cash_payout'],
            'investor_count' => $data['investor_count'],
            'myr_rate' => $myr['rate_to_usd'] ?? 4.2,
            'roi' => $roi,
            'reconciliation' => $reconciliation,
            'pending_withdrawals' => $pending['cnt'],
            'history' => $history
        ];
    }
    
    public function __construct($pdo = null, $config = []) {
        parent::__construct($pdo, $config);
    }
}