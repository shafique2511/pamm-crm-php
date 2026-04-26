# PAMM - Professional Asset Management System

## Requirements

| Requirement | Version |
|-------------|---------|
| PHP | 7.4+ (8.0+ recommended) |
| MySQL | 5.7+ or MariaDB 10.2+ |
| Web Server | Apache/Nginx |
| Extensions | PDO MySQL, JSON, Session |

### Install Dependencies
```bash
# Debian/Ubuntu
sudo apt install php php-mysql

# Windows (XAMPP/WAMP)
# Already included

# macOS
brew install php
```

## Quick Start

### 1. Install
```bash
# Create database
mysql -u root -p -e "CREATE DATABASE pamm_db CHARACTER SET utf8mb4;"

# Import schema
mysql -u root -p pamm_db < sql/install.sql
```

### 2. Configure
Edit `includes/config.php`:
```php
$host = 'localhost';
$dbname = 'pamm_db';
$username = 'root';
$password = ''; // Your MySQL password
```

### 3. Run
```bash
# Start PHP server
php -S localhost:8000
```

### 4. Access
- **Module System:** http://localhost:8000/
- **Legacy Pages:** http://localhost:8000/pages/login.php
- **Login:** admin / admin123

---

## Two Systems

### Module System (New)
Modern, extensible architecture in `modules/`
- Auto-discovery: add `*Module.php` files
- Access: `?m=routename`
- Base class with helpers

### Legacy Pages
Full-featured PHP pages in `pages/`
- Works alongside module system
- Login: `pages/login.php`

---

## How to Build a Module

### 1. Create Module File
Create `modules/MyModule.php`:

```php
<?php
class MyModule extends Module {
    
    // Required methods
    public function getName() {
        return 'My Module';
    }
    
    public function getRoute() {
        return 'mymodule'; // URL: ?m=mymodule
    }
    
    public function getNavItem() {
        return ['label' => 'My Module', 'icon' => '📦'];
    }
    
    public function getPermissions() {
        return ['admin', 'manager', 'investor'];
    }
    
    // Handle POST requests
    public function handleRequest($action) {
        $this->requireLogin();
        
        if ($action === 'save') {
            // Save data
            $this->success('Saved!', '?m=mymodule');
        }
    }
    
    // Render HTML
    public function render($action) {
        $theme = $this->getTheme();
        ?><!DOCTYPE html>
<html data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <title><?= $this->getName() ?></title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <?php $this->renderNav(ModuleLoader::getNavItems()); ?>
        <h2><?= $this->getName() ?></h2>
        
        <!-- Your content -->
        <p>Hello, <?= $_SESSION['username'] ?>!</p>
        
        <!-- Example form -->
        <form method="post" action="?m=mymodule">
            <input type="hidden" name="csrf_token" value="<?= $this->csrf() ?>">
            <input type="hidden" name="action" value="save">
            <button type="submit" class="btn btn-primary">Save</button>
        </form>
    </div>
</body>
</html><?php
    }
}
```

### 2. Access Your Module
```
http://localhost:8000/?m=mymodule
```

---

## Module Reference

### Required Methods
| Method | Returns | Description |
|--------|---------|-------------|
| getName() | string | Display name |
| getRoute() | string | URL route key |
| getNavItem() | array | Nav item ['label', 'icon'] |
| getPermissions() | array | Allowed roles |
| handleRequest($action) | void | Handle POST |
| render($action) | void | Render HTML |

### Built-in Helpers

```php
// Authentication
$this->requireLogin();
$this->requireRole('admin');

// Input
$this->get('key', $default);
$this->post('key', $default);

// CSRF
$this->csrf();
$this->verifyCsrf($token);

// Response
$this->json($data);
$this->success($message, $redirect);
$this->setError($message);

// Utility
$this->formatCurrency($amount);
$this->t($key); // translation
$this->getTheme();
$this->getLang();
```

### Permissions
```php
public function getPermissions() {
    return ['admin'];           // Admin only
    return ['manager'];         // Manager only
    return ['investor'];       // Investor only
    return ['admin', 'manager']; // Multiple roles
}
```

