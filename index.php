<?php
require_once "config/auth.php";
if (isset($_SESSION['user'])) redirectByRole($_SESSION['user']['role']);
$error = $_SESSION['login_error'] ?? ""; unset($_SESSION['login_error']);
$csrf = getCSRFToken();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Login - Library Management System</title><link rel="stylesheet" href="assets/style.css"></head><body>
<main class="login-box"><h2>Library Management System</h2><p>Sign in to continue to your library portal</p>
<?php if ($error): ?><div class="error"><?= escape($error) ?></div><?php endif; ?>
<form action="auth/login.php" method="POST"><input type="hidden" name="csrf_token" value="<?= escape($csrf) ?>"><label for="email">Email Address</label><input id="email" type="email" name="email" placeholder="Enter your email" autocomplete="username" required><label for="password">Password</label><input id="password" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required><button type="submit">Sign In</button></form>
</main></body></html>