
<?php

require_once "../config/db.php";
require_once "../config/auth.php";

requireRole("LIBRARIAN");

$userId = $_SESSION["user"]["user_id"];
$message = $_SESSION["request_message"] ?? "";
unset($_SESSION["request_message"]);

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

// Handle actions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!verifyCSRFToken($_POST["csrf_token"] ?? null)) {
        http_response_code(403);
        exit("Invalid request!");
    }

    $action = $_POST["action"] ?? "";
    $requestId = filter_var(
        $_POST["request_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    try {

        if (!$requestId) {
            throw new Exception("Invalid request ID.");
        }

        // Get request
        $stmt = $conn->prepare(
            "SELECT *
             FROM borrow_requests
             WHERE request_id = ?"
        );

        $stmt->execute([$requestId]);
        $request = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$request) {
            throw new Exception("Request not found.");
        }

        // APPROVE
        if ($action === "approve") {

            if ($request["status"] !== "PENDING") {
                throw new Exception("This request has already been processed.");
            }

            $stmt = $conn->prepare(
                "UPDATE borrow_requests
                 SET status = 'APPROVED'
                 WHERE request_id = ?
                 AND status = 'PENDING'"
            );

            $stmt->execute([$requestId]);

            if (!$stmt->rowCount()) {
                throw new Exception("Request could not be approved.");
            }

            $message = "Request approved successfully!";
        }

        // REJECT
        elseif ($action === "reject") {

            if ($request["status"] !== "PENDING") {
                throw new Exception("Only pending requests can be rejected.");
            }

            $stmt = $conn->prepare(
                "UPDATE borrow_requests
                 SET status = 'REJECTED'
                 WHERE request_id = ?
                 AND status = 'PENDING'"
            );

            $stmt->execute([$requestId]);

            $message = "Request rejected successfully!";
        }

        // ISSUE BOOK
        elseif ($action === "issue") {

            if ($request["status"] !== "APPROVED") {
                throw new Exception("Only approved requests can be issued.");
            }

            // Prevent duplicate issue
            $stmt = $conn->prepare(
                "SELECT COUNT(*)
                 FROM loans
                 WHERE request_id = ?"
            );

            $stmt->execute([$requestId]);

            if ($stmt->fetchColumn()) {
                throw new Exception("This request has already been issued.");
            }

            $issueDate = date("Y-m-d");
            $dueDate = date("Y-m-d", strtotime("+14 days"));

            // Use existing stored procedure
            $stmt = $conn->prepare(
                "CALL issue_book(?, ?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $request["user_id"],
                $request["book_id"],
                $librarianId,
                $requestId,
                $issueDate,
                $dueDate
            ]);

            $stmt->closeCursor();

            $message = "Book issued successfully!";

        } else {

            throw new Exception("Invalid action.");

        }

    } catch (PDOException $e) {

        $message = "Operation failed. Check request status and book availability.";

    } catch (Exception $e) {

        $message = $e->getMessage();

    }

    $_SESSION["request_message"] = $message;

    header("Location: requests.php");
    exit();
}

// Load all requests
$stmt = $conn->query(
    "SELECT
        br.request_id,
        br.request_date,
        br.status,
        b.title,
        b.available_copies,
        s.full_name,
        s.university_id,
        l.loan_id
     FROM borrow_requests br
     JOIN users u ON br.user_id = u.user_id
     JOIN students s ON u.user_id = s.user_id
     JOIN books b ON br.book_id = b.book_id
     LEFT JOIN loans l ON br.request_id = l.request_id
     ORDER BY br.request_id DESC"
);

$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>

    <title>Borrow Requests - Library Management System</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            padding: 25px;
        }

        .container {
            max-width: 1200px;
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
            padding: 8px 10px;
            border: none;
            border-radius: 4px;
            color: white;
            cursor: pointer;
            margin: 2px;
        }

        .approve { background: #16a34a; }
        .reject { background: #dc2626; }
        .issue { background: #2563eb; }

        .message {
            background: #eff6ff;
            padding: 12px;
        }
    </style>

<link rel="stylesheet" href="../assets/style.css"><script defer src="../assets/app.js"></script>
</head>

<body>

<div class="container">

    <h1>Library Management System</h1>
    <h2>Borrow Request Management</h2>

    <?php if ($message): ?>
        <div class="message"><?= escape($message) ?></div>
    <?php endif; ?>

    <table>

        <tr>
            <th>Request ID</th>
            <th>Student</th>
            <th>University ID</th>
            <th>Book</th>
            <th>Date</th>
            <th>Status</th>
            <th>Action</th>
        </tr>

        <?php foreach ($requests as $r): ?>

            <tr>

                <td><?= escape($r["request_id"]) ?></td>
                <td><?= escape($r["full_name"]) ?></td>
                <td><?= escape($r["university_id"]) ?></td>
                <td><?= escape($r["title"]) ?></td>
                <td><?= escape($r["request_date"]) ?></td>
                <td>
                    <?= escape($r["status"]) ?>
                    <?php if ($r["loan_id"]): ?>
                        (Issued)
                    <?php endif; ?>
                </td>

                <td>

                    <?php if ($r["status"] === "PENDING"): ?>

                        <form method="POST" style="display:inline">

                            <input type="hidden" name="csrf_token"
                                   value="<?= escape(getCSRFToken()) ?>">

                            <input type="hidden" name="request_id"
                                   value="<?= escape($r["request_id"]) ?>">

                            <input type="hidden" name="action" value="approve">

                            <button class="approve">Approve</button>

                        </form>

                        <form method="POST" style="display:inline">

                            <input type="hidden" name="csrf_token"
                                   value="<?= escape(getCSRFToken()) ?>">

                            <input type="hidden" name="request_id"
                                   value="<?= escape($r["request_id"]) ?>">

                            <input type="hidden" name="action" value="reject">

                            <button class="reject">Reject</button>

                        </form>

                    <?php elseif ($r["status"] === "APPROVED" && !$r["loan_id"]): ?>

                        <form method="POST">

                            <input type="hidden" name="csrf_token"
                                   value="<?= escape(getCSRFToken()) ?>">

                            <input type="hidden" name="request_id"
                                   value="<?= escape($r["request_id"]) ?>">

                            <input type="hidden" name="action" value="issue">

                            <button class="issue">Issue Book</button>

                        </form>

                    <?php elseif ($r["loan_id"]): ?>

                        Already Issued

                    <?php else: ?>

                        No Action

                    <?php endif; ?>

                </td>

            </tr>

        <?php endforeach; ?>

        <?php if (!$requests): ?>
            <tr><td colspan="7">No requests found.</td></tr>
        <?php endif; ?>

    </table>

    <br>

    <a href="loans.php">Manage Issued Books</a> |
    <a href="dashboard.php">Back to Dashboard</a>

</div>

</body>
</html>
