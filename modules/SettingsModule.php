<?php
class SettingsModule extends Module {
    private $tab = 'general';
    
    public function getName() {
        return 'Settings';
    }
    
    public function getRoute() {
        return 'settings';
    }
    
    public function getNavItem() {
        return ['label' => 'Settings', 'icon' => '⚙️'];
    }
    
    public function getPermissions() {
        return ['admin', 'manager'];
    }
    
    public function handleRequest($action) {
        $this->requireRole(['admin', 'manager']);
        
        if ($action === 'save_general') {
            updateSetting($this->pdo, 'company_name', $this->post('company_name', 'PAMM'));
            updateSetting($this->pdo, 'fee_rate', $this->post('fee_rate', 20));
            logAudit($this->pdo, $_SESSION['user_id'], 'Settings', 'Updated general settings');
            $this->success('Settings saved', '?m=settings');
        }
        
        if ($action === 'save_theme' && $_SESSION['role'] === 'admin') {
            updateSetting($this->pdo, 'theme', $this->post('theme', 'light'));
            $this->success('Theme updated', '?m=settings');
        }
    }
    
    public function render($action) {
        $this->requireRole(['admin', 'manager']);
        
        $theme = $this->getTheme();
        $currencies = $this->getCurrencies();
        
        $company_name = getSetting($this->pdo, 'company_name', 'PAMM');
        $fee_rate = getSetting($this->pdo, 'fee_rate', 20);
        
        ?><!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - PAMM</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <?php $this->renderNav(ModuleLoader::getNavItems()); ?>
        
        <?php if ($_SESSION['success'] ?? null): ?>
        <div class="card" style="background: #dcfce7; border-left: 4px solid #22c55e;">
            <?= htmlspecialchars($_SESSION['success']) ?>
        </div>
        <?php endif; ?>
        
        <h2>Settings</h2>
        
        <div class="card">
            <h3>General Settings</h3>
            <form method="post" action="?m=settings">
                <input type="hidden" name="csrf_token" value="<?= $this->csrf() ?>">
                <input type="hidden" name="action" value="save_general">
                <div class="form-group">
                    <label>Company Name</label>
                    <input type="text" name="company_name" value="<?= htmlspecialchars($company_name) ?>" required>
                </div>
                <div class="form-group">
                    <label>Fee Rate (%)</label>
                    <input type="number" step="0.1" name="fee_rate" value="<?= $fee_rate ?>" required min="0" max="100">
                </div>
                <button type="submit" class="btn btn-primary">Save</button>
            </form>
        </div>
        
        <div class="card" style="margin-top: 1rem;">
            <h3>Currency Rates</h3>
            <table>
                <tr><th>Currency</th><th>Rate to USD</th></tr>
                <?php foreach ($currencies as $code => $rate): ?>
                <tr>
                    <td><?= $code ?></td>
                    <td><?= number_format($rate, 4) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
        
        <div class="card" style="margin-top: 1rem;">
            <h3>Appearance</h3>
            <form method="post" action="?m=settings">
                <input type="hidden" name="csrf_token" value="<?= $this->csrf() ?>">
                <input type="hidden" name="action" value="save_theme">
                <div class="form-group">
                    <label>Theme</label>
                    <select name="theme">
                        <option value="light" <?= $theme === 'light' ? 'selected' : '' ?>>Light</option>
                        <option value="dark" <?= $theme === 'dark' ? 'selected' : '' ?>>Dark</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Save Theme</button>
            </form>
        </div>
    </div>
</body>
</html><?php
        unset($_SESSION['success']);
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
    
    private function getCurrencies() {
        $stmt = $this->pdo->query("SELECT currency_code, rate_to_usd FROM currency_rates ORDER BY currency_code");
        $rates = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $rates[$row['currency_code']] = $row['rate_to_usd'];
        }
        return $rates;
    }
    
    public function __construct($pdo = null, $config = []) {
        parent::__construct($pdo, $config);
        $this->tab = $_GET['tab'] ?? 'general';
    }
}