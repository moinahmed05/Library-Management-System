
<?php

require_once "../config/auth.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /library_management_system/index.php");
    exit();
}

if (!verifyCSRFToken($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit("Invalid request!");
}

$_SESSION = [];

session_destroy();

header("Location: /library_management_system/index.php");
exit();

?>