### Actions
```php
// URL: ?m=mymodule&action=edit
public function handleRequest($action) {
    switch ($action) {
        case 'edit':    $this->handleEdit(); break;
        case 'delete':  $this->handleDelete(); break;
        case 'save':   $this->handleSave(); break;
    }
}
```

---

## Configuration

### Add Config to Module
```php
public function __construct($pdo = null, $config = []) {
    parent::__construct($pdo, $config);
    
    // Access config
    $theme = $this->config['theme'] ?? 'light';
    $lang = $this->config['lang'] ?? 'en';
}
```

### Module Loader Events
```php
ModuleLoader::hook('before_render', function($module) {
    // Run before render
});
```

---

## Examples

### Example 1: Form Module
```php
<?php
class FormModule extends Module {
    public function getName() { return 'Form'; }
    public function getRoute() { return 'form'; }
    public function getNavItem() { return ['label' => 'Form', 'icon' => '📝']; }
    public function getPermissions() { return ['admin']; }
    
    public function handleRequest($action) {
        $this->requireRole('admin');
        
        if ($action === 'submit') {
            $name = $this->post('name');
            $stmt = $this->pdo->prepare("INSERT INTO table (name) VALUES (?)");
            $stmt->execute([$name]);
            $this->success('Added!', '?m=form');
        }
    }
    
    public function render($action) {
        ?><form method="post" action="?m=form">
            <input type="hidden" name="csrf_token" value="<?= $this->csrf() ?>">
            <input type="hidden" name="action" value="submit">
            <input type="text" name="name" placeholder="Name">
            <button>Submit</button>
        </form><?php
    }
}
```

### Example 2: API Module
```php
<?php
class ApiModule extends Module {
    public function getName() { return 'API'; }
    public function getRoute() { return 'api'; }
    public function getNavItem() { return ['label' => 'API', 'icon' => '🔌']; }
    public function getPermissions() { return ['admin']; }
    
    public function handleRequest($action) {
        $this->requireLogin();
        
        if ($action === 'data') {
            $data = ['users' => 10, 'investors' => 5];
            $this->json($data);
        }
    }
    
    public function render($action) {
        $this->json(['error' => 'Use POST']);
    }
}
```

### Example 3: List Module
```php
<?php
class ListModule extends Module {
    public function getName() { return 'List'; }
    public function getRoute() { return 'list'; }
    public function getNavItem() { return ['label' => 'List', 'icon' => '📋']; }
    public function getPermissions() { return ['admin', 'manager']; }
    
    public function render($action) {
        $stmt = $this->pdo->query("SELECT * FROM investors");
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        ?><table>
            <tr><th>Name</th><th>Amount</th></tr>
            <?php foreach ($items as $item): ?>
            <tr>
                <td><?= $item['name'] ?></td>
                <td><?= $this->formatCurrency($item['amount']) ?></td>
            </tr>
            <?php endforeach; ?>
        </table><?php
    }
}
```

---

## File Structure
```
pamm/
├── index.php              # Entry point (module router)
├── includes/
│   └── config.php        # Database & helpers
├── modules/             # Module system
│   ├── Module.php       # Base class
│   ├── ModuleLoader.php # Router
│   ├── LoginModule.php
│   ├── DashboardModule.php
│   ├── InvestorsModule.php
│   ├── WalletModule.php
│   ├── ToolsModule.php
│   ├── SettingsModule.php
│   └── StatusModule.php
├── pages/               # Legacy pages
│   ├── login.php
│   ├── dashboard.php
│   └── ...
├── sql/
│   ├── install.sql     # Full install
│   └── fix.sql        # Fixes
└── css/
    └── style.css
```

---

## Security

- CSRF protection on all forms
- Prepared statements (no SQL injection)
- Session security
- Role-based access control
- 2FA support

## Database Schema

Key tables:
- `users` - User accounts
- `investor_allocations` - Investments
- `broker_balance` - Account balance
- `withdrawals` - Withdrawal requests
- `invoices` - Invoices
- `audit_logs` - Activity log

---

## License
MIT