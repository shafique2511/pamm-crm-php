<?php
require_once __DIR__ . '/../includes/config.php';
if (!isLoggedIn()) { header('Location: index.php'); exit; }

$stmt = $pdo->query("SELECT * FROM documents ORDER BY id DESC");
$docs = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_doc'])) {
    $investor = $_POST['investor_name'];
    $doc_type = $_POST['doc_type'];
    $file_path = 'uploads/' . basename($_FILES['file']['name']);
    
    if (!is_dir('uploads')) mkdir('uploads');
    move_uploaded_file($_FILES['file']['tmp_name'], $file_path);
    
    $stmt = $pdo->prepare("INSERT INTO documents (investor_name, doc_type, file_path, uploaded_by) VALUES (?, ?, ?, ?)");
    $stmt->execute([$investor, $doc_type, $file_path, $_SESSION['user_id']]);
    header('Location: documents.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_id'])) {
    $stmt = $pdo->prepare("UPDATE documents SET status = 'approved', approved_by = ? WHERE id = ?");
    $stmt->execute([$_SESSION['user_id'], $_POST['approve_id']]);
    header('Location: documents.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_id'])) {
    $stmt = $pdo->prepare("UPDATE documents SET status = 'rejected', approved_by = ? WHERE id = ?");
    $stmt->execute([$_SESSION['user_id'], $_POST['reject_id']]);
    header('Location: documents.php');
    exit;
}

$investors = $pdo->query("SELECT investor_name FROM investor_allocations")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Documents - PAMM</title>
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
            <a href="documents.php" class="active">Documents</a>
            <a href="messages.php">Messages</a>
            <a href="benchmark.php">Benchmark</a>
            <a href="api.php">API</a>
            <a href="?theme=<?= $theme == 'light' ? 'dark' : 'light' ?>">🌙</a>
            <a href="logout.php">Logout</a>
        </div>
        
        <h2>Document Upload - KYC</h2>
        
        <div class="card" style="margin-bottom: 20px;">
            <h3>Upload Document</h3>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="upload_doc" value="1">
                <div class="form-group">
                    <label>Investor</label>
                    <select name="investor_name" required>
                        <?php foreach ($investors as $name): ?>
                        <option value="<?= $name ?>"><?= $name ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Document Type</label>
                    <select name="doc_type" required>
                        <option value="id_card">ID Card</option>
                        <option value="passport">Passport</option>
                        <option value="bank_statement">Bank Statement</option>
                        <option value="proof_of_address">Proof of Address</option>
                        <option value="kyc_form">KYC Form</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>File</label>
                    <input type="file" name="file" required>
                </div>
                <button type="submit" class="btn btn-primary">Upload</button>
            </form>
        </div>
        
        <div class="card">
            <h3>Documents</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Investor</th>
                        <th>Type</th>
                        <th>File</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($docs as $d): ?>
                    <tr>
                        <td><?= $d['id'] ?></td>
                        <td><?= $d['investor_name'] ?></td>
                        <td><?= $d['doc_type'] ?></td>
                        <td><a href="<?= $d['file_path'] ?>" target="_blank">View</a></td>
                        <td><?= $d['status'] ?></td>
                        <td><?= date('Y-m-d', strtotime($d['created_at'])) ?></td>
                        <td>
                            <?php if ($d['status'] == 'pending'): ?>
                            <form method="post" style="display: inline;">
                                <input type="hidden" name="approve_id" value="<?= $d['id'] ?>">
                                <button type="submit" class="btn btn-success">Approve</button>
                            </form>
                            <form method="post" style="display: inline;">
                                <input type="hidden" name="reject_id" value="<?= $d['id'] ?>">
                                <button type="submit" class="btn btn-danger">Reject</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>