
<?php
require_once "../config/db.php";
require_once "../config/auth.php";

requireRole("ADMIN");

$queries = [
    "Total Books" =>
        "SELECT COUNT(*) FROM books",

    "Total Users" =>
        "SELECT COUNT(*) FROM users",

    "Currently Issued Books" =>
        "SELECT COUNT(*) FROM loans WHERE status = 'ISSUED'",

    "Overdue Books" =>
        "SELECT COUNT(*) FROM loans
         WHERE status = 'ISSUED' AND due_date < CURDATE()",

    "Returned Books" =>
        "SELECT COUNT(*) FROM loans WHERE status = 'RETURNED'",

    "Total Paid Amount" =>
        "SELECT COALESCE(SUM(amount), 0)
         FROM payments WHERE payment_status = 'PAID'"
];

$reports = [];

foreach ($queries as $label => $sql) {
    $stmt = $conn->query($sql);
    $reports[$label] = $stmt->fetchColumn();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Library Reports</title>
<link rel="stylesheet" href="../assets/style.css"><script defer src="../assets/app.js"></script>
</head>
<body>

<h2>Library Management System Reports</h2>

<p><a href="dashboard.php">Back to Dashboard</a></p>

<table border="1" cellpadding="10" cellspacing="0">
<tr>
    <th>Report Name</th>
    <th>Result</th>
</tr>

<?php foreach ($reports as $label => $value): ?>
<tr>
    <td><?= escape($label) ?></td>
    <td><?= escape($value) ?></td>
</tr>
<?php endforeach; ?>

</table>

</body>
</html>
