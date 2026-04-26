<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();

$csrf = generateCSRF();
$filter = $_GET['filter'] ?? 'all';
$search = trim($_GET['search'] ?? '');
$sort = $_GET['sort'] ?? 'id';
$order = $_GET['order'] ?? 'DESC';

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

$valid_sorts = ['id', 'investor_name', 'starting_capital', 'individual_profit', 'manager_fee', 'net_profit', 'ending_capital', 'share_percent'];
if (!in_array($sort, $valid_sorts)) $sort = 'id';
$order_dir = $order === 'ASC' ? 'ASC' : 'DESC';
$sort = preg_replace('/[^a-z_]/', '', $sort);

$username = $_SESSION['username'];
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

$where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$count_sql = "SELECT COUNT(*) as cnt FROM investor_allocations $where_clause";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_investors = $count_stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
$total_pages = ceil($total_investors / $per_page);

$sql = "SELECT * FROM investor_allocations $where_clause ORDER BY $sort $order_dir LIMIT $offset, $per_page";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$investors = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = 'Invalid request';
        header('Location: investors.php');
        exit;
    }
    
    if (isset($_POST['add_investor'])) {
        $stmt = $pdo->prepare("INSERT INTO investor_allocations 
            (investor_name, starting_capital, loss_carryover, qr_code) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            trim($_POST['investor_name']),
            floatval($_POST['starting_capital']),
            floatval($_POST['loss_carryover'] ?? 0),
            $_POST['qr_code'] ?? ''
        ]);
        recalcAll($pdo);
        logAudit($pdo, $_SESSION['user_id'], 'Add Investor', 'Added: ' . $_POST['investor_name']);
        $_SESSION['success'] = 'Investor added';
    } elseif (isset($_POST['recalc'])) {
        recalcAll($pdo);
        logAudit($pdo, $_SESSION['user_id'], 'Recalculate', 'Manual recalculation');
        $_SESSION['success'] = 'Recalculated';
    } elseif (isset($_POST['delete_id'])) {
        $stmt = $pdo->prepare("DELETE FROM investor_allocations WHERE id = ?");
        $stmt->execute([$_POST['delete_id']]);
        recalcAll($pdo);
        logAudit($pdo, $_SESSION['user_id'], 'Delete Investor', 'Deleted ID: ' . $_POST['delete_id']);
        $_SESSION['success'] = 'Investor deleted';
    } elseif (isset($_POST['update_id'])) {
        $stmt = $pdo->prepare("UPDATE investor_allocations SET 
            investor_name = ?, starting_capital = ?, loss_carryover = ?, 
            reinvest_amount = ?, cash_payout = ?, fee_collected = ?, qr_code = ? WHERE id = ?");
        $stmt->execute([
            $_POST['investor_name'], floatval($_POST['starting_capital']), floatval($_POST['loss_carryover']),
            floatval($_POST['reinvest_amount']), floatval($_POST['cash_payout']), floatval($_POST['fee_collected']), $_POST['qr_code'],
            $_POST['update_id']
        ]);
        recalcAll($pdo);
        logAudit($pdo, $_SESSION['user_id'], 'Update Investor', 'Updated: ' . $_POST['investor_name']);
        $_SESSION['success'] = 'Investor updated';
    } elseif (isset($_POST['export_selected'])) {
        $selected = $_POST['selected'] ?? [];
        if (empty($selected)) {
            $_SESSION['error'] = 'No investors selected';
        } else {
            $ids = array_map('intval', $selected);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("SELECT * FROM investor_allocations WHERE id IN ($placeholders)");
            $stmt->execute($ids);
            $export = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="investors_export.csv"');
            $out = fopen('php://output', 'w');
            fputcsv($out, array_keys($export[0] ?? []));
            foreach ($export as $row) fputcsv($out, $row);
            fclose($out);
            exit;
        }
    }
    header('Location: investors.php?filter=' . $filter . '&search=' . urlencode($search) . '&sort=' . $sort);
    exit;
}

$error = $_SESSION['error'] ?? null;
$success = $_SESSION['success'] ?? null;
unset($_SESSION['error'], $_SESSION['success']);
?>
<!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Investors - PAMM</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
    .search-box { display: flex; gap: 0.5rem; margin-bottom: 1rem; }
    .search-box input { flex: 1; }
    .sort-header { cursor: pointer; }
    .sort-header:hover { background: var(--border); }
    .selected-row { background: rgba(37, 99, 235, 0.1); }
    </style>
