<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();

$csrf = generateCSRF();
$investor = $_GET['investor'] ?? '';
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-d');

function generateInvoicePDF($invoice) {
    $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Invoice #' . $invoice['id'] . '</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 40px; max-width: 800px; margin: 0 auto; }
        .header { display: flex; justify-content: space-between; margin-bottom: 40px; }
        .company { font-size: 24px; font-weight: bold; }
        .invoice-title { font-size: 32px; color: #2563eb; }
        .details { margin-bottom: 30px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f9fa; }
        .total { font-size: 20px; font-weight: bold; }
        .footer { margin-top: 40px; text-align: center; color: #666; font-size: 12px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="company">PAMM</div>
        <div class="invoice-title">INVOICE</div>
    </div>
    <div class="details">
        <p><strong>Invoice #:</strong> INV-' . str_pad($invoice['id'], 6, '0', STR_PAD_LEFT) . '</p>
        <p><strong>Date:</strong> ' . $invoice['invoice_date'] . '</p>
        <p><strong>Investor:</strong> ' . htmlspecialchars($invoice['investor_name']) . '</p>
    </div>
    <table>
        <tr>
            <th>Description</th>
            <th>Amount (USD)</th>
            <th>Amount (MYR)</th>
        </tr>
        <tr>
            <td>Starting Balance</td>
            <td>$' . number_format($invoice['starting_balance'], 2) . '</td>
            <td>RM' . number_format($invoice['starting_balance'] * 4.2, 2) . '</td>
        </tr>
        <tr>
            <td>Gross Profit</td>
            <td>$' . number_format($invoice['gross_profit'], 2) . '</td>
            <td>RM' . number_format($invoice['gross_profit'] * 4.2, 2) . '</td>
        </tr>
        <tr>
            <td>Manager Fee (20%)</td>
            <td>-$' . number_format($invoice['manager_fee'], 2) . '</td>
            <td>-RM' . number_format($invoice['manager_fee'] * 4.2, 2) . '</td>
        </tr>
        <tr>
            <td>Net Profit</td>
            <td>$' . number_format($invoice['net_profit'], 2) . '</td>
            <td>RM' . number_format($invoice['net_profit'] * 4.2, 2) . '</td>
        </tr>
        <tr>
            <td>Cash Payout</td>
            <td class="total">$' . number_format($invoice['payout_usd'], 2) . '</td>
            <td class="total">RM' . number_format($invoice['payout_myr'], 2) . '</td>
        </tr>
    </table>
    <div class="footer">
        <p>Generated on ' . date('Y-m-d H:i:s') . '</p>
        <p>PAMM - Professional Asset Management</p>
    </div>
</body>
</html>';
    return $html;
}

$investors = $pdo->query("SELECT DISTINCT investor_name FROM investor_allocations ORDER BY investor_name")->fetchAll(PDO::FETCH_COLUMN);

$where = "invoice_date BETWEEN ? AND ?";
$params = [$date_from, $date_to];

if ($investor) {
    $where .= " AND investor_name = ?";
    $params[] = $investor;
}

$stmt = $pdo->prepare("SELECT * FROM invoices WHERE $where ORDER BY invoice_date DESC");
$stmt->execute($params);
$invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = 'Invalid request';
        header('Location: invoices.php');
        exit;
    }
    
    if (isset($_POST['create_invoice'])) {
        $inv_name = $_POST['investor_name'];
        $inv_date = $_POST['invoice_date'];
        
        $stmt = $pdo->prepare("SELECT * FROM investor_allocations WHERE investor_name = ?");
        $stmt->execute([$inv_name]);
        $inv = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$inv) {
            $_SESSION['error'] = 'Investor not found';
        } else {
            $stmt = $pdo->prepare("SELECT rate_to_usd FROM currency_rates WHERE currency_code = 'MYR'");
            $stmt->execute();
            $myr = $stmt->fetch(PDO::FETCH_ASSOC);
            $myr_rate = $myr['rate_to_usd'] ?? 4.2;
            
            $stmt = $pdo->prepare("INSERT INTO invoices 
                (investor_name, invoice_date, starting_balance, gross_profit, manager_fee, net_profit, payout_usd, payout_myr) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $inv_name, $inv_date, $inv['starting_capital'], $inv['individual_profit'],
                $inv['manager_fee'], $inv['net_profit'], $inv['cash_payout'], $inv['cash_payout'] * $myr_rate
            ]);
            logAudit($pdo, $_SESSION['user_id'], 'Create Invoice', 'Created invoice for: ' . $inv_name);
            $_SESSION['success'] = 'Invoice created';
        }
    } elseif (isset($_POST['delete_id'])) {
        $stmt = $pdo->prepare("DELETE FROM invoices WHERE id = ?");
        $stmt->execute([$_POST['delete_id']]);
        logAudit($pdo, $_SESSION['user_id'], 'Delete Invoice', 'Deleted invoice ID: ' . $_POST['delete_id']);
        $_SESSION['success'] = 'Invoice deleted';
    } elseif (isset($_POST['download_pdf'])) {
        $stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ?");
        $stmt->execute([$_POST['download_pdf']]);
        $inv = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($inv) {
            $html = generateInvoicePDF($inv);
            header('Content-Type: text/html');
            header('Content-Disposition: attachment; filename="invoice_' . $inv['id'] . '.html"');
            echo $html;
            exit;
        }
    }
    header('Location: invoices.php?investor=' . urlencode($investor) . '&date_from=' . $date_from . '&date_to=' . $date_to);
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
    <title><?= t('invoices') ?> - PAMM</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
    .invoice-actions { display: flex; gap: 0.5rem; flex-wrap: wrap; }
    .invoice-card { border-left: 4px solid var(--primary); }
    .invoice-status { display: inline-block; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.75rem; }
    .invoice-status.pending { background: #fef3c7; color: #92400e; }
    .invoice-status.paid { background: #dcfce7; color: #166534; }
    </style>
</head>
<body>
    <div class="container">
        <div class="nav">
            <a href="dashboard.php"><?= t('dashboard') ?></a>
            <a href="investors.php"><?= t('investors') ?></a>
            <a href="wallet.php"><?= t('wallet') ?></a>
            <a href="invoices.php" class="active"><?= t('invoices') ?></a>
            <a href="withdrawals.php"><?= t('withdrawals') ?></a>
            <a href="reports.php"><?= t('reports') ?></a>
            <a href="settings.php"><?= t('settings') ?></a>
            <a href="?theme=<?= $theme == 'light' ? 'dark' : 'light' ?>">🌙</a>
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
        
        <h2><?= t('invoices') ?></h2>
        
        <div class="card" style="margin-bottom: 1rem;">
            <h3>Create Invoice</h3>
            <form method="post" style="display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: flex-end;">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <input type="hidden" name="create_invoice" value="1">
                <div class="form-group">
                    <label>Investor</label>
                    <select name="investor_name" required>
                        <option value="">-- Select --</option>
                        <?php foreach ($investors as $name): ?>
                        <option value="<?= $name ?>" <?= $investor === $name ? 'selected' : '' ?>><?= $name ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="invoice_date" value="<?= date('Y-m-d') ?>" required>
                </div>
                <button type="submit" class="btn btn-primary">Generate</button>
            </form>
        </div>
        
        <div class="filter-bar">
            <form method="get" style="display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center;">
                <select name="investor" onchange="this.form.submit()" style="width: auto;">
                    <option value="">All Investors</option>
                    <?php foreach ($investors as $name): ?>
                    <option value="<?= $name ?>" <?= $investor === $name ? 'selected' : '' ?>><?= $name ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="date" name="date_from" value="<?= $date_from ?>" onchange="this.form.submit()">
                <span>to</span>
                <input type="date" name="date_to" value="<?= $date_to ?>" onchange="this.form.submit()">
            </form>
        </div>
        
        <div class="card">
            <h3>Invoice List (<?= count($invoices) ?>)</h3>
            
            <?php if ($invoices): ?>
            <div style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Investor</th>
                        <th>Starting</th>
                        <th>Gross</th>
                        <th>Fee</th>
                        <th>Net</th>
                        <th>Payout USD</th>
                        <th>Payout MYR</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($invoices as $inv): ?>
                    <tr class="invoice-card">
                        <td><?= $inv['id'] ?></td>
                        <td><?= $inv['invoice_date'] ?></td>
                        <td><?= htmlspecialchars($inv['investor_name']) ?></td>
                        <td><?= formatCurrency($inv['starting_balance']) ?></td>
                        <td><?= formatCurrency($inv['gross_profit']) ?></td>
                        <td><?= formatCurrency($inv['manager_fee']) ?></td>
                        <td><?= formatCurrency($inv['net_profit']) ?></td>
                        <td><?= formatCurrency($inv['payout_usd']) ?></td>
                        <td>RM<?= number_format($inv['payout_myr'], 2) ?></td>
                        <td><span class="invoice-status <?= $inv['status'] ?>"><?= $inv['status'] ?></span></td>
                        <td class="invoice-actions">
                            <form method="post" style="display: inline;">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <input type="hidden" name="download_pdf" value="<?= $inv['id'] ?>">
                                <button type="submit" class="btn btn-secondary btn-sm">PDF</button>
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
            <?php else: ?>
            <p>No invoices found</p>
            <?php endif; ?>
        </div>
        
        <div class="card" style="margin-top: 1rem;">
            <h3>Quick Print</h3>
            <p>Click "PDF" button to generate a printable invoice HTML file that opens in your browser. Print to PDF or directly to paper.</p>
        </div>
    </div>
</body>
</html>