if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_lifetime' => 3600,
        'cookie_secure' => isset($_SERVER['HTTPS']),
        'cookie_httponly' => true,
        'cookie_samesite' => 'Strict',
        'use_strict_mode' => true,
        'use_only_cookies' => true
    ]);
}

ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? 1 : 0);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Strict');

$host = 'localhost';
$dbname = 'pamm_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
    $pdo->exec("SET NAMES utf8mb4");
} catch (PDOException $e) {
    http_response_code(500);
    die("Database connection failed: " . $e->getMessage());
}

define('SESSION_TIMEOUT', 3600);
define('CSRF_TOKEN_LENGTH', 32);

function isLoggedIn() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['login_time'])) {
        return false;
    }
    if (time() - $_SESSION['login_time'] > SESSION_TIMEOUT) {
        session_unset();
        session_destroy();
        return false;
    }
    $_SESSION['login_time'] = time();
    $_SESSION['ip'] = $_SERVER['REMOTE_ADDR'] ?? '';
    return true;
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function isAdmin() {
    return isLoggedIn() && ($_SESSION['role'] ?? '') === 'admin';
}

function isManager() {
    return isLoggedIn() && in_array($_SESSION['role'] ?? '', ['admin', 'manager']);
}

function canEditInvestors() {
    return isManager();
}

function canViewAllInvestors() {
    return isManager();
}

function getSetting($pdo, $key, $default = null) {
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? $row['setting_value'] : $default;
}

function updateSetting($pdo, $key, $value) {
    $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
    $stmt->execute([$key, $value, $value]);
}

function generateCSRF() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(CSRF_TOKEN_LENGTH));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRF($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

$theme = getSetting($pdo, 'theme', 'light');
$lang = getSetting($pdo, 'language', 'en');

if (isset($_GET['theme']) && in_array($_GET['theme'], ['light', 'dark'])) {
    updateSetting($pdo, 'theme', $_GET['theme']);
    $url = preg_replace('/[?&]theme=(light|dark)/', '', $_SERVER['REQUEST_URI']);
    $url = $url ?: '?m=dashboard';
    header('Location: ' . $url);
    exit;
}

if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'my'])) {
    updateSetting($pdo, 'language', $_GET['lang']);
    $url = preg_replace('/[?&]lang=(en|my)/', '', $_SERVER['REQUEST_URI']);
    $url = $url ?: '?m=dashboard';
    header('Location: ' . $url);
    exit;
}

$translations = [
    'en' => [
        'dashboard' => 'Dashboard', 'investors' => 'Investors', 'wallet' => 'Wallet',
        'invoices' => 'Invoices', 'withdrawals' => 'Withdrawals', 'ib' => 'IB Referrals',
        'groups' => 'Groups', 'fee_tiers' => 'Fee Tiers', 'transfers' => 'Transfers',
        'audit' => 'Audit Logs', 'performance' => 'Performance', 'reports' => 'Reports',
        'export' => 'Export', 'settings' => 'Settings', 'security' => 'Security',
        'documents' => 'Documents', 'messages' => 'Messages', 'benchmark' => 'Benchmark',
        'api' => 'API', 'logout' => 'Logout', 'login' => 'Login',
        'broker_balance' => 'Broker Balance', 'total_capital' => 'Total Capital',
        'total_profit' => 'Total Profit', 'unpaid_fee' => 'Unpaid Fee',
        'roi' => 'ROI', 'reconciliation' => 'Reconciliation',
        'add_investor' => 'Add Investor', 'save' => 'Save', 'delete' => 'Delete',
        'approve' => 'Approve', 'reject' => 'Reject', 'pending' => 'Pending',
        'approved' => 'Approved', 'rejected' => 'Rejected', 'search' => 'Search',
        'filter' => 'Filter', 'all' => 'All', 'me' => 'Me', 'other' => 'Other',
        'profile' => 'Profile', 'welcome' => 'Welcome',
        'error' => 'Error', 'success' => 'Success', 'loading' => 'Loading...',
        'no_data' => 'No data available', 'confirm' => 'Are you sure?',
        'cancel' => 'Cancel', 'close' => 'Close', 'actions' => 'Actions',
        'date' => 'Date', 'amount' => 'Amount', 'status' => 'Status',
        'investor' => 'Investor', 'fee' => 'Fee', 'profit' => 'Profit',
        'capital' => 'Capital', 'payout' => 'Payout', 'balance' => 'Balance',
        'email' => 'Email', 'password' => 'Password', 'username' => 'Username',
        'language' => 'Language', 'currency' => 'Currency', 'tools' => 'Tools',
    ],
    'my' => [
        'dashboard' => 'Papan Pemuka', 'investors' => 'Pelabur', 'wallet' => 'Dompet',
        'invoices' => 'Invois', 'withdrawals' => 'Pengeluaran', 'ib' => 'Rujukan IB',
        'groups' => 'Kumpulan', 'fee_tiers' => 'Tahap Yuran', 'transfers' => 'Pemindahan',
        'audit' => 'Log Audit', 'performance' => 'Prestasi', 'reports' => 'Laporan',
        'export' => 'Eksport', 'settings' => 'Tetapan', 'security' => 'Keselamatan',
        'documents' => 'Dokumen', 'messages' => 'Mesej', 'benchmark' => 'Penandaarasan',
        'api' => 'API', 'logout' => 'Log Keluar', 'login' => 'Log Masuk',
        'broker_balance' => 'Baki Broker', 'total_capital' => 'Jumlah Modal',
        'total_profit' => 'Jumlah Untung', 'unpaid_fee' => 'Yuran Belum Dibayar',
        'roi' => 'ROI', 'reconciliation' => 'Penyeimbangan',
        'add_investor' => 'Tambah Pelabur', 'save' => 'Simpan', 'delete' => 'Padam',
        'approve' => 'Lulus', 'reject' => 'Tolak', 'pending' => 'Menunggu',
        'approved' => 'Diluluskan', 'rejected' => 'Ditolak', 'search' => 'Cari',
        'filter' => 'Tapis', 'all' => 'Semua', 'me' => 'Saya', 'other' => 'Lain',
        'profile' => 'Profil', 'welcome' => 'Selamat Datang',
        'error' => 'Ralat', 'success' => 'Berjaya', 'loading' => 'Memuat...',
        'no_data' => 'Tiada data', 'confirm' => 'Anda pasti?',
        'cancel' => 'Batal', 'close' => 'Tutup', 'actions' => 'Tindakan',
        'date' => 'Tarikh', 'amount' => 'Amaun', 'status' => 'Status',
        'investor' => 'Pelabur', 'fee' => 'Yuran', 'profit' => 'Untung',
        'capital' => 'Modal', 'payout' => 'Pengeluaran', 'balance' => 'Baki',
        'email' => 'Emel', 'password' => 'Kata Laluan', 'username' => 'Nama Pengguna',
        'language' => 'Bahasa', 'currency' => 'Mata Wang', 'tools' => 'Alat',
    ]
];

