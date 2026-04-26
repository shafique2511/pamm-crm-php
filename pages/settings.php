<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();

$csrf = generateCSRF();
$tab = $_GET['tab'] ?? 'general';

function getNavItems() {
    $role = $_SESSION['role'] ?? 'investor';
    $items = [
        'general' => ['label' => 'General', 'icon' => '⚙️'],
        'branding' => ['label' => 'Branding', 'icon' => '🎨'],
        'currency' => ['label' => 'Currency', 'icon' => '💱'],
    ];
    
    if ($role === 'admin') {
        $items['security'] = ['label' => 'Security', 'icon' => '🔐'];
        $items['email'] = ['label' => 'Email', 'icon' => '📧'];
    }
    
    return $items;
}

function isAdmin() {
    return ($_SESSION['role'] ?? '') === 'admin';
}

function isManager() {
    return in_array($_SESSION['role'] ?? '', ['admin', 'manager']);
}

$nav_items = getNavItems();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = 'Invalid request';
        header('Location: settings.php?tab=' . $tab);
        exit;
    }
    
    if (isset($_POST['save_general'])) {
        if (!isManager()) {
            $_SESSION['error'] = 'Permission denied';
        } else {
            updateSetting($pdo, 'company_name', $_POST['company_name'] ?? 'PAMM');
            updateSetting($pdo, 'fee_rate', $_POST['fee_rate'] ?? 20);
            updateSetting($pdo, 'timezone', $_POST['timezone'] ?? 'Asia/Kuala_Lumpur');
            logAudit($pdo, $_SESSION['user_id'], 'Settings', 'Updated general settings');
            $_SESSION['success'] = 'Settings saved';
        }
        header('Location: settings.php?tab=' . $tab);
        exit;
    }
    
    if (isset($_POST['save_branding'])) {
        if (!isAdmin()) {
            $_SESSION['error'] = 'Admin access required';
        } else {
            updateSetting($pdo, 'company_name', $_POST['company_name'] ?? '');
            updateSetting($pdo, 'company_logo', $_POST['company_logo'] ?? '');
            updateSetting($pdo, 'primary_color', $_POST['primary_color'] ?? '#2563eb');
            logAudit($pdo, $_SESSION['user_id'], 'Settings', 'Updated branding');
            $_SESSION['success'] = 'Branding saved';
        }
        header('Location: settings.php?tab=' . $tab);
        exit;
    }
    
    if (isset($_POST['save_currency'])) {
        if (!isAdmin()) {
            $_SESSION['error'] = 'Admin access required';
        } else {
            $codes = ['USD', 'MYR', 'EUR', 'GBP', 'SGD'];
            foreach ($codes as $code) {
                if (!empty($_POST['rate_' . $code])) {
                    $stmt = $pdo->prepare("INSERT INTO currency_rates (currency_code, rate_to_usd) VALUES (?, ?) ON DUPLICATE KEY UPDATE rate_to_usd = ?");
                    $stmt->execute([$code, $_POST['rate_' . $code], $_POST['rate_' . $code]);
                }
            }
            logAudit($pdo, $_SESSION['user_id'], 'Settings', 'Updated currency rates');
            $_SESSION['success'] = 'Currency rates saved';
        }
        header('Location: settings.php?tab=' . $tab);
        exit;
    }
    
    if (isset($_POST['save_security'])) {
        if (!isAdmin()) {
            $_SESSION['error'] = 'Admin access required';
        } else {
            updateSetting($pdo, 'allow_investor_signup', isset($_POST['allow_signup']) ? '1' : '0');
            updateSetting($pdo, 'require_2fa', isset($_POST['require_2fa']) ? '1' : '0');
            updateSetting($pdo, 'session_timeout', $_POST['session_timeout'] ?? 3600);
            logAudit($pdo, $_SESSION['user_id'], 'Settings', 'Updated security settings');
            $_SESSION['success'] = 'Security settings saved';
        }
        header('Location: settings.php?tab=' . $tab);
        exit;
    }
}

function getCurrencies($pdo) {
    $stmt = $pdo->query("SELECT * FROM currency_rates ORDER BY currency_code");
    $rates = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $rates[$row['currency_code']] = $row['rate_to_usd'];
    }
    return $rates;
}

$currencies = getCurrencies($pdo);
$error = $_SESSION['error'] ?? null;
$success = $_SESSION['success'] ?? null;
unset($_SESSION['error'], $_SESSION['success']);
?>