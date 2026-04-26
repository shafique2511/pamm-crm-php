<?php
abstract class Module {
    protected $pdo;
    protected $config = [];
    protected $errors = [];
    protected $messages = [];
    
    public function __construct($pdo = null, $config = []) {
        $this->pdo = $pdo;
        $this->config = array_merge([
            'theme' => 'light',
            'lang' => 'en'
        ], $config);
    }
    
    abstract public function getName();
    abstract public function getRoute();
    abstract public function getNavItem();
    abstract public function handleRequest($action);
    abstract public function render($action);
    
    public function getPermissions() {
        return ['admin', 'manager', 'investor'];
    }
    
    public function isEnabled() {
        return true;
    }
    
    public function getPrefix() {
        return '';
    }
    
    public function beforeAction($action) {
        return true;
    }
    
    public function afterAction($action) {
        return true;
    }
    
    protected function get($key, $default = null) {
        return $_GET[$key] ?? $default;
    }
    
    protected function post($key, $default = null) {
        return $_POST[$key] ?? $default;
    }
    
    protected function requireLogin() {
        if (!isset($_SESSION['user_id'])) {
            header('Location: pages/login.php');
            exit;
        }
    }
    
    protected function requireRole($role) {
        $this->requireLogin();
        $user_role = $_SESSION['role'] ?? '';
        $required = is_array($role) ? $role : [$role];
        if (!in_array($user_role, $required)) {
            $this->deny('Access denied');
        }
    }
    
    protected function deny($message = 'Access denied') {
        http_response_code(403);
        die(htmlspecialchars($message));
    }
    
    protected function csrf() {
        return $_SESSION['csrf_token'] ?? '';
    }
    
    protected function verifyCsrf($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
    
    protected function json($data, $status = 200) {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
    
    protected function success($message, $redirect = null) {
        $_SESSION['success'] = $message;
        if ($redirect) {
            header('Location: ' . $redirect);
            exit;
        }
    }
    
    protected function setError($message) {
        $this->errors[] = $message;
    }
    
    protected function setMessage($message) {
        $this->messages[] = $message;
    }
    
    protected function getErrors() {
        return $this->errors;
    }
    
    protected function getMessages() {
        return $this->messages;
    }
    
    protected function formatCurrency($amount, $currency = 'USD') {
        if ($currency === 'MYR') {
            return 'RM' . number_format($amount, 2);
        }
        return '$' . number_format($amount, 2);
    }
    
    protected function t($key) {
        global $translations, $lang;
        if (isset($translations[$lang][$key])) {
            return $translations[$lang][$key];
        }
        return $key;
    }
    
    protected function renderView($template, $data = []) {
        extract($data);
        $file = __DIR__ . '/views/' . $template . '.php';
        if (file_exists($file)) {
            include $file;
        }
    }
    
    protected function getTheme() {
        return $this->config['theme'] ?? 'light';
    }
    
    protected function getLang() {
        return $this->config['lang'] ?? 'en';
    }
}