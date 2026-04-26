<?php
require_once __DIR__ . '/../includes/config.php';
if (!isLoggedIn()) { header('Location: index.php'); exit; }

$user = $_SESSION['username'];

$stmt = $pdo->prepare("SELECT * FROM messages WHERE to_user = ? OR from_user = ? ORDER BY id DESC");
$stmt->execute([$user, $user]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $stmt = $pdo->prepare("INSERT INTO messages (from_user, to_user, message) VALUES (?, ?, ?)");
    $stmt->execute([$user, $_POST['to_user'], $_POST['message']]);
    header('Location: messages.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read'])) {
    $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ?");
    $stmt->execute([$_POST['mark_read']]);
    header('Location: messages.php');
    exit;
}

$users = $pdo->query("SELECT username FROM users")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - PAMM</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <div class="nav">
            <a href="dashboard.php">Dashboard</a>
            <a href="investors.php">Investors</a>
            <a href="wallet.php">Wallet</a>
            <a href="invoices.php">Invoices</a>
            <a href="settings.php">Settings</a>
            <a href="security.php">Security</a>
            <a href="documents.php">Documents</a>
            <a href="messages.php" class="active">Messages</a>
            <a href="benchmark.php">Benchmark</a>
            <a href="api.php">API</a>
            <a href="?theme=<?= $theme == 'light' ? 'dark' : 'light' ?>">🌙</a>
            <a href="logout.php">Logout</a>
        </div>
        
        <h2>In-app Messaging</h2>
        
        <div class="card" style="margin-bottom: 20px;">
            <h3>Send Message</h3>
            <form method="post">
                <input type="hidden" name="send_message" value="1">
                <div class="form-group">
                    <label>To</label>
                    <select name="to_user" required>
                        <?php foreach ($users as $u): if ($u !== $user): ?>
                        <option value="<?= $u ?>"><?= $u ?></option>
                        <?php endif; endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Message</label>
                    <textarea name="message" rows="3" required></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Send</button>
            </form>
        </div>
        
        <div class="card">
            <h3>Messages</h3>
            <table>
                <thead>
                    <tr>
                        <th>From</th>
                        <th>To</th>
                        <th>Message</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($messages as $m): ?>
                    <tr>
                        <td><?= $m['from_user'] ?></td>
                        <td><?= $m['to_user'] ?></td>
                        <td><?= htmlspecialchars($m['message']) ?></td>
                        <td><?= $m['is_read'] ? 'Read' : 'Unread' ?></td>
                        <td><?= date('Y-m-d H:i', strtotime($m['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>