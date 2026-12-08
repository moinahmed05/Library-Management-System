
<?php
require_once "../config/db.php";
require_once "../config/auth.php";

requireRole("ADMIN");

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verifyCSRFToken($_POST["csrf_token"] ?? "")) {
        die("Invalid request!");
    }

    $userId = (int)($_POST["user_id"] ?? 0);
    $status = $_POST["account_status"] ?? "";

    if (
        $userId > 0 &&
        in_array($status, ["ACTIVE", "INACTIVE", "BLOCKED"], true)
    ) {
        // Prevent an admin from blocking their own account.
        if ($userId === (int)$_SESSION["user"]["user_id"]) {
            $message = "You cannot change your own account status.";
        } else {
            $stmt = $conn->prepare(
                "UPDATE users
                 SET account_status = :status
                 WHERE user_id = :id"
            );

            $stmt->execute([
                ":status" => $status,
                ":id" => $userId
            ]);

            $message = "Account status updated!";
        }
    }
}

$stmt = $conn->query(
    "SELECT user_id, email, role, account_status, created_at
     FROM users
     ORDER BY user_id DESC"
);

$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>User Management</title>
<link rel="stylesheet" href="../assets/style.css"><script defer src="../assets/app.js"></script>
</head>
<body>

<h2>User Management</h2>

<p><a href="dashboard.php">Back to Dashboard</a></p>

<p style="color:green;"><?= escape($message) ?></p>

<table border="1" cellpadding="8" cellspacing="0">
<tr>
    <th>User ID</th>
    <th>Email</th>
    <th>Role</th>
    <th>Account Status</th>
    <th>Created At</th>
    <th>Update Status</th>
</tr>

<?php foreach ($users as $u): ?>
<tr>
    <td><?= escape($u["user_id"]) ?></td>
    <td><?= escape($u["email"]) ?></td>
    <td><?= escape($u["role"]) ?></td>
    <td><?= escape($u["account_status"]) ?></td>
    <td><?= escape($u["created_at"]) ?></td>
    <td>
        <?php if ((int)$u["user_id"] !== (int)$_SESSION["user"]["user_id"]): ?>
            <form method="POST">
                <input type="hidden" name="csrf_token"
                       value="<?= escape(getCSRFToken()) ?>">
                <input type="hidden" name="user_id"
                       value="<?= escape($u["user_id"]) ?>">

                <select name="account_status">
                    <option value="ACTIVE"
                        <?= $u["account_status"] === "ACTIVE" ? "selected" : "" ?>>
                        ACTIVE
                    </option>
                    <option value="INACTIVE"
                        <?= $u["account_status"] === "INACTIVE" ? "selected" : "" ?>>
                        INACTIVE
                    </option>
                    <option value="BLOCKED"
                        <?= $u["account_status"] === "BLOCKED" ? "selected" : "" ?>>
                        BLOCKED
                    </option>
                </select>

                <button type="submit">Update</button>
            </form>
        <?php else: ?>
            Current Admin
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>

</table>

</body>
</html>
