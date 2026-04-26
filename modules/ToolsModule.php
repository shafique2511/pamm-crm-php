<?php
class ToolsModule extends Module {
    private $tools = [];
    
    public function getName() {
        return 'Tools';
    }
    
    public function getRoute() {
        return 'tools';
    }
    
    public function getNavItem() {
        return ['label' => 'Tools', 'icon' => '🔧'];
    }
    
    public function getPermissions() {
        return ['admin', 'manager'];
    }
    
    public function registerTool($name, $callback, $icon = '⚡') {
        $this->tools[strtolower($name)] = [
            'name' => $name,
            'callback' => $callback,
            'icon' => $icon
        ];
    }
    
    public function handleRequest($action) {
        $this->requireRole(['admin', 'manager']);
        
        if ($action === 'run' && isset($_POST['tool'])) {
            $toolKey = $_POST['tool'];
            
            if (isset($this->tools[$toolKey]['callback'])) {
                $cb = $this->tools[$toolKey]['callback'];
                $params = $_POST['params'] ?? [];
                call_user_func_array($cb, [$this->pdo, $params]);
                $this->success('Tool executed: ' . $toolKey, '?m=tools');
            } else {
                $this->setError('Tool not found: ' . $toolKey);
            }
        }
    }
    
    public function render($action) {
        $this->requireRole(['admin', 'manager']);
        $theme = $this->getTheme();
        $lang = $this->getLang();
        $errors = $_SESSION['error'] ?? null;
        $success = $_SESSION['success'] ?? null;
        unset($_SESSION['error'], $_SESSION['success']);
        ?><!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->getName() ?> - PAMM</title>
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
        
        <h2><?= $this->getName() ?></h2>
        
        <?php if (empty($this->tools)): ?>
        <p>No tools available</p>
        <?php else: ?>
        <div class="kpi-grid">
            <?php foreach ($this->tools as $key => $tool): ?>
            <div class="kpi-card">
                <div class="kpi-label"><?= $tool['icon'] ?> <?= htmlspecialchars($tool['name']) ?></div>
                <form method="post" action="?m=tools">
                    <input type="hidden" name="csrf_token" value="<?= $this->csrf() ?>">
                    <input type="hidden" name="tool" value="<?= $key ?>">
                    <button type="submit" class="btn btn-primary">Run</button>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="card" style="margin-top: 1rem;">
            <h3>Available Tools</h3>
            <table>
                <thead>
                    <tr>
                        <th>Tool</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($this->tools as $key => $tool): ?>
                    <tr>
                        <td><?= $tool['icon'] ?> <?= htmlspecialchars($tool['name']) ?></td>
                        <td>
                            <form method="post" action="?m=tools">
                                <input type="hidden" name="csrf_token" value="<?= $this->csrf() ?>">
                                <input type="hidden" name="tool" value="<?= $key ?>">
                                <button type="submit" class="btn btn-primary btn-sm">Execute</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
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
    
    public function __construct($pdo = null, $config = []) {
        parent::__construct($pdo, $config);
        $this->registerDefaultTools();
    }
    
    private function registerDefaultTools() {
        $this->registerTool('Recalculate All', function($pdo, $params) {
            return recalcAll($pdo);
        }, '🔄');
        
        $this->registerTool('Clear Cache', function($pdo, $params) {
            $stmt = $pdo->query("DELETE FROM settings WHERE setting_key LIKE 'cache_%'");
            return true;
        }, '🗑️');
        
        $this->registerTool('Optimize Tables', function($pdo, $params) {
            $stmt = $pdo->query("SHOW TABLES");
            while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
                $pdo->exec("OPTIMIZE TABLE " . $row[0]);
            }
            return true;
        }, '⚡');
    }
}