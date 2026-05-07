<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function requireLogin(array $roles = []): void
{
    $user = currentUser();
    if ($user === null) {
        if ($roles === ['customer']) {
            header('Location: customer_login.php');
        } else {
            header('Location: login.php');
        }
        exit;
    }

    if ($roles && !in_array($user['role'], $roles, true)) {
        http_response_code(403);
        echo 'Access denied.';
        exit;
    }
}

function csrfToken(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    return is_string($token) && is_string($sessionToken) && hash_equals($sessionToken, $token);
}

function clientIp(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return is_string($ip) ? $ip : '0.0.0.0';
}

function recordAuditLog(PDO $pdo, ?array $user, string $actionName, ?string $details = null): void
{
    $stmt = $pdo->prepare(
        "INSERT INTO audit_logs (user_id, actor_role, action_name, details, ip_address)
         VALUES (:user_id, :actor_role, :action_name, :details, :ip_address)"
    );
    $stmt->execute([
        'user_id' => $user['id'] ?? null,
        'actor_role' => $user['role'] ?? null,
        'action_name' => $actionName,
        'details' => $details,
        'ip_address' => clientIp(),
    ]);
}

