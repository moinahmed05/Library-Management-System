
<?php
require_once "../config/db.php";
require_once "../config/auth.php";

requireRole("LIBRARIAN");

$message = "";
$color = "red";

$stmt = $conn->prepare(
    "SELECT librarian_id
     FROM librarians
     WHERE user_id = ?"
);
$stmt->execute([$_SESSION["user"]["user_id"]]);
$librarianId = $stmt->fetchColumn();

if (!$librarianId) {
    exit("Librarian profile not found.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!verifyCSRFToken($_POST["csrf_token"] ?? "")) {
        die("Invalid request!");
    }

    $loanId = (int)($_POST["loan_id"] ?? 0);
    $amount = (float)($_POST["amount"] ?? 0);

    if ($loanId <= 0 || $amount <= 0) {
        $message = "Enter a valid loan ID and lost book charge.";
    } else {
        try {
            $conn->beginTransaction();

            $check = $conn->prepare(
                "SELECT loan_id, user_id, status
                 FROM loans
                 WHERE loan_id = ?
                 FOR UPDATE"
            );
            $check->execute([$loanId]);
            $loan = $check->fetch(PDO::FETCH_ASSOC);

            if (!$loan || $loan["status"] !== "ISSUED") {
                throw new Exception(
                    "Loan not found or book is not currently issued."
                );
            }

            // Mark the loan as lost.
            $update = $conn->prepare(
                "UPDATE loans
                 SET status = 'LOST'
                 WHERE loan_id = ? AND status = 'ISSUED'"
            );
            $update->execute([$loanId]);

            if ($update->rowCount() !== 1) {
                throw new Exception("Could not update loan status.");
            }

            // Create an unpaid lost-book payment record.
            $payment = $conn->prepare(
                "INSERT INTO payments
                 (user_id, loan_id, amount, payment_type,
                  payment_method, payment_status, payment_date)
                 VALUES (?, ?, ?, 'LOST_BOOK', 'CASH', 'UNPAID', NULL)"
            );

            $payment->execute([
                $loan["user_id"],
                $loanId,
                $amount
            ]);

            $conn->commit();

            $message = "Book marked as LOST and payment record created.";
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

// Show currently issued books.
$stmt = $conn->query(
    "SELECT l.loan_id, l.user_id, u.email,
            b.title, l.issue_date, l.due_date
     FROM loans l
     JOIN users u ON l.user_id = u.user_id
     JOIN books b ON l.book_id = b.book_id
     WHERE l.status = 'ISSUED'
     ORDER BY l.loan_id DESC"
);

$loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Lost Book Management</title>
<link rel="stylesheet" href="../assets/style.css"><script defer src="../assets/app.js"></script>
</head>
<body>

<h2>Lost Book Management</h2>

<p><a href="dashboard.php">Back to Dashboard</a></p>

<p style="color:<?= escape($color) ?>;">
    <?= escape($message) ?>
</p>

<table border="1" cellpadding="8" cellspacing="0">
<tr>
    <th>Loan ID</th>
    <th>Student Email</th>
    <th>Book</th>
    <th>Issue Date</th>
    <th>Due Date</th>
    <th>Lost Book Charge</th>
    <th>Action</th>
</tr>

<?php foreach ($loans as $loan): ?>
<tr>
    <form method="POST">
        <td>
            <?= escape($loan["loan_id"]) ?>
            <input type="hidden" name="loan_id"
                   value="<?= escape($loan["loan_id"]) ?>">
        </td>
        <td><?= escape($loan["email"]) ?></td>
        <td><?= escape($loan["title"]) ?></td>
        <td><?= escape($loan["issue_date"]) ?></td>
        <td><?= escape($loan["due_date"]) ?></td>
        <td>
            <input type="number" name="amount"
                   min="0.01" step="0.01" required>
        </td>
        <td>
            <input type="hidden" name="csrf_token"
                   value="<?= escape(getCSRFToken()) ?>">
            <button type="submit"
                    onclick="return confirm('Mark this book as lost?')">
                Mark Lost
            </button>
        </td>
    </form>
</tr>
<?php endforeach; ?>

</table>

</body>
</html>
