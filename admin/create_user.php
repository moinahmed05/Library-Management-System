
<?php
require_once "../config/db.php";
require_once "../config/auth.php";

requireRole("ADMIN");

$message = "";
$messageColor = "red";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!verifyCSRFToken($_POST["csrf_token"] ?? "")) {
        die("Invalid request!");
    }

    $role = $_POST["role"] ?? "";
    $name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $phone = trim($_POST["phone"] ?? "");

    $universityId = trim($_POST["university_id"] ?? "");
    $department = trim($_POST["department"] ?? "");

    if (
        !in_array($role, ["STUDENT", "LIBRARIAN"], true) ||
        $name === "" ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($password) < 8
    ) {
        $message = "Please enter valid information. Password must be at least 8 characters.";
    } elseif (
        $role === "STUDENT" &&
        ($universityId === "" || $department === "")
    ) {
        $message = "University ID and Department are required for students.";
    } else {

        try {
            $conn->beginTransaction();

            // Create login account
            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare(
                "INSERT INTO users (email, password_hash, role)
                 VALUES (?, ?, ?)"
            );

            $stmt->execute([
                $email,
                $hashedPassword,
                $role
            ]);

            $userId = (int)$conn->lastInsertId();

            if ($role === "STUDENT") {

                // Create student profile
                $stmt = $conn->prepare(
                    "INSERT INTO students
                     (user_id, full_name, university_id, department, phone)
                     VALUES (?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    $userId,
                    $name,
                    $universityId,
                    $department,
                    $phone !== "" ? $phone : null
                ]);

                $studentId = (int)$conn->lastInsertId();

                // Create pending registration
                $stmt = $conn->prepare(
                    "INSERT INTO registrations
                     (student_id, registration_date, status)
                     VALUES (?, CURDATE(), 'PENDING')"
                );

                $stmt->execute([$studentId]);

            } else {

                // Create librarian profile
                $stmt = $conn->prepare(
                    "INSERT INTO librarians
                     (user_id, full_name, phone)
                     VALUES (?, ?, ?)"
                );

                $stmt->execute([
                    $userId,
                    $name,
                    $phone !== "" ? $phone : null
                ]);
            }

            $conn->commit();

            $message = $role . " account created successfully!";
            $messageColor = "green";

        } catch (PDOException $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            if ($e->getCode() == "23000") {
                $message = "Email or University ID already exists, or a database constraint was violated.";
            } else {
                $message = "Database error. Please check the database structure and triggers.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Create User - Library Management System</title>
<link rel="stylesheet" href="../assets/style.css"><script defer src="../assets/app.js"></script>
</head>

<body>

<h2>Create Student / Librarian Account</h2>

<p>
    <a href="dashboard.php">Back to Dashboard</a>
</p>

<p style="color:<?= escape($messageColor) ?>;">
    <?= escape($message) ?>
</p>

<form method="POST">

    <input type="hidden" name="csrf_token"
           value="<?= escape(getCSRFToken()) ?>">

    <label>Account Type:</label><br>

    <select name="role" required>
        <option value="STUDENT">Student</option>
        <option value="LIBRARIAN">Librarian</option>
    </select>

    <br><br>

    <label>Full Name:</label><br>
    <input type="text" name="full_name" maxlength="100" required>

    <br><br>

    <label>Email:</label><br>
    <input type="email" name="email" maxlength="100" required>

    <br><br>

    <label>Password:</label><br>
    <input type="password" name="password"
           minlength="8" required>

    <br><br>

    <label>Phone:</label><br>
    <input type="text" name="phone" maxlength="20">

    <br><br>

    <label>University ID (Student only):</label><br>
    <input type="text" name="university_id" maxlength="30">

    <br><br>

    <label>Department (Student only):</label><br>
    <input type="text" name="department" maxlength="50">

    <br><br>

    <button type="submit">Create Account</button>

</form>

</body>
</html>
