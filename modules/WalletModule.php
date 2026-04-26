<?php
class WalletModule extends Module {
    public function getName() {
        return 'Wallet';
    }
    
    public function getRoute() {
        return 'wallet';
    }
    
    public function getNavItem() {
        return ['label' => 'Wallet', 'icon' => '💰'];
    }
    
    public function getPermissions() {
        return ['admin', 'manager'];
    }
    
    public function handleRequest($action) {
        $this->requireRole(['admin', 'manager']);
        
        if ($action === 'add_fee') {
            $fee = floatval($this->post('fees_added', 0));
            if ($fee <= 0) {
                $this->setError('Fee must be positive');
                return;
            }
            
            $stmt = $this->pdo->query("SELECT closing_balance FROM manager_wallet ORDER BY id DESC LIMIT 1");
            $prev = $stmt->fetch(PDO::FETCH_ASSOC)['closing_balance'] ?? 0;
            
            $stmt = $this->pdo->prepare("INSERT INTO manager_wallet (opening_balance, closing_balance, fees_added) VALUES (?, ?, ?)");
            $stmt->execute([$prev, $prev + $fee, $fee]);
            
            logAudit($this->pdo, $_SESSION['user_id'], 'Add Fee', "Added fee: $$fee");
            $this->success('Fee added successfully', '?m=wallet');
        }
        
        if ($action === 'withdraw') {
            $amount = floatval($this->post('withdraw_amount', 0));
            $stmt = $this->pdo->query("SELECT closing_balance FROM manager_wallet ORDER BY id DESC LIMIT 1");
            $current = $stmt->fetch(PDO::FETCH_ASSOC)['closing_balance'] ?? 0;
            
            if ($amount <= 0) {
                $this->setError('Amount must be positive');
            } elseif ($amount > $current) {
                $this->setError('Insufficient balance');
            } else {
                $stmt = $this->pdo->prepare("INSERT INTO manager_wallet (opening_balance, closing_balance, fees_added) VALUES (?, ?, ?)");
                $stmt->execute([$current, $current - $amount, -$amount]);
                logAudit($this->pdo, $_SESSION['user_id'], 'Withdraw Fee', "Withdrew fee: $$amount");
                $this->success('Fee withdrawn successfully', '?m=wallet');
            }
        }
    }
    
    public function render($action) {
        $this->requireRole(['admin', 'manager']);
        
        $data = $this->fetchData();
        $theme = $this->getTheme();
        $errors = $_SESSION['error'] ?? null;
        $success = $_SESSION['success'] ?? null;
        unset($_SESSION['error'], $_SESSION['success']);
        
        ?><!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wallet - PAMM</title>
    <link rel="stylesheet" href="../css/style.css">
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
        
        <h2>Manager Wallet - Fee Queue</h2>
        
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-label">Total Fees Collected</div>
                <div class="kpi-value"><?= $this->formatCurrency($data['total_fees']) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Current Balance</div>
                <div class="kpi-value"><?= $this->formatCurrency($data['current_balance']) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Pending Withdrawals</div>
                <div class="kpi-value"><?= $this->formatCurrency($data['pending_with']) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Available to Withdraw</div>
                <div class="kpi-value green"><?= $this->formatCurrency(max(0, $data['current_balance'] - $data['pending_with'])) ?></div>
            </div>
        </div>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem;">
            <div class="card">
                <h3>Add Fee</h3>
                <form method="post" action="?m=wallet">
                    <input type="hidden" name="csrf_token" value="<?= $this->csrf() ?>">
                    <input type="hidden" name="action" value="add_fee">
                    <div class="form-group">
                        <label>Fee Amount (USD)</label>
                        <input type="number" step="0.01" name="fees_added" required min="0.01">
                    </div>
                    <button type="submit" class="btn btn-success">Add Fee</button>
                </form>
            </div>
            
            <div class="card">
                <h3>Withdraw to Bank</h3>
                <form method="post" action="?m=wallet">
                    <input type="hidden" name="csrf_token" value="<?= $this->csrf() ?>">
                    <input type="hidden" name="action" value="withdraw">
                    <div class="form-group">
                        <label>Amount (USD)</label>
                        <input type="number" step="0.01" name="withdraw_amount" required min="0.01" max="<?= $data['current_balance'] ?>">
                    </div>
                    <button type="submit" class="btn btn-primary">Withdraw</button>
                </form>
            </div>
        </div>
        
        <div class="card" style="margin-top: 1rem;">
            <h3>Wallet Log</h3>
            <?php if (empty($data['wallets'])): ?>
            <p>No transactions yet</p>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Opening</th>
                        <th>Change</th>
                        <th>Closing</th>
                        <th>Type</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['wallets'] as $w): ?>
                    <tr>
                        <td><?= date('Y-m-d H:i', strtotime($w['created_at'])) ?></td>
                        <td><?= $this->formatCurrency($w['opening_balance']) ?></td>
                        <td style="color: <?= $w['fees_added'] >= 0 ? 'var(--success)' : 'var(--danger)' ?>;">
                            <?= $w['fees_added'] >= 0 ? '+' : '' ?><?= $this->formatCurrency($w['fees_added']) ?>
                        </td>
                        <td><?= $this->formatCurrency($w['closing_balance']) ?></td>
                        <td><?= $w['fees_added'] >= 0 ? 'Credit' : 'Debit' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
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
            <a href="?m=login&action=logout">Logout</a>
        </div><?php
    }
    
    private function fetchData() {
        $stmt = $this->pdo->query("SELECT COALESCE(SUM(fees_added), 0) as total FROM manager_wallet");
        $total_fees = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        $stmt = $this->pdo->query("SELECT closing_balance FROM manager_wallet ORDER BY id DESC LIMIT 1");
        $current_balance = $stmt->fetch(PDO::FETCH_ASSOC)['closing_balance'] ?? 0;
        
        $stmt = $this->pdo->query("SELECT COALESCE(SUM(amount), 0) as pending FROM withdrawals WHERE status = 'pending'");
        $pending_with = $stmt->fetch(PDO::FETCH_ASSOC)['pending'];
        
        $stmt = $this->pdo->query("SELECT * FROM manager_wallet ORDER BY id DESC LIMIT 50");
        $wallets = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return [
            'total_fees' => $total_fees,
            'current_balance' => $current_balance,
            'pending_with' => $pending_with,
            'wallets' => $wallets
        ];
    }
    
    public function __construct($pdo = null, $config = []) {
        parent::__construct($pdo, $config);
    }
}