</head>
<body>
    <div class="container">
        <div class="nav">
            <a href="dashboard.php"><?= t('dashboard') ?></a>
            <a href="investors.php" class="active"><?= t('investors') ?></a>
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
            <a href="?filter=all&search=<?= urlencode($search) ?>&sort=<?= $sort ?>" class="<?= $filter === 'all' ? 'btn btn-primary' : 'btn' ?>">All</a>
            <a href="?filter=me&search=<?= urlencode($search) ?>&sort=<?= $sort ?>" class="<?= $filter === 'me' ? 'btn btn-primary' : 'btn' ?>">Me</a>
            <a href="?filter=other&search=<?= urlencode($search) ?>&sort=<?= $sort ?>" class="<?= $filter === 'other' ? 'btn btn-primary' : 'btn' ?>">Other</a>
            <form method="get" class="search-box" style="margin-left: auto;">
                <input type="hidden" name="filter" value="<?= $filter ?>">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search investors...">
                <button type="submit" class="btn">Search</button>
            </form>
        </div>
        
        <div class="card" style="margin-bottom: 1rem;">
            <h3><?= t('add_investor') ?></h3>
            <form method="post" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <input type="hidden" name="add_investor" value="1">
                <input type="text" name="investor_name" placeholder="Name" required style="flex: 1; min-width: 120px;">
                <input type="number" step="0.01" name="starting_capital" placeholder="Capital" required style="width: 120px;">
                <input type="number" step="0.01" name="loss_carryover" placeholder="Loss" value="0" style="width: 80px;">
                <input type="text" name="qr_code" placeholder="QR/Bank" style="width: 140px;">
                <button type="submit" class="btn btn-success">Add</button>
            </form>
        </div>
        
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <input type="hidden" name="recalc" value="1">
            <button type="submit" class="btn btn-primary" style="margin-bottom: 1rem;">🔄 Recalculate All</button>
        </form>
        
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <h3>Investor Allocation Table (<?= count($investors) ?>/<?= $total_investors ?>)</h3>
                <form method="post" style="display: inline;">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <input type="hidden" name="export_selected" value="1">
                    <input type="hidden" name="selected[]" value="">
                    <button type="submit" class="btn btn-secondary btn-sm">Export Selected</button>
                </form>
            </div>
            
            <div style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th style="width: 30px;"><input type="checkbox" onclick="document.querySelectorAll('.sel-chk').forEach(c=>c.checked=this.checked)"></th>
                        <th class="sort-header" onclick="window.location.href='?filter=<?= $filter ?>&search=<?= urlencode($search) ?>&sort=id&order=<?= $sort==='id'&&$order==='DESC'?'ASC':'DESC' ?>'">ID <?= $sort==='id'?($order==='DESC'?'↓':'↑'):'' ?></th>
                        <th class="sort-header" onclick="window.location.href='?filter=<?= $filter ?>&search=<?= urlencode($search) ?>&sort=investor_name&order=<?= $sort==='investor_name'&&$order==='DESC'?'ASC':'DESC' ?>'">Name <?= $sort==='investor_name'?($order==='DESC'?'↓':'↑'):'' ?></th>
                        <th>Capital</th>
                        <th>Loss</th>
                        <th class="sort-header" onclick="window.location.href='?filter=<?= $filter ?>&search=<?= urlencode($search) ?>&sort=starting_capital&order=<?= $sort==='starting_capital'&&$order==='DESC'?'ASC':'DESC' ?>'">Share <?= $sort==='starting_capital'?($order==='DESC'?'↓':'↑'):'' ?></th>
                        <th class="sort-header" onclick="window.location.href='?filter=<?= $filter ?>&search=<?= urlencode($search) ?>&sort=individual_profit&order=<?= $sort==='individual_profit'&&$order==='DESC'?'ASC':'DESC' ?>'">Profit <?= $sort==='individual_profit'?($order==='DESC'?'↓':'↑'):'' ?></th>
                        <th>Fee</th>
                        <th>Net</th>
                        <th>Reinvest</th>
                        <th>Cash</th>
                        <th>End</th>
                        <th>QR</th>
                        <th>Coll</th>
                        <th>Unpaid</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($investors as $inv): ?>
                    <tr>
                        <td><input type="checkbox" name="selected[]" value="<?= $inv['id'] ?>" class="sel-chk"></td>
                        <td><?= $inv['id'] ?></td>
                        <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                        <input type="hidden" name="update_id" value="<?= $inv['id'] ?>">
                        <td><input type="text" name="investor_name" value="<?= htmlspecialchars($inv['investor_name']) ?>" required style="width: 100px;"></td>
                        <td><input type="number" step="0.01" name="starting_capital" value="<?= $inv['starting_capital'] ?>" style="width: 80px;"></td>
                        <td><input type="number" step="0.01" name="loss_carryover" value="<?= $inv['loss_carryover'] ?>" style="width: 60px;"></td>
                        <td><?= number_format($inv['share_percent'] * 100, 2) ?>%</td>
                        <td>$<?= number_format($inv['individual_profit'], 2) ?></td>
                        <td>$<?= number_format($inv['manager_fee'], 2) ?></td>
                        <td>$<?= number_format($inv['net_profit'], 2) ?></td>
                        <td><input type="number" step="0.01" name="reinvest_amount" value="<?= $inv['reinvest_amount'] ?>" style="width: 60px;"></td>
                        <td><input type="number" step="0.01" name="cash_payout" value="<?= $inv['cash_payout'] ?>" style="width: 60px;"></td>
                        <td>$<?= number_format($inv['ending_capital'], 2) ?></td>
                        <td><input type="text" name="qr_code" value="<?= htmlspecialchars($inv['qr_code']) ?>" style="width: 80px;"></td>
                        <td><input type="number" step="0.01" name="fee_collected" value="<?= $inv['fee_collected'] ?>" style="width: 60px;"></td>
                        <td>$<?= number_format($inv['unpaid_fee'], 2) ?></td>
                        <td>
                            <button type="submit" class="btn btn-primary btn-sm">Save</button>
                        </form>
                        <form method="post" style="display: inline;">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <input type="hidden" name="delete_id" value="<?= $inv['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Delete?')">Del</button>
                        </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            
            <?php if ($total_pages > 1): ?>
            <div class="pagination" style="margin-top: 1rem;">
                <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>&filter=<?= $filter ?>&search=<?= urlencode($search) ?>&sort=<?= $sort ?>" class="btn">← Prev</a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 3); $i <= min($total_pages, $page + 3); $i++): ?>
                <a href="?page=<?= $i ?>&filter=<?= $filter ?>&search=<?= urlencode($search) ?>&sort=<?= $sort ?>" class="<?= $i === $page ? 'btn btn-primary' : 'btn' ?>"><?= $i ?></a>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                <a href="?page=<?= $page + 1 ?>&filter=<?= $filter ?>&search=<?= urlencode($search) ?>&sort=<?= $sort ?>" class="btn">Next →</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>