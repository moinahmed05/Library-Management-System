
<?php

require_once "../config/db.php";
require_once "../config/auth.php";

requireRole("LIBRARIAN");

$userId = $_SESSION["user"]["user_id"];
$message = $_SESSION["return_message"] ?? "";
unset($_SESSION["return_message"]);

// Find librarian profile
$stmt = $conn->prepare(
    "SELECT librarian_id
     FROM librarians
     WHERE user_id = ?"
);

$stmt->execute([$userId]);

$librarianId = $stmt->fetchColumn();

if (!$librarianId) {
    exit("Librarian profile not found.");
}

// Return book
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!verifyCSRFToken($_POST["csrf_token"] ?? null)) {
        http_response_code(403);
        exit("Invalid request!");
    }

    $loanId = filter_var(
        $_POST["loan_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    try {

        if (!$loanId) {
            throw new Exception("Invalid loan ID.");
        }

        $stmt = $conn->prepare(
            "SELECT loan_id, status
             FROM loans
             WHERE loan_id = ?"
        );

        $stmt->execute([$loanId]);
        $loan = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$loan) {
            throw new Exception("Loan not found.");
        }

        if ($loan["status"] !== "ISSUED") {
            throw new Exception("This book is not currently issued.");
        }

        $stmt = $conn->prepare(
            "CALL return_book(?, ?)"
        );

        $stmt->execute([
            $loanId,
            date("Y-m-d")
        ]);

        $stmt->closeCursor();

        $message = "Book returned successfully!";

    } catch (PDOException $e) {

        $message = "Return failed. Please check the loan details.";

    } catch (Exception $e) {

        $message = $e->getMessage();

    }

    $_SESSION["return_message"] = $message;

    header("Location: loans.php");
    exit();
}

// All loans
$stmt = $conn->query(
    "SELECT
        l.loan_id,
        l.issue_date,
        l.due_date,
        l.return_date,
        l.status,
        b.title,
        s.full_name,
        s.university_id
     FROM loans l
     JOIN users u ON l.user_id = u.user_id
     JOIN students s ON u.user_id = s.user_id
     JOIN books b ON l.book_id = b.book_id
     ORDER BY l.loan_id DESC"
);

$loans = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>

    <title>Manage Loans - Library Management System</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            padding: 25px;
        }

        .container {
            max-width: 1100px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }

        th {
            background: #1e293b;
            color: white;
        }

        button {
            padding: 8px 12px;
            border: none;
            border-radius: 5px;
            color: white;
            background: #16a34a;
            cursor: pointer;
        }
    </style>

<link rel="stylesheet" href="../assets/style.css"><script defer src="../assets/app.js"></script>
</head>

<body>

<div class="container">

    <h1>Library Management System</h1>
    <h2>Issued Books & Return Management</h2>

    <?php if ($message): ?>
        <p><?= escape($message) ?></p>
    <?php endif; ?>

    <table>

        <tr>
            <th>Loan ID</th>
            <th>Student</th>
            <th>University ID</th>
            <th>Book</th>
            <th>Issue Date</th>
            <th>Due Date</th>
            <th>Status</th>
            <th>Action</th>
        </tr>

        <?php foreach ($loans as $loan): ?>

            <tr>

                <td><?= escape($loan["loan_id"]) ?></td>
                <td><?= escape($loan["full_name"]) ?></td>
                <td><?= escape($loan["university_id"]) ?></td>
                <td><?= escape($loan["title"]) ?></td>
                <td><?= escape($loan["issue_date"]) ?></td>
                <td><?= escape($loan["due_date"]) ?></td>
                <td><?= escape($loan["status"]) ?></td>

                <td>

                    <?php if ($loan["status"] === "ISSUED"): ?>

                        <form method="POST">

                            <input type="hidden" name="csrf_token"
                                   value="<?= escape(getCSRFToken()) ?>">

                            <input type="hidden" name="loan_id"
                                   value="<?= escape($loan["loan_id"]) ?>">

                            <button type="submit">Return Book</button>

                        </form>

                    <?php elseif ($loan["status"] === "RETURNED"): ?>

                        Returned on <?= escape($loan["return_date"]) ?>

                    <?php else: ?>

                        Lost Book

                    <?php endif; ?>

                </td>

            </tr>

        <?php endforeach; ?>

        <?php if (!$loans): ?>
            <tr><td colspan="8">No loan records found.</td></tr>
        <?php endif; ?>

    </table>

    <br>

    <a href="requests.php">Borrow Requests</a> |
    <a href="dashboard.php">Back to Dashboard</a>

</div>

</body>
</html>
