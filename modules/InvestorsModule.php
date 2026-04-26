<?php
class InvestorsModule extends Module {
    private $investors = [];
    private $per_page = 20;
    
    public function getName() {
        return 'Investors';
    }
    
    public function getRoute() {
        return 'investors';
    }
    
    public function getNavItem() {
        return ['label' => 'Investors', 'icon' => '👥'];
    }
    
    public function getPermissions() {
        return ['admin', 'manager'];
    }
    
    public function beforeAction($action) {
        if (!isset($_SESSION['user_id'])) {
            ModuleLoader::redirect('login');
        }
        return true;
    }
    
    public function handleRequest($action) {
        $this->requireRole(['admin', 'manager']);
        
        switch ($action) {
            case 'add':
                if (!$this->verifyCsrf($this->post('csrf_token'))) {
                    $this->setError('Invalid request');
                    return;
                }
                $stmt = $this->pdo->prepare("INSERT INTO investor_allocations 
                    (investor_name, starting_capital, loss_carryover, qr_code) VALUES (?, ?, ?, ?)");
                $stmt->execute([
                    trim($this->post('investor_name')),
                    floatval($this->post('starting_capital')),
                    floatval($this->post('loss_carryover', 0)),
                    $this->post('qr_code', '')
                ]);
                recalcAll($this->pdo);
                logAudit($this->pdo, $_SESSION['user_id'], 'Add Investor', 'Added: ' . $this->post('investor_name'));
                $this->success('Investor added', '?m=investors');
                break;
                
            case 'update':
                if (!$this->verifyCsrf($this->post('csrf_token'))) {
                    $this->setError('Invalid request');
                    return;
                }
                $stmt = $this->pdo->prepare("UPDATE investor_allocations SET 
                    investor_name = ?, starting_capital = ?, loss_carryover = ?, 
                    reinvest_amount = ?, cash_payout = ?, fee_collected = ?, qr_code = ? WHERE id = ?");
                $stmt->execute([
                    $this->post('investor_name'),
                    floatval($this->post('starting_capital')),
                    floatval($this->post('loss_carryover')),
                    floatval($this->post('reinvest_amount')),
                    floatval($this->post('cash_payout')),
                    floatval($this->post('fee_collected')),
                    $this->post('qr_code'),
                    $this->post('update_id')
                ]);
                recalcAll($this->pdo);
                logAudit($this->pdo, $_SESSION['user_id'], 'Update Investor', 'Updated: ' . $this->post('investor_name'));
                $this->success('Investor updated', '?m=investors');
                break;
                
            case 'delete':
                if (!$this->verifyCsrf($this->post('csrf_token'))) {
                    $this->setError('Invalid request');
                    return;
                }
                $stmt = $this->pdo->prepare("DELETE FROM investor_allocations WHERE id = ?");
                $stmt->execute([$this->post('delete_id')]);
                recalcAll($this->pdo);
                logAudit($this->pdo, $_SESSION['user_id'], 'Delete Investor', 'Deleted ID: ' . $this->post('delete_id'));
                $this->success('Investor deleted', '?m=investors');
                break;
                
            case 'recalc':
                recalcAll($this->pdo);
                logAudit($this->pdo, $_SESSION['user_id'], 'Recalculate', 'Manual recalculation');
                $this->success('Recalculated', '?m=investors');
                break;
        }
    }
    
    public function render($action) {
        $this->requireRole(['admin', 'manager']);
        
        $filter = $this->get('filter', 'all');
        $search = trim($this->get('search', ''));
        $sort = $this->get('sort', 'id');
        $page = max(1, (int)$this->get('page', 1));
        
        $data = $this->fetchInvestors($filter, $search, $sort, $page);
        
        $theme = $this->getTheme();
        $errors = $_SESSION['error'] ?? null;
        $success = $_SESSION['success'] ?? null;
        unset($_SESSION['error'], $_SESSION['success']);
        
        ?><!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Investors - PAMM</title>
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
        
        <div class="filter-bar">
            <span>Filter:</span>
            <a href="?m=investors&filter=all" class="<?= $filter === 'all' ? 'btn btn-primary' : 'btn' ?>">All</a>
            <a href="?m=investors&filter=me" class="<?= $filter === 'me' ? 'btn btn-primary' : 'btn' ?>">Me</a>
            <a href="?m=investors&filter=other" class="<?= $filter === 'other' ? 'btn btn-primary' : 'btn' ?>">Other</a>
            <form method="get" style="margin-left: auto; display: flex; gap: 0.5rem;">
                <input type="hidden" name="m" value="investors">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search..." style="width: 150px;">
                <button type="submit" class="btn">Search</button>
            </form>
        </div>
        
        <div class="card" style="margin-bottom: 1rem;">
            <h3>Add Investor</h3>
            <form method="post" action="?m=investors" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                <input type="hidden" name="csrf_token" value="<?= $this->csrf() ?>">
                <input type="hidden" name="action" value="add">
                <input type="text" name="investor_name" placeholder="Name" required style="flex: 1; min-width: 120px;">
                <input type="number" step="0.01" name="starting_capital" placeholder="Capital" required style="width: 120px;">
                <input type="number" step="0.01" name="loss_carryover" placeholder="Loss" value="0" style="width: 80px;">
                <input type="text" name="qr_code" placeholder="QR/Bank" style="width: 140px;">
                <button type="submit" class="btn btn-success">Add</button>
            </form>
        </div>
        
        <form method="post" action="?m=investors">
            <input type="hidden" name="csrf_token" value="<?= $this->csrf() ?>">
            <input type="hidden" name="action" value="recalc">
            <button type="submit" class="btn btn-primary" style="margin-bottom: 1rem;">Recalculate All</button>
        </form>
        
        <div class="card">
            <h3>Investors (<?= $data['count'] ?>)</h3>
            <div style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Capital</th>
                        <th>Share</th>
                        <th>Profit</th>
                        <th>Fee</th>
                        <th>Net</th>
                        <th>End</th>
                        <th>QR</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['investors'] as $inv): ?>
                    <tr>
                        <form method="post" action="?m=investors">
                        <input type="hidden" name="csrf_token" value="<?= $this->csrf() ?>">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="update_id" value="<?= $inv['id'] ?>">
                        <td><?= $inv['id'] ?></td>
                        <td><input type="text" name="investor_name" value="<?= htmlspecialchars($inv['investor_name']) ?>" required style="width: 100px;"></td>
                        <td><input type="number" step="0.01" name="starting_capital" value="<?= $inv['starting_capital'] ?>" style="width: 80px;"></td>
                        <td><?= number_format($inv['share_percent'] * 100, 2) ?>%</td>
                        <td>$<?= number_format($inv['individual_profit'], 2) ?></td>
                        <td>$<?= number_format($inv['manager_fee'], 2) ?></td>
                        <td>$<?= number_format($inv['net_profit'], 2) ?></td>
                        <td>$<?= number_format($inv['ending_capital'], 2) ?></td>
                        <td><input type="text" name="qr_code" value="<?= htmlspecialchars($inv['qr_code']) ?>" style="width: 80px;"></td>
                        <td>
                            <button type="submit" class="btn btn-primary btn-sm">Save</button>
                        </form>
                        <form method="post" action="?m=investors" style="display: inline;">
                            <input type="hidden" name="csrf_token" value="<?= $this->csrf() ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="delete_id" value="<?= $inv['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Delete?')">Del</button>
                        </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            
            <?php if ($data['pages'] > 1): ?>
            <div class="pagination" style="margin-top: 1rem;">
                <?php for ($i = 1; $i <= $data['pages']; $i++): ?>
                <a href="?m=investors&page=<?= $i ?>&filter=<?= $filter ?>&search=<?= urlencode($search) ?>" class="<?= $i === $page ? 'btn btn-primary' : 'btn' ?>"><?= $i ?></a>
                <?php endfor; ?>
            </div>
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
            <a href="pages/logout.php">Logout</a>
        </div><?php
    }
    
    private function fetchInvestors($filter, $search, $sort, $page) {
        $username = $_SESSION['username'] ?? '';
        $offset = ($page - 1) * $this->per_page;
        
        $where = [];
        $params = [];
        
        if ($filter === 'me') {
            $where[] = "investor_name = ?";
            $params[] = $username;
        } elseif ($filter === 'other') {
            $where[] = "investor_name != ?";
            $params[] = $username;
        }
        
        if ($search) {
            $where[] = "(investor_name LIKE ? OR qr_code LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        
        $where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '1=1';
        
        $count_sql = "SELECT COUNT(*) as cnt FROM investor_allocations $where_clause";
        $count_stmt = $this->pdo->prepare($count_sql);
        $count_stmt->execute($params);
        $total = $count_stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
        
        $valid_sorts = ['id', 'investor_name', 'starting_capital', 'individual_profit'];
        if (!in_array($sort, $valid_sorts)) $sort = 'id';
        
        $sql = "SELECT * FROM investor_allocations $where_clause ORDER BY $sort DESC LIMIT $offset, {$this->per_page}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $investors = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return [
            'investors' => $investors,
            'count' => $total,
            'pages' => ceil($total / $this->per_page)
        ];
    }
    
    public function __construct($pdo = null, $config = []) {
        parent::__construct($pdo, $config);
    }
}