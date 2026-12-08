
<?php
require_once "../config/db.php";
require_once "../config/auth.php";

requireRole("ADMIN");

$message = "";
$color = "red";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!verifyCSRFToken($_POST["csrf_token"] ?? "")) {
        die("Invalid request!");
    }

    $paymentId = (int)($_POST["payment_id"] ?? 0);
    $method = $_POST["payment_method"] ?? "";

    if (
        $paymentId <= 0 ||
        !in_array($method, ["CASH", "CARD", "ONLINE"], true)
    ) {
        $message = "Invalid payment information.";
    } else {
        $stmt = $conn->prepare(
            "UPDATE payments
             SET payment_status = 'PAID',
                 payment_method = ?,
                 payment_date = CURDATE()
             WHERE payment_id = ?
             AND payment_status = 'UNPAID'"
        );

        $stmt->execute([$method, $paymentId]);

        if ($stmt->rowCount() > 0) {
            $message = "Payment marked as PAID successfully!";
            $color = "green";
        } else {
            $message = "Payment not found or already paid.";
        }
    }
}

$stmt = $conn->query(
    "SELECT p.payment_id, p.user_id, u.email,
            p.loan_id, p.registration_id, p.amount,
            p.payment_type, p.payment_status
     FROM payments p
     JOIN users u ON p.user_id = u.user_id
     WHERE p.payment_status = 'UNPAID'
     ORDER BY p.payment_id DESC"
);

$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Complete Payments</title>
<link rel="stylesheet" href="../assets/style.css"><script defer src="../assets/app.js"></script>
</head>
<body>

<h2>Complete Pending Payments</h2>

<p><a href="dashboard.php">Back to Dashboard</a></p>

<p style="color:<?= escape($color) ?>;">
    <?= escape($message) ?>
</p>

<table border="1" cellpadding="8" cellspacing="0">
<tr>
    <th>Payment ID</th>
    <th>User Email</th>
    <th>Type</th>
    <th>Loan ID</th>
    <th>Registration ID</th>
    <th>Amount</th>
    <th>Status</th>
    <th>Payment Method</th>
    <th>Action</th>
</tr>

<?php foreach ($payments as $p): ?>
<tr>
    <td><?= escape($p["payment_id"]) ?></td>
    <td><?= escape($p["email"]) ?></td>
    <td><?= escape($p["payment_type"]) ?></td>
    <td><?= escape($p["loan_id"] ?? "-") ?></td>
    <td><?= escape($p["registration_id"] ?? "-") ?></td>
    <td><?= escape($p["amount"]) ?></td>
    <td><?= escape($p["payment_status"]) ?></td>

    <td>
        <form method="POST">
            <input type="hidden" name="csrf_token"
                   value="<?= escape(getCSRFToken()) ?>">
            <input type="hidden" name="payment_id"
                   value="<?= escape($p["payment_id"]) ?>">

            <select name="payment_method" required>
                <option value="CASH">CASH</option>
                <option value="CARD">CARD</option>
                <option value="ONLINE">ONLINE</option>
            </select>
    </td>

    <td>
            <button type="submit"
                    onclick="return confirm('Confirm that this payment has been received?')">
                Mark Paid
            </button>
        </form>
    </td>
</tr>
<?php endforeach; ?>

</table>

</body>
</html>
