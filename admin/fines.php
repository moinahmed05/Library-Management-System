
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

    $loanId = (int)($_POST["loan_id"] ?? 0);
    $amount = (float)($_POST["amount"] ?? 0);

    if ($loanId <= 0 || $amount <= 0) {
        $message = "Enter a valid loan ID and fine amount.";
    } else {
        try {
            $conn->beginTransaction();

            $check = $conn->prepare(
                "SELECT loan_id, user_id, due_date,
                        COALESCE(return_date, CURDATE()) AS actual_date
                 FROM loans
                 WHERE loan_id = ?
                   AND status IN ('ISSUED', 'RETURNED')
                 FOR UPDATE"
            );
            $check->execute([$loanId]);
            $loan = $check->fetch(PDO::FETCH_ASSOC);

            if (!$loan) {
                throw new Exception("Valid issued or returned loan not found.");
            }

            if ($loan["actual_date"] <= $loan["due_date"]) {
                throw new Exception("This loan is not overdue.");
            }

            // Prevent duplicate fine records for the same loan.
            $existing = $conn->prepare(
                "SELECT payment_id
                 FROM payments
                 WHERE loan_id = ? AND payment_type = 'FINE'
                 LIMIT 1"
            );
            $existing->execute([$loanId]);

            if ($existing->fetch()) {
                throw new Exception("A fine record already exists for this loan.");
            }

            $insert = $conn->prepare(
                "INSERT INTO payments
                 (user_id, loan_id, amount, payment_type,
                  payment_method, payment_status, payment_date)
                 VALUES (?, ?, ?, 'FINE', 'CASH', 'UNPAID', NULL)"
            );

            $insert->execute([
                $loan["user_id"],
                $loanId,
                $amount
            ]);

            $conn->commit();

            $message = "Fine payment record created successfully!";
            $color = "green";

        } catch (Exception $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            $message = $e->getMessage();

        } catch (PDOException $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            $message = "Database error. Please check the payment trigger and constraints.";
        }
    }
}

// Find overdue issued books and late returned books.
$stmt = $conn->query(
    "SELECT l.loan_id, l.user_id, u.email,
            b.title, l.due_date, l.return_date,
            DATEDIFF(
                COALESCE(l.return_date, CURDATE()),
                l.due_date
            ) AS late_days,
            p.payment_id AS fine_payment_id,
            p.amount AS fine_amount,
            p.payment_status
     FROM loans l
     JOIN users u ON l.user_id = u.user_id
     JOIN books b ON l.book_id = b.book_id
     LEFT JOIN payments p
       ON p.loan_id = l.loan_id
      AND p.payment_type = 'FINE'
     WHERE l.status IN ('ISSUED', 'RETURNED')
       AND COALESCE(l.return_date, CURDATE()) > l.due_date
     ORDER BY l.loan_id DESC"
);

$fines = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Fine Management</title>
<link rel="stylesheet" href="../assets/style.css"><script defer src="../assets/app.js"></script>
</head>
<body>

<h2>Fine Management</h2>

<p><a href="dashboard.php">Back to Dashboard</a></p>

<p style="color:<?= escape($color) ?>;">
    <?= escape($message) ?>
</p>

<table border="1" cellpadding="8" cellspacing="0">
<tr>
    <th>Loan ID</th>
    <th>Student Email</th>
    <th>Book</th>
    <th>Due Date</th>
    <th>Late Days</th>
    <th>Fine Amount</th>
    <th>Payment Status</th>
    <th>Action</th>
</tr>

<?php foreach ($fines as $fine): ?>
<tr>
    <td><?= escape($fine["loan_id"]) ?></td>
    <td><?= escape($fine["email"]) ?></td>
    <td><?= escape($fine["title"]) ?></td>
    <td><?= escape($fine["due_date"]) ?></td>
    <td><?= escape($fine["late_days"]) ?></td>

    <td>
        <?php if ($fine["fine_payment_id"]): ?>
            <?= escape($fine["fine_amount"]) ?>
        <?php else: ?>
            <form method="POST">
                <input type="hidden" name="csrf_token"
                       value="<?= escape(getCSRFToken()) ?>">
                <input type="hidden" name="loan_id"
                       value="<?= escape($fine["loan_id"]) ?>">
                <input type="number" name="amount"
                       min="0.01" step="0.01" required>
        <?php endif; ?>
    </td>

    <td>
        <?= escape($fine["payment_status"] ?? "NOT CREATED") ?>
    </td>

    <td>
        <?php if (!$fine["fine_payment_id"]): ?>
                <button type="submit">Create Fine</button>
            </form>
        <?php else: ?>
            Already Created
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>

</table>

</body>
</html>
