<?php
require_once "../config/db.php";
require_once "../config/auth.php";

requireRole("ADMIN");

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!verifyCSRFToken($_POST["csrf_token"] ?? "")) {
        die("Invalid request!");
    }

    $registrationId = (int)($_POST["registration_id"] ?? 0);
    $action = $_POST["action"] ?? "";

    if ($registrationId > 0 && in_array($action, ["ACTIVE", "REJECTED"], true)) {

        try {
            $conn->beginTransaction();

            $stmt = $conn->prepare(
                "SELECT s.user_id
                 FROM registrations r
                 JOIN students s ON r.student_id = s.student_id
                 WHERE r.registration_id = :id
                   AND r.status = 'PENDING'"
            );

            $stmt->execute([":id" => $registrationId]);
            $student = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($student) {

                $stmt = $conn->prepare(
                    "UPDATE registrations
                     SET status = :status
                     WHERE registration_id = :id
                       AND status = 'PENDING'"
                );

                $stmt->execute([
                    ":status" => $action,
                    ":id" => $registrationId
                ]);

                if ($action === "ACTIVE") {
                    $stmt = $conn->prepare(
                        "UPDATE users
                         SET account_status = 'ACTIVE'
                         WHERE user_id = :id"
                    );

                    $stmt->execute([":id" => $student["user_id"]]);
                }

                $conn->commit();

                $message = "Registration updated successfully!";

            } else {
                $conn->rollBack();
                $message = "No pending registration found.";
            }

        } catch (PDOException $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $message = "Database error: " . $e->getMessage();
        }
    }
}

$stmt = $conn->query(
    "SELECT r.registration_id, r.registration_date, r.status,
            s.full_name, s.university_id, s.department,
            u.email
     FROM registrations r
     JOIN students s ON r.student_id = s.student_id
     JOIN users u ON s.user_id = u.user_id
     ORDER BY r.registration_id DESC"
);

$registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Registration Management</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script defer src="../assets/app.js"></script>
</head>
<body>

<h2>Student Registration Management</h2>

<p><?= escape($message) ?></p>

<p><a href="dashboard.php">Back to Dashboard</a></p>

<table border="1" cellpadding="8" cellspacing="0">

<tr>
    <th>ID</th>
    <th>Student Name</th>
    <th>University ID</th>
    <th>Department</th>
    <th>Email</th>
    <th>Date</th>
    <th>Status</th>
    <th>Action</th>
</tr>

<?php foreach ($registrations as $r): ?>

<tr>
    <td><?= escape($r["registration_id"]) ?></td>
    <td><?= escape($r["full_name"]) ?></td>
    <td><?= escape($r["university_id"]) ?></td>
    <td><?= escape($r["department"]) ?></td>
    <td><?= escape($r["email"]) ?></td>
    <td><?= escape($r["registration_date"]) ?></td>
    <td><?= escape($r["status"]) ?></td>

    <td>
        <?php if ($r["status"] === "PENDING"): ?>

            <form method="POST" style="display:inline;">

                <input type="hidden" name="csrf_token"
                       value="<?= escape(getCSRFToken()) ?>">

                <input type="hidden" name="registration_id"
                       value="<?= escape($r["registration_id"]) ?>">

                <input type="hidden" name="action" value="">

                <button type="submit"
                        onclick="this.form.action.value='ACTIVE'">
                    Approve
                </button>

                <button type="submit"
                        onclick="this.form.action.value='REJECTED'">
                    Reject
                </button>

            </form>

        <?php else: ?>

            No Action

        <?php endif; ?>
    </td>
</tr>

<?php endforeach; ?>

</table>

</body>
</html>