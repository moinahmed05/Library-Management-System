
<?php

require_once "../config/db.php";
require_once "../config/auth.php";

requireRole("ADMIN");

$message = "";
$editBook = null;

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!verifyCSRFToken($_POST["csrf_token"] ?? null)) {
        http_response_code(403);
        exit("Invalid request!");
    }

    $action = $_POST["action"] ?? "";

    try {

        // ADD BOOK
        if ($action === "add") {

            $title = trim($_POST["title"] ?? "");
            $category = trim($_POST["category"] ?? "");
            $isbn = trim($_POST["isbn"] ?? "");
            $publisher = trim($_POST["publisher"] ?? "");
            $year = $_POST["publication_year"] ?? "";
            $total = filter_var($_POST["total_copies"] ?? null, FILTER_VALIDATE_INT);
            $shelf = trim($_POST["shelf_location"] ?? "");

            if ($title === "" || $category === "" || $isbn === ""
                || $total === false || $total < 1) {
                throw new Exception("Please enter valid book information.");
            }

            $year = ($year === "") ? null : filter_var($year, FILTER_VALIDATE_INT);

            if ($year !== null && ($year === false || $year < 1000 || $year > 2100)) {
                throw new Exception("Invalid publication year.");
            }

            $sql = "INSERT INTO books
                    (title, category, isbn, publisher, publication_year,
                     total_copies, available_copies, shelf_location)
                    VALUES
                    (:title, :category, :isbn, :publisher, :year,
                     :total, :available, :shelf)";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ":title" => $title,
                ":category" => $category,
                ":isbn" => $isbn,
                ":publisher" => $publisher ?: null,
                ":year" => $year,
                ":total" => $total,
                ":available" => $total,
                ":shelf" => $shelf ?: null
            ]);

            $message = "Book added successfully!";
        }

        // UPDATE BOOK
        elseif ($action === "update") {

            $id = filter_var($_POST["book_id"] ?? null, FILTER_VALIDATE_INT);
            $title = trim($_POST["title"] ?? "");
            $category = trim($_POST["category"] ?? "");
            $isbn = trim($_POST["isbn"] ?? "");
            $publisher = trim($_POST["publisher"] ?? "");
            $year = $_POST["publication_year"] ?? "";
            $total = filter_var($_POST["total_copies"] ?? null, FILTER_VALIDATE_INT);
            $shelf = trim($_POST["shelf_location"] ?? "");

            if (!$id || $title === "" || $category === "" || $isbn === ""
                || $total === false || $total < 1) {
                throw new Exception("Please enter valid book information.");
            }

            $year = ($year === "") ? null : filter_var($year, FILTER_VALIDATE_INT);

            if ($year !== null && ($year === false || $year < 1000 || $year > 2100)) {
                throw new Exception("Invalid publication year.");
            }

            $stmt = $conn->prepare(
                "SELECT total_copies, available_copies
                 FROM books WHERE book_id = :id"
            );

            $stmt->execute([":id" => $id]);
            $oldBook = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$oldBook) {
                throw new Exception("Book not found.");
            }

            // Keep the number of currently borrowed copies unchanged
            $borrowed = $oldBook["total_copies"] - $oldBook["available_copies"];
            $available = $total - $borrowed;

            if ($available < 0) {
                throw new Exception("Total copies cannot be less than borrowed copies.");
            }

            $sql = "UPDATE books SET
                    title = :title,
                    category = :category,
                    isbn = :isbn,
                    publisher = :publisher,
                    publication_year = :year,
                    total_copies = :total,
                    available_copies = :available,
                    shelf_location = :shelf
                    WHERE book_id = :id";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ":title" => $title,
                ":category" => $category,
                ":isbn" => $isbn,
                ":publisher" => $publisher ?: null,
                ":year" => $year,
                ":total" => $total,
                ":available" => $available,
                ":shelf" => $shelf ?: null,
                ":id" => $id
            ]);

            $message = "Book updated successfully!";
        }

        // DELETE BOOK
        elseif ($action === "delete") {

            $id = filter_var($_POST["book_id"] ?? null, FILTER_VALIDATE_INT);

            if (!$id) {
                throw new Exception("Invalid book ID.");
            }

            $stmt = $conn->prepare(
                "DELETE FROM books WHERE book_id = :id"
            );

            $stmt->execute([":id" => $id]);

            $message = "Book deleted successfully!";
        }

        else {
            throw new Exception("Invalid action.");
        }

    } catch (PDOException $e) {

        $message = "Operation failed. Check ISBN or existing book records.";

    } catch (Exception $e) {

        $message = $e->getMessage();

    }

    $_SESSION["book_message"] = $message;

    header("Location: books.php");
    exit();
}

// Show message after redirect
$message = $_SESSION["book_message"] ?? "";
unset($_SESSION["book_message"]);