function t($key) {
    global $translations, $lang;
    return $translations[$lang][$key] ?? $key;
}

function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function jsonError($message, $status = 400) {
    jsonResponse(['error' => $message], $status);
}

function formatCurrency($amount, $currency = 'USD') {
    if ($currency === 'MYR') {
        return 'RM' . number_format($amount, 2);
    }
    return '$' . number_format($amount, 2);
}

function logAudit($pdo, $user_id, $action, $details) {
    $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, details) VALUES (?, ?, ?)");
    $stmt->execute([$user_id, $action, $details]);
}

function recalcAll($pdo) {
    $total_stmt = $pdo->query("SELECT SUM(starting_capital) as total FROM investor_allocations");
    $total_starting = $total_stmt->fetch(PDO::FETCH_ASSOC)['total'] ?: 0;
    
    $broker_stmt = $pdo->query("SELECT balance FROM broker_balance ORDER BY recorded_at DESC LIMIT 1");
    $broker_balance = $broker_stmt->fetch(PDO::FETCH_ASSOC)['balance'] ?? 0;
    $total_profit = $broker_balance - $total_starting;
    
    $stmt = $pdo->query("SELECT * FROM investor_allocations");
    $investors = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $pdo->beginTransaction();
    try {
        foreach ($investors as $inv) {
            $share = $total_starting > 0 ? $inv['starting_capital'] / $total_starting : 0;
            $profit = $total_profit * $share;
            $fee = $profit > 0 ? $profit * 0.20 : 0;
            $net = $profit - $fee;
            $ending = $inv['starting_capital'] + ($inv['reinvest_amount'] ?? 0);
            $unpaid = $fee - ($inv['fee_collected'] ?? 0);
            $cash = $net - ($inv['reinvest_amount'] ?? 0);
            
            $stmt = $pdo->prepare("UPDATE investor_allocations SET 
                share_percent = ?, individual_profit = ?, manager_fee = ?, net_profit = ?,
                ending_capital = ?, unpaid_fee = ?, cash_payout = ? WHERE id = ?");
            $stmt->execute([$share, $profit, $fee, $net, $ending, $unpaid, $cash, $inv['id']]);
        }
        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}

function requireModuleInit() {
    global $pdo;
    $config = [
        'theme' => getSetting($pdo, 'theme', 'light'),
        'lang' => getSetting($pdo, 'language', 'en')
    ];
    require_once __DIR__ . '/../modules/Module.php';
    require_once __DIR__ . '/../modules/ModuleLoader.php';
    ModuleLoader::init($pdo, $config);
    ModuleLoader::discover(__DIR__ . '/../modules');
}