
<?php

require_once "../config/db.php";
require_once "../config/auth.php";

requireRole("STUDENT");

$userId = $_SESSION["user"]["user_id"];
$message = $_SESSION["book_message"] ?? "";
unset($_SESSION["book_message"]);

// Send borrow request
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!verifyCSRFToken($_POST["csrf_token"] ?? null)) {
        http_response_code(403);
        exit("Invalid request!");
    }

    $bookId = filter_var($_POST["book_id"] ?? null, FILTER_VALIDATE_INT);

    try {

        if (!$bookId) {
            throw new Exception("Invalid book.");
        }

        // Check active registration
        $stmt = $conn->prepare(
            "SELECT COUNT(*)
             FROM registrations r
             JOIN students s ON r.student_id = s.student_id
             WHERE s.user_id = ?
             AND r.status = 'ACTIVE'"
        );

        $stmt->execute([$userId]);

        if (!$stmt->fetchColumn()) {
            throw new Exception("Your student registration is not active.");
        }

        // Check book availability
        $stmt = $conn->prepare(
            "SELECT available_copies
             FROM books
             WHERE book_id = ?"
        );

        $stmt->execute([$bookId]);
        $book = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$book) {
            throw new Exception("Book not found.");
        }

        if ($book["available_copies"] < 1) {
            throw new Exception("This book is currently unavailable.");
        }

        // Prevent duplicate pending request
        $stmt = $conn->prepare(
            "SELECT COUNT(*)
             FROM borrow_requests
             WHERE user_id = ?
             AND book_id = ?
             AND status = 'PENDING'"
        );

        $stmt->execute([$userId, $bookId]);

        if ($stmt->fetchColumn()) {
            throw new Exception("You already have a pending request for this book.");
        }

        // Prevent requesting a book already issued to this student
        $stmt = $conn->prepare(
            "SELECT COUNT(*)
             FROM loans
             WHERE user_id = ?
             AND book_id = ?
             AND status = 'ISSUED'"
        );

        $stmt->execute([$userId, $bookId]);

        if ($stmt->fetchColumn()) {
            throw new Exception("You already have this book issued.");
        }

        // Create request
        $stmt = $conn->prepare(
            "INSERT INTO borrow_requests
             (user_id, book_id, request_date, status)
             VALUES (?, ?, CURDATE(), 'PENDING')"
        );

        $stmt->execute([$userId, $bookId]);

        $message = "Borrow request submitted successfully!";

    } catch (PDOException $e) {

        $message = "Request failed. Please try again.";

    } catch (Exception $e) {

        $message = $e->getMessage();

    }

    $_SESSION["book_message"] = $message;

    header("Location: books.php");
    exit();
}

// Search books
$search = trim($_GET["search"] ?? "");

$stmt = $conn->prepare(
    "SELECT *
     FROM books
     WHERE title LIKE ?
        OR category LIKE ?
        OR isbn LIKE ?
     ORDER BY title"
);

$keyword = "%" . $search . "%";

$stmt->execute([$keyword, $keyword, $keyword]);
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Available Books - Library Management System</title>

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
            padding: 11px;
            text-align: left;
        }

        th {
            background: #1e293b;
            color: white;
        }

        input {
            padding: 10px;
            margin: 8px 0;
        }

        button {
            padding: 9px 13px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .message {
            background: #eff6ff;
            padding: 12px;
            margin: 15px 0;
        }
    </style>
<link rel="stylesheet" href="../assets/style.css"><script defer src="../assets/app.js"></script>
</head>

<body>

<div class="container">

    <h1>Library Management System</h1>
    <h2>Available Books</h2>

    <?php if ($message): ?>
        <div class="message"><?= escape($message) ?></div>
    <?php endif; ?>

    <form method="GET">
        <input type="text" name="search"
               placeholder="Search books..."
               value="<?= escape($search) ?>">

        <button type="submit">Search</button>
        <a href="books.php">Show All</a>
    </form>

    <table>

        <tr>
            <th>Title</th>
            <th>Category</th>
            <th>Author</th>
            <th>Available</th>
            <th>Request</th>
        </tr>

        <?php foreach ($books as $book): ?>

            <tr>
                <td><?= escape($book["title"]) ?></td>
                <td><?= escape($book["category"]) ?></td>

                <td>
                    <?php
                    $authorStmt = $conn->prepare(
                        "SELECT GROUP_CONCAT(a.author_name ORDER BY ba.author_order SEPARATOR ', ')
                         FROM book_authors ba
                         JOIN authors a ON ba.author_id = a.author_id
                         WHERE ba.book_id = ?"
                    );

                    $authorStmt->execute([$book["book_id"]]);
                    echo escape($authorStmt->fetchColumn() ?: "Not specified");
                    ?>
                </td>

                <td><?= escape($book["available_copies"]) ?></td>

                <td>
                    <?php if ($book["available_copies"] > 0): ?>

                        <form method="POST">

                            <input type="hidden" name="csrf_token"
                                   value="<?= escape(getCSRFToken()) ?>">

                            <input type="hidden" name="book_id"
                                   value="<?= escape($book["book_id"]) ?>">

                            <button type="submit">Request Book</button>

                        </form>

                    <?php else: ?>

                        Not Available

                    <?php endif; ?>
                </td>
            </tr>

        <?php endforeach; ?>

        <?php if (!$books): ?>
            <tr>
                <td colspan="5">No books found.</td>
            </tr>
        <?php endif; ?>

    </table>

    <br>

    <a href="my_books.php">My Requests & Books</a> |
    <a href="dashboard.php">Back to Dashboard</a>

</div>

</body>
</html>