// Load book for editing
if (isset($_GET["edit"])) {

    $id = filter_var($_GET["edit"], FILTER_VALIDATE_INT);

    if ($id) {
        $stmt = $conn->prepare(
            "SELECT * FROM books WHERE book_id = :id"
        );

        $stmt->execute([":id" => $id]);
        $editBook = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

// Search books
$search = trim($_GET["search"] ?? "");

$sql = "SELECT * FROM books
        WHERE title LIKE :search
        OR category LIKE :search
        OR isbn LIKE :search
        ORDER BY book_id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([":search" => "%".$search."%"]);

$books = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>

    <title>Book Management - Library Management System</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            margin: 0;
            padding: 25px;
        }

        .container {
            max-width: 1100px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
        }

        h1, h2 {
            color: #1e293b;
        }

        input {
            padding: 10px;
            margin: 5px 0 12px;
            width: 95%;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
        }

        button, .edit {
            padding: 9px 14px;
            border: none;
            border-radius: 5px;
            color: white;
            cursor: pointer;
            text-decoration: none;
        }

        .save {
            background: #2563eb;
        }

        .delete {
            background: #dc2626;
        }

        .edit {
            background: #16a34a;
            display: inline-block;
        }

        .message {
            background: #eff6ff;
            padding: 12px;
            margin: 15px 0;
            border-radius: 5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            padding: 10px;
            border: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #1e293b;
            color: white;
        }

        .search-box {
            width: 250px;
        }

    </style>

<link rel="stylesheet" href="../assets/style.css"><script defer src="../assets/app.js"></script>
</head>

<body>

<div class="container">

    <h1>Library Management System</h1>
    <h2>Book Management</h2>

    <?php if ($message): ?>
        <div class="message">
            <?= escape($message) ?>
        </div>
    <?php endif; ?>

    <h2><?= $editBook ? "Update Book" : "Add New Book" ?></h2>

    <form method="POST" action="books.php">

        <input type="hidden" name="csrf_token"
               value="<?= escape(getCSRFToken()) ?>">

        <input type="hidden" name="action"
               value="<?= $editBook ? "update" : "add" ?>">

        <?php if ($editBook): ?>
            <input type="hidden" name="book_id"
                   value="<?= escape($editBook["book_id"]) ?>">
        <?php endif; ?>

        <label>Book Title</label>
        <input type="text" name="title" required
               value="<?= escape($editBook["title"] ?? "") ?>">

        <label>Category</label>
        <input type="text" name="category" required
               value="<?= escape($editBook["category"] ?? "") ?>">

        <label>ISBN</label>
        <input type="text" name="isbn" required
               value="<?= escape($editBook["isbn"] ?? "") ?>">

        <label>Publisher</label>
        <input type="text" name="publisher"
               value="<?= escape($editBook["publisher"] ?? "") ?>">

        <label>Publication Year</label>
        <input type="number" name="publication_year"
               min="1000" max="2100"
               value="<?= escape($editBook["publication_year"] ?? "") ?>">

        <label>Total Copies</label>
        <input type="number" name="total_copies" min="1" required
               value="<?= escape($editBook["total_copies"] ?? "1") ?>">

        <label>Shelf Location</label>
        <input type="text" name="shelf_location"
               value="<?= escape($editBook["shelf_location"] ?? "") ?>">

        <button class="save" type="submit">
            <?= $editBook ? "Update Book" : "Add Book" ?>
        </button>

        <?php if ($editBook): ?>
            <a href="books.php">Cancel Edit</a>
        <?php endif; ?>

    </form>

    <hr>

    <h2>All Books</h2>

    <form method="GET">
        <input class="search-box" type="text" name="search"
               placeholder="Search title, category or ISBN"
               value="<?= escape($search) ?>">

        <button class="save" type="submit">Search</button>
        <a href="books.php">Show All</a>
    </form>

    <table>

        <tr>
            <th>ID</th>
            <th>Title</th>
            <th>Category</th>
            <th>ISBN</th>
            <th>Total</th>
            <th>Available</th>
            <th>Shelf</th>
            <th>Actions</th>
        </tr>

        <?php foreach ($books as $book): ?>

            <tr>

                <td><?= escape($book["book_id"]) ?></td>
                <td><?= escape($book["title"]) ?></td>
                <td><?= escape($book["category"]) ?></td>
                <td><?= escape($book["isbn"]) ?></td>
                <td><?= escape($book["total_copies"]) ?></td>
                <td><?= escape($book["available_copies"]) ?></td>
                <td><?= escape($book["shelf_location"]) ?></td>

                <td>

                    <a class="edit"
                       href="books.php?edit=<?= escape($book["book_id"]) ?>">
                       Edit
                    </a>

                    <form method="POST" action="books.php"
                          onsubmit="return confirm('Are you sure you want to delete this book?');">

                        <input type="hidden" name="csrf_token"
                               value="<?= escape(getCSRFToken()) ?>">

                        <input type="hidden" name="action" value="delete">

                        <input type="hidden" name="book_id"
                               value="<?= escape($book["book_id"]) ?>">

                        <button class="delete" type="submit">
                            Delete
                        </button>

                    </form>

                </td>

            </tr>

        <?php endforeach; ?>

        <?php if (count($books) === 0): ?>
            <tr>
                <td colspan="8">No books found.</td>
            </tr>
        <?php endif; ?>

    </table>

    <br>

    <a href="dashboard.php">Back to Dashboard</a>

</div>

</body>
</html>
