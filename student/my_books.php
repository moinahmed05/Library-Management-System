
<?php

require_once "../config/db.php";
require_once "../config/auth.php";

requireRole("STUDENT");

$userId = $_SESSION["user"]["user_id"];

// Student requests
$stmt = $conn->prepare(
    "SELECT
        br.request_id,
        b.title,
        br.request_date,
        br.status,
        l.loan_id,
        l.issue_date,
        l.due_date,
        l.return_date,
        l.status AS loan_status
     FROM borrow_requests br
     JOIN books b ON br.book_id = b.book_id
     LEFT JOIN loans l ON br.request_id = l.request_id
     WHERE br.user_id = ?
     ORDER BY br.request_id DESC"
);

$stmt->execute([$userId]);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// All student loans, including direct issues
$stmt = $conn->prepare(
    "SELECT
        l.loan_id,
        b.title,
        l.issue_date,
        l.due_date,
        l.return_date,
        l.status
     FROM loans l
     JOIN books b ON l.book_id = b.book_id
     WHERE l.user_id = ?
     ORDER BY l.loan_id DESC"
);

$stmt->execute([$userId]);
$loans = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>

    <title>My Books - Library Management System</title>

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
            margin: 15px 0 30px;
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
    </style>

<link rel="stylesheet" href="../assets/style.css"><script defer src="../assets/app.js"></script>
</head>

<body>

<div class="container">

    <h1>Library Management System</h1>

    <h2>My Borrow Requests</h2>

    <table>

        <tr>
            <th>Request ID</th>
            <th>Book</th>
            <th>Request Date</th>
            <th>Request Status</th>
            <th>Loan Status</th>
        </tr>

        <?php foreach ($requests as $r): ?>

            <tr>
                <td><?= escape($r["request_id"]) ?></td>
                <td><?= escape($r["title"]) ?></td>
                <td><?= escape($r["request_date"]) ?></td>
                <td><?= escape($r["status"]) ?></td>
                <td><?= escape($r["loan_status"] ?? "Not Issued") ?></td>
            </tr>

        <?php endforeach; ?>

        <?php if (!$requests): ?>
            <tr><td colspan="5">No requests found.</td></tr>
        <?php endif; ?>

    </table>

    <h2>My Issued Books</h2>

    <table>

        <tr>
            <th>Loan ID</th>
            <th>Book</th>
            <th>Issue Date</th>
            <th>Due Date</th>
            <th>Return Date</th>
            <th>Status</th>
        </tr>

        <?php foreach ($loans as $loan): ?>

            <tr>
                <td><?= escape($loan["loan_id"]) ?></td>
                <td><?= escape($loan["title"]) ?></td>
                <td><?= escape($loan["issue_date"]) ?></td>
                <td><?= escape($loan["due_date"]) ?></td>
                <td><?= escape($loan["return_date"] ?? "Not Returned") ?></td>
                <td><?= escape($loan["status"]) ?></td>
            </tr>

        <?php endforeach; ?>

        <?php if (!$loans): ?>
            <tr><td colspan="6">No issued books found.</td></tr>
        <?php endif; ?>

    </table>

    <a href="books.php">Browse Books</a> |
    <a href="dashboard.php">Back to Dashboard</a>

</div>

</body>
</html>
