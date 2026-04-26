<?php
class StatusModule extends Module {
    public function getName() {
        return 'Status';
    }
    
    public function getRoute() {
        return 'status';
    }
    
    public function getNavItem() {
        return ['label' => 'Status', 'icon' => '📈'];
    }
    
    public function getPermissions() {
        return ['admin', 'manager'];
    }
    
    public function handleRequest($action) {
        if ($action === 'recalc') {
            recalcAll($this->pdo);
            logAudit($this->pdo, $_SESSION['user_id'], 'Status Recalc', 'Recalculated from status');
            $this->success('Recalculation complete', '?m=status');
        }
    }
    
    public function render($action) {
        $theme = $this->getTheme();
        $stats = $this->getSystemStats();
        
        ?><!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Status - PAMM</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <?php $this->renderNav(ModuleLoader::getNavItems()); ?>
        
        <h2>System Status</h2>
        
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-label">Investors</div>
                <div class="kpi-value"><?= $stats['investors'] ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Total Capital</div>
                <div class="kpi-value">$<?= number_format($stats['capital'], 2) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Total Profit</div>
                <div class="kpi-value <?= $stats['profit'] >= 0 ? 'green' : 'red' ?>">$<?= number_format($stats['profit'], 2) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Pending Withdrawals</div>
                <div class="kpi-value"><?= $stats['pending_with'] ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Invoices</div>
                <div class="kpi-value"><?= $stats['invoices'] ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Audit Logs</div>
                <div class="kpi-value"><?= $stats['audit_logs'] ?></div>
            </div>
        </div>
        
        <div class="card">
            <h3>Quick Actions</h3>
            <form method="post" action="?m=status">
                <input type="hidden" name="csrf_token" value="<?= $this->csrf() ?>">
                <input type="hidden" name="action" value="recalc">
                <button type="submit" class="btn btn-primary">Recalculate All</button>
            </form>
        </div>
        
        <div class="card" style="margin-top: 1rem;">
            <h3>System Info</h3>
            <table>
                <tr><td>PHP Version</td><td><?= phpversion() ?></td></tr>
                <tr><td>Database</td><td>MySQL/MariaDB</td></tr>
                <tr><td>Session ID</td><td><?= session_id() ?></td></tr>
                <tr><td>User Role</td><td><?= $_SESSION['role'] ?? 'guest' ?></td></tr>
            </table>
        </div>
    </div>
</body>
</html><?php
    }
    
    private function renderNav($items) {
        $theme = $this->getTheme();
        ?><div class="nav">
        <?php foreach ($items as $route => $item): ?>
            <a href="?m=<?= $route ?>" class="<?= ($_GET['m'] ?? '') === $route ? 'active' : '' ?>">
                <?= $item['icon'] ?? '' ?> <?= $item['label'] ?? ucfirst($route) ?>
            </a>
        <?php endforeach; ?>
            <a href="?theme=<?= $theme === 'light' ? 'dark' : 'light' ?>">🌙</a>
            <a href="?m=login&action=logout">Logout</a>
        </div><?php
    }
    
    private function getSystemStats() {
        $stats = [];
        
        $stats['investors'] = $this->pdo->query("SELECT COUNT(*) FROM investor_allocations")->fetchColumn();
        $stats['capital'] = $this->pdo->query("SELECT COALESCE(SUM(starting_capital), 0) FROM investor_allocations")->fetchColumn();
        $stats['profit'] = $this->pdo->query("SELECT COALESCE(SUM(individual_profit), 0) FROM investor_allocations")->fetchColumn();
        $stats['pending_with'] = $this->pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status = 'pending'")->fetchColumn();
        $stats['invoices'] = $this->pdo->query("SELECT COUNT(*) FROM invoices")->fetchColumn();
        $stats['audit_logs'] = $this->pdo->query("SELECT COUNT(*) FROM audit_logs")->fetchColumn();
        
        return $stats;
    }
    
    public function __construct($pdo = null, $config = []) {
        parent::__construct($pdo, $config);
    }
}