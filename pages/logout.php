<?php
session_start();

$_SESSION = [];
session_unset();
session_destroy();

session_start([
    'cookie_lifetime' => 3600,
    'cookie_secure' => false,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict'
]);

$_SESSION['notice'] = 'You have been logged out successfully.';

header('Location: login.php');
exit;
?>