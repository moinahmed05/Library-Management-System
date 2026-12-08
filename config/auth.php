
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requireLogin()
{
    if (!isset($_SESSION['user'])) {
        header("Location: /library_management_system/index.php");
        exit();
    }
}

function requireRole($role)
{
    requireLogin();

    if ($_SESSION['user']['role'] !== $role) {
        http_response_code(403);
        exit("Access Denied!");
    }
}

function getCSRFToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token)
{
    return isset($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

function redirectByRole($role)
{
    if ($role === 'ADMIN') {
        header("Location: /library_management_system/admin/dashboard.php");
    } elseif ($role === 'LIBRARIAN') {
        header("Location: /library_management_system/librarian/dashboard.php");
    } elseif ($role === 'STUDENT') {
        header("Location: /library_management_system/student/dashboard.php");
    } else {
        exit("Invalid user role!");
    }

    exit();
}

function escape($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

?>
