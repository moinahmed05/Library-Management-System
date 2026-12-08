
<?php
require_once "../config/db.php";
require_once "../config/auth.php";

requireRole("STUDENT");

$userId = (int)$_SESSION["user"]["user_id"];

$stmt = $conn->prepare(
    "SELECT payment_id, amount, payment_type,
            payment_method, payment_status, payment_date
     FROM payments
     WHERE user_id = ?
     ORDER BY payment_id DESC"
);

$stmt->execute([$userId]);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Payments</title>
<link rel="stylesheet" href="../assets/style.css"><script defer src="../assets/app.js"></script>
</head>
<body>

<h2>My Payment History</h2>

<p><a href="dashboard.php">Back to Dashboard</a></p>

<table border="1" cellpadding="8" cellspacing="0">
<tr>
    <th>Payment ID</th>
    <th>Amount</th>
    <th>Payment Type</th>
    <th>Method</th>
    <th>Status</th>
    <th>Payment Date</th>
</tr>

<?php foreach ($payments as $p): ?>
<tr>
    <td><?= escape($p["payment_id"]) ?></td>
    <td><?= escape($p["amount"]) ?></td>
    <td><?= escape($p["payment_type"]) ?></td>
    <td><?= escape($p["payment_method"]) ?></td>
    <td><?= escape($p["payment_status"]) ?></td>
    <td><?= escape($p["payment_date"] ?? "-") ?></td>
</tr>
<?php endforeach; ?>

<?php if (!$payments): ?>
<tr>
    <td colspan="6">No payment records found.</td>
</tr>
<?php endif; ?>

</table>

</body>
</html>
