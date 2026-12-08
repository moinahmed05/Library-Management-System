
<?php
require_once "../config/db.php";
require_once "../config/auth.php";

requireRole("STUDENT");

$userId = $_SESSION["user"]["user_id"];

$stmt = $conn->prepare(
    "SELECT s.full_name, r.registration_id,
            r.registration_date, r.status
     FROM students s
     LEFT JOIN registrations r ON s.student_id = r.student_id
     WHERE s.user_id = :user_id"
);

$stmt->execute([":user_id" => $userId]);
$registration = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Registration</title>
<link rel="stylesheet" href="../assets/style.css"><script defer src="../assets/app.js"></script>
</head>
<body>

<h2>My Registration Status</h2>

<p><a href="dashboard.php">Back to Dashboard</a></p>

<?php if (!$registration): ?>
    <p>Student profile not found.</p>

<?php elseif (!$registration["registration_id"]): ?>
    <p>No registration record found.</p>

<?php else: ?>
    <p><b>Name:</b> <?= escape($registration["full_name"]) ?></p>
    <p><b>Registration ID:</b>
        <?= escape($registration["registration_id"]) ?></p>
    <p><b>Registration Date:</b>
        <?= escape($registration["registration_date"]) ?></p>
    <p><b>Status:</b>
        <?= escape($registration["status"]) ?></p>
<?php endif; ?>

</body>
</html>
