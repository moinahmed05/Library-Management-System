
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
    $type = $_POST["payment_type"] ?? "";
    $method = $_POST["payment_method"] ?? "";
    $status = $_POST["payment_status"] ?? "";
    $amount = (float)($_POST["amount"] ?? 0);

    $registrationId = null;
    $loanId = null;

    if ($type === "REGISTRATION") {
        $registrationId = (int)($_POST["registration_id"] ?? 0);
    } elseif (in_array($type, ["FINE", "LOST_BOOK"], true)) {
        $loanId = (int)($_POST["loan_id"] ?? 0);
    }

    if (
        $userId <= 0 || $amount <= 0 ||
        !in_array($type, ["REGISTRATION", "FINE", "LOST_BOOK"], true) ||
        !in_array($method, ["CASH", "CARD", "ONLINE"], true) ||
        !in_array($status, ["PAID", "UNPAID", "PARTIAL"], true)
    ) {
        $message = "Please enter valid payment information.";
    } else {
        try {
            // Check that the selected user exists.
            $checkUser = $conn->prepare(
                "SELECT user_id FROM users WHERE user_id = ?"
            );
            $checkUser->execute([$userId]);

            if (!$checkUser->fetch()) {
                throw new Exception("User not found.");
            }

            // Check registration ownership.
            if ($type === "REGISTRATION") {
                $check = $conn->prepare(
                    "SELECT r.registration_id
                     FROM registrations r
                     JOIN students s ON r.student_id = s.student_id
                     WHERE r.registration_id = ?
                       AND s.user_id = ?"
                );
                $check->execute([$registrationId, $userId]);

                if (!$check->fetch()) {
                    throw new Exception(
                        "Registration does not belong to this user."
                    );
                }
            }

            // Check loan ownership.
            if (in_array($type, ["FINE", "LOST_BOOK"], true)) {
                $check = $conn->prepare(
                    "SELECT loan_id FROM loans
                     WHERE loan_id = ? AND user_id = ?"
                );
                $check->execute([$loanId, $userId]);

                if (!$check->fetch()) {
                    throw new Exception(
                        "Loan does not belong to this user."
                    );
                }
            }

            $paymentDate = $status === "UNPAID"
                ? null : date("Y-m-d");

            $stmt = $conn->prepare(
                "INSERT INTO payments
                 (user_id, registration_id, loan_id, amount,
                  payment_type, payment_method, payment_status, payment_date)
                 VALUES
                 (:user_id, :registration_id, :loan_id, :amount,
                  :type, :method, :status, :payment_date)"
            );

            $stmt->execute([
                ":user_id" => $userId,
                ":registration_id" => $registrationId,
                ":loan_id" => $loanId,
                ":amount" => $amount,
                ":type" => $type,
                ":method" => $method,
                ":status" => $status,
                ":payment_date" => $paymentDate
            ]);

            $message = "Payment record added successfully!";

        } catch (Exception $e) {
            $message = $e->getMessage();
        } catch (PDOException $e) {
            $message = "Database error. Please check the entered IDs.";
        }
    }
}

$stmt = $conn->query(
    "SELECT p.*, u.email
     FROM payments p
     JOIN users u ON p.user_id = u.user_id
     ORDER BY p.payment_id DESC"
);

$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Payment Management</title>
<link rel="stylesheet" href="../assets/style.css"><script defer src="../assets/app.js"></script>
</head>
<body>

<h2>Payment Management</h2>
<p><a href="dashboard.php">Back to Dashboard</a></p>

<p style="color:green;"><?= escape($message) ?></p>

<h3>Add Payment</h3>

<form method="POST">
    <input type="hidden" name="csrf_token"
           value="<?= escape(getCSRFToken()) ?>">

    <label>User ID:</label><br>
    <input type="number" name="user_id" min="1" required><br><br>

    <label>Payment Type:</label><br>
    <select name="payment_type" required>
        <option value="REGISTRATION">REGISTRATION</option>
        <option value="FINE">FINE</option>
        <option value="LOST_BOOK">LOST_BOOK</option>
    </select><br><br>

    <label>Registration ID (for REGISTRATION):</label><br>
    <input type="number" name="registration_id" min="1"><br><br>

    <label>Loan ID (for FINE or LOST_BOOK):</label><br>
    <input type="number" name="loan_id" min="1"><br><br>

    <label>Amount:</label><br>
    <input type="number" name="amount" min="0.01"
           step="0.01" required><br><br>

    <label>Payment Method:</label><br>
    <select name="payment_method" required>
        <option value="CASH">CASH</option>
        <option value="CARD">CARD</option>
        <option value="ONLINE">ONLINE</option>
    </select><br><br>

    <label>Payment Status:</label><br>
    <select name="payment_status" required>
        <option value="PAID">PAID</option>
        <option value="UNPAID">UNPAID</option>
        <option value="PARTIAL">PARTIAL</option>
    </select><br><br>

    <button type="submit">Add Payment</button>
</form>

<hr>

<h3>All Payment Records</h3>

<table border="1" cellpadding="8" cellspacing="0">
<tr>
    <th>ID</th>
    <th>User ID</th>
    <th>Email</th>
    <th>Registration ID</th>
    <th>Loan ID</th>
    <th>Amount</th>
    <th>Type</th>
    <th>Method</th>
    <th>Status</th>
    <th>Date</th>
</tr>

<?php foreach ($payments as $p): ?>
<tr>
    <td><?= escape($p["payment_id"]) ?></td>
    <td><?= escape($p["user_id"]) ?></td>
    <td><?= escape($p["email"]) ?></td>
    <td><?= escape($p["registration_id"] ?? "-") ?></td>
    <td><?= escape($p["loan_id"] ?? "-") ?></td>
    <td><?= escape($p["amount"]) ?></td>
    <td><?= escape($p["payment_type"]) ?></td>
    <td><?= escape($p["payment_method"]) ?></td>
    <td><?= escape($p["payment_status"]) ?></td>
    <td><?= escape($p["payment_date"] ?? "-") ?></td>
</tr>
<?php endforeach; ?>

</table>

</body>
</html>
