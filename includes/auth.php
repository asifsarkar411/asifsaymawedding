<?php
/**
 * Admin Authentication & Session Security
 */

require_once __DIR__ . '/helpers.php';

function isAdminLoggedIn(): bool
{
    ensureSession();
    return !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_username']);
}

function requireAdmin(): void
{
    if (!isAdminLoggedIn()) {
        header('Location: ' . BASE_URL . '/admin/index.php');
        exit;
    }
}

function attemptAdminLogin(string $username, string $password): array
{
    if (!checkRateLimit('admin_login', 8, 300)) {
        return ['ok' => false, 'error' => 'Too many login attempts. Please wait 5 minutes and try again.'];
    }

    $pdo  = getDB();
    $stmt = $pdo->prepare('SELECT id, username, password_hash, full_name FROM admin_users WHERE username = ? LIMIT 1');
    $stmt->execute([trim($username)]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['ok' => false, 'error' => 'Invalid username or password.'];
    }

    ensureSession();
    session_regenerate_id(true);
    $_SESSION['admin_id']       = (int)$user['id'];
    $_SESSION['admin_username'] = $user['username'];
    $_SESSION['admin_name']     = $user['full_name'];

    resetRateLimit('admin_login');
    return ['ok' => true];
}

function logoutAdmin(): void
{
    ensureSession();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}
