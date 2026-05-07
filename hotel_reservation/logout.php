<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
    recordAuditLog(db(), $_SESSION['user'], 'logout', 'User logged out');
}

$_SESSION = [];
session_destroy();
header('Location: index.php');
exit;

