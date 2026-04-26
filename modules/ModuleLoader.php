<?php
class ModuleLoader {
    private static $modules = [];
    private static $pdo;
    private static $config = [];
    private static $hooks = [];
    private static $loaded = false;
    
    public static function init($pdo, $config = []) {
        self::$pdo = $pdo;
        self::$config = $config;
        self::$loaded = false;
    }
    
    public static function register($module) {
        $route = strtolower($module->getRoute());
        self::$modules[$route] = $module;
    }
    
    public static function unregister($route) {
        $route = strtolower($route);
        unset(self::$modules[$route]);
    }
    
    public static function discover($dir = null) {
        $dir = $dir ?? __DIR__;
        
        if (!is_dir($dir)) {
            return;
        }
        
        $files = glob($dir . '/*Module.php');
        
        foreach ($files as $file) {
            if (strpos($file, 'Module.php') !== false && basename($file) !== 'Module.php') {
                require_once $file;
                $class = basename($file, '.php');
                
                if (class_exists($class) && is_subclass_of($class, 'Module')) {
                    $instance = new $class(self::$pdo, self::$config);
                    
                    if ($instance->isEnabled()) {
                        self::register($instance);
                    }
                }
            }
        }
        
        self::$loaded = true;
    }
    
    public static function isLoaded() {
        return self::$loaded;
    }
    
    public static function getModule($route) {
        $route = strtolower($route);
        return self::$modules[$route] ?? null;
    }
    
    public static function hasModule($route) {
        return isset(self::$modules[strtolower($route)]);
    }
    
    public static function getAllModules() {
        return self::$modules;
    }
    
    public static function getRoutes() {
        return array_keys(self::$modules);
    }
    
    public static function getNavItems($role = null) {
        $role = $role ?? $_SESSION['role'] ?? 'guest';
        $items = [];
        
        foreach (self::$modules as $route => $module) {
            $perms = $module->getPermissions();
            if (in_array($role, $perms)) {
                $item = $module->getNavItem();
                $item['route'] = $route;
                $items[$route] = $item;
            }
        }
        
        return $items;
    }
    
    public static function hook($event, $callback) {
        if (!isset(self::$hooks[$event])) {
            self::$hooks[$event] = [];
        }
        self::$hooks[$event][] = $callback;
    }
    
    public static function trigger($event, $data = []) {
        $results = [];
        
        if (isset(self::$hooks[$event])) {
            foreach (self::$hooks[$event] as $callback) {
                $results[] = call_user_func_array($callback, $data);
            }
        }
        
        return $results;
    }
    
    public static function handleRoute($route) {
        $route = trim($route, '/');
        
        if (empty($route)) {
            $route = 'dashboard';
        }
        
        $parts = explode('/', $route);
        $moduleRoute = array_shift($parts);
        $action = array_shift($parts) ?: 'index';
        
        $mod = self::getModule($moduleRoute);
        
        if (!$mod) {
            return false;
        }
        
        if (!$mod->beforeAction($action)) {
            return true;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $mod->handleRequest($action);
        }
        
        $mod->render($action);
        
        $mod->afterAction($action);
        
        return true;
    }
    
    public static function run($route = null) {
        if (!self::$loaded) {
            self::discover();
        }
        
        $route = $route ?? self::getCurrentRoute();
        
        if (self::handleRoute($route)) {
            return true;
        }
        
        self::render404($route);
        return false;
    }
    
    public static function getCurrentRoute() {
        return $_GET['m'] ?? $_GET['p'] ?? 'dashboard';
    }
    
    public static function render404($route = '') {
        http_response_code(404);
        ?><!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>404 - Not Found</title>
    <style>
        body { font-family: Arial; padding: 40px; text-align: center; }
        h1 { color: #ef4444; }
        a { color: #2563eb; }
    </style>
</head>
<body>
    <h1>404 - Module Not Found</h1>
    <p>Module: <?= htmlspecialchars($route) ?></p>
    <p>Available: <?= implode(', ', self::getRoutes()) ?></p>
    <p><a href="?m=dashboard">Go to Dashboard</a></p>
</body>
</html><?php
    }
    
    public static function redirect($route, $params = []) {
        $url = '?m=' . $route;
        
        if (!empty($params)) {
            $url .= '&' . http_build_query($params);
        }
        
        header('Location: ' . $url);
        exit;
    }
    
    public static function getPdo() {
        return self::$pdo;
    }
    
    public static function getConfig($key = null, $default = null) {
        if ($key === null) {
            return self::$config;
        }
        return self::$config[$key] ?? $default;
    }
}