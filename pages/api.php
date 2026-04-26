<?php
require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

$api_key = $_SERVER['HTTP_X_API_KEY'] ?? '';
$api_secret = $_SERVER['HTTP_X_API_SECRET'] ?? '';

if (empty($api_key) || empty($api_secret)) {
    http_response_code(401);
    echo json_encode(['error' => 'API key required']);
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM api_keys WHERE api_key = ? AND api_secret = ? AND is_active = 1");
$stmt->execute([$api_key, $api_secret]);
$key = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$key) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid API key']);
    exit;
}

switch ($action) {
    case 'investors':
        if ($method !== 'GET') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            exit;
        }
        
        $filter = $_GET['filter'] ?? 'all';
        $params = [];
        
        if ($filter === 'me') {
            $where = "investor_name = ?";
            $params[] = $key['user_id'];
        } else {
            $where = '1=1';
        }
        
        $stmt = $pdo->prepare("SELECT * FROM investor_allocations WHERE $where ORDER BY id");
        $stmt->execute($params);
        $investors = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $investors, 'count' => count($investors)]);
        break;
        
    case 'performance':
        if ($method !== 'GET') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            exit;
        }
        
        $days = intval($_GET['days'] ?? 30);
        if ($days > 365) $days = 365;
        $stmt = $pdo->prepare("SELECT * FROM broker_log ORDER BY log_date DESC LIMIT ?");
        $stmt->bindValue(1, $days, PDO::PARAM_INT);
        $stmt->execute();
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $broker = $pdo->query("SELECT balance FROM broker_balance ORDER BY recorded_at DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true, 
            'current_balance' => floatval($broker['balance'] ?? 0),
            'history' => $logs
        ]);
        break;
        
    case 'wallet':
        if ($method !== 'GET') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            exit;
        }
        
        $stmt = $pdo->query("SELECT * FROM manager_wallet ORDER BY id DESC LIMIT 10");
        $wallet = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'data' => $wallet]);
        break;
        
    case 'stats':
        $total_capital = $pdo->query("SELECT COALESCE(SUM(starting_capital), 0) FROM investor_allocations")->fetchColumn();
        $total_investors = $pdo->query("SELECT COUNT(*) FROM investor_allocations")->fetchColumn();
        $broker = $pdo->query("SELECT balance FROM broker_balance ORDER BY recorded_at DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'stats' => [
                'broker_balance' => floatval($broker['balance'] ?? 0),
                'total_capital' => floatval($total_capital),
                'total_investors' => intval($total_investors),
                'roi' => $total_capital > 0 ? (($broker['balance'] - $total_capital) / $total_capital) * 100 : 0
            ]
        ]);
        break;
        
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Unknown action', 'available' => ['investors', 'performance', 'wallet', 'stats']]);
}
?>