
<?php

require_once "../config/db.php";
require_once "../config/auth.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit();
}

if (!verifyCSRFToken($_POST['csrf_token'] ?? null)) {
    $_SESSION['login_error'] = "Invalid request. Please try again.";
    header("Location: ../index.php");
    exit();
}

$email = trim($_POST['email'] ?? "");
$password = $_POST['password'] ?? "";

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === "") {
    $_SESSION['login_error'] = "Invalid email or password.";
    header("Location: ../index.php");
    exit();
}

$sql = "SELECT user_id, email, password_hash, role, account_status
        FROM users
        WHERE email = :email
        LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->execute([':email' => $email]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (
    !$user ||
    !password_verify($password, $user['password_hash'])
) {
    $_SESSION['login_error'] = "Invalid email or password.";
    header("Location: ../index.php");
    exit();
}

if ($user['account_status'] !== 'ACTIVE') {
    $_SESSION['login_error'] = "Your account is not active.";
    header("Location: ../index.php");
    exit();
}

session_regenerate_id(true);

$_SESSION['user'] = [
    'user_id' => $user['user_id'],
    'email' => $user['email'],
    'role' => $user['role']
];

unset($_SESSION['csrf_token']);

redirectByRole($user['role']);

?>
