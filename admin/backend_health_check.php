
<?php
require_once "../config/db.php";
require_once "../config/auth.php";

requireRole("ADMIN");

$checks = [];

function runCheck($conn, $title, $sql) {
    try {
        $stmt = $conn->query($sql);
        $count = (int)$stmt->fetchColumn();

        return [
            "title" => $title,
            "count" => $count,
            "passed" => ($count === 0),
            "error" => null
        ];
    } catch (PDOException $e) {
        return [
            "title" => $title,
            "count" => null,
            "passed" => false,
            "error" => $e->getMessage()
        ];
    }
}

// 1. Required tables
$requiredTables = [
    "users", "admins", "librarians", "students",
    "registrations", "books", "authors",
    "book_authors", "borrow_requests",
    "loans", "payments"
];

$stmt = $conn->query(
    "SELECT TABLE_NAME
     FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = DATABASE()"
);

$existingTables = $stmt->fetchAll(PDO::FETCH_COLUMN);

$missingTables = array_diff($requiredTables, $existingTables);

$checks[] = [
    "title" => "Required database tables",
    "count" => count($missingTables),
    "passed" => count($missingTables) === 0,
    "error" => count($missingTables)
        ? "Missing: " . implode(", ", $missingTables)
        : null
];

// 2. Stored procedures
$stmt = $conn->query(
    "SELECT ROUTINE_NAME
     FROM information_schema.ROUTINES
     WHERE ROUTINE_SCHEMA = DATABASE()
       AND ROUTINE_TYPE = 'PROCEDURE'"
);

$procedures = $stmt->fetchAll(PDO::FETCH_COLUMN);

foreach (["issue_book", "return_book"] as $procedure) {
    $checks[] = [
        "title" => "Procedure: " . $procedure,
        "count" => in_array($procedure, $procedures) ? 0 : 1,
        "passed" => in_array($procedure, $procedures),
        "error" => in_array($procedure, $procedures)
            ? null : "Procedure not found"
    ];
}

// 3. Trigger existence
$stmt = $conn->query(
    "SELECT COUNT(*)
     FROM information_schema.TRIGGERS
     WHERE TRIGGER_SCHEMA = DATABASE()"
);

$triggerCount = (int)$stmt->fetchColumn();

$checks[] = [
    "title" => "Database triggers exist",
    "count" => $triggerCount,
    "passed" => $triggerCount > 0,
    "error" => $triggerCount > 0 ? null : "No triggers found"
];

// 4. User/profile role consistency
$checks[] = runCheck(
    $conn,
    "User and profile role consistency",
    "SELECT COUNT(*)
     FROM users u
     LEFT JOIN admins a ON a.user_id = u.user_id
     LEFT JOIN librarians l ON l.user_id = u.user_id
     LEFT JOIN students s ON s.user_id = u.user_id
     WHERE
       (u.role = 'ADMIN' AND
          (a.user_id IS NULL OR l.user_id IS NOT NULL
           OR s.user_id IS NOT NULL))
       OR
       (u.role = 'LIBRARIAN' AND
          (l.user_id IS NULL OR a.user_id IS NOT NULL
           OR s.user_id IS NOT NULL))
       OR
       (u.role = 'STUDENT' AND
          (s.user_id IS NULL OR a.user_id IS NOT NULL
           OR l.user_id IS NOT NULL))"
);

// 5. Duplicate student registrations
$checks[] = runCheck(
    $conn,
    "Duplicate student registrations",
    "SELECT COUNT(*)
     FROM (
       SELECT student_id
       FROM registrations
       GROUP BY student_id
       HAVING COUNT(*) > 1
     ) x"
);

// 6. Payment ownership validation
$checks[] = runCheck(
    $conn,
    "Payment ownership consistency",
    "SELECT COUNT(*)
     FROM payments p
     LEFT JOIN registrations r
       ON r.registration_id = p.registration_id
     LEFT JOIN students s
       ON s.student_id = r.student_id
     LEFT JOIN loans l
       ON l.loan_id = p.loan_id
     WHERE
       (p.registration_id IS NOT NULL
        AND (r.registration_id IS NULL
             OR s.user_id <> p.user_id))
       OR
       (p.loan_id IS NOT NULL
        AND (l.loan_id IS NULL
             OR l.user_id <> p.user_id))"
);

// 7. Loan and request consistency
$checks[] = runCheck(
    $conn,
    "Loan and borrow request consistency",
    "SELECT COUNT(*)
     FROM loans l
     LEFT JOIN borrow_requests r
       ON r.request_id = l.request_id
     WHERE l.request_id IS NOT NULL
       AND (r.request_id IS NULL
            OR r.user_id <> l.user_id
            OR r.book_id <> l.book_id)"
);

// 8. Book copies valid
$checks[] = runCheck(
    $conn,
    "Book copy limits",
    "SELECT COUNT(*)
     FROM books
     WHERE available_copies < 0
        OR total_copies < 0
        OR available_copies > total_copies"
);

// 9. Duplicate fine payments
$checks[] = runCheck(
    $conn,
    "Duplicate fine records",
    "SELECT COUNT(*)
     FROM (
       SELECT loan_id
       FROM payments
       WHERE payment_type = 'FINE'
         AND loan_id IS NOT NULL
       GROUP BY loan_id
       HAVING COUNT(*) > 1
     ) x"
);

// 10. Loan date validity
$checks[] = runCheck(
    $conn,
    "Invalid loan dates",
    "SELECT COUNT(*)
     FROM loans
     WHERE due_date < issue_date
        OR (return_date IS NOT NULL
            AND return_date < issue_date)"
);

// 11. Registration payment owner check
$checks[] = runCheck(
    $conn,
    "Registration payment reference validity",
    "SELECT COUNT(*)
     FROM payments
     WHERE payment_type = 'REGISTRATION'
       AND registration_id IS NULL"
);

$passedCount = 0;

foreach ($checks as $check) {
    if ($check["passed"]) {
        $passedCount++;
    }
}

$totalChecks = count($checks);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Backend Health Check</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f2f4f8;
            padding: 25px;
        }

        .container {
            max-width: 950px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }

        th {
            background: #263449;
            color: white;
        }

        .pass {
            color: green;
            font-weight: bold;
        }

        .fail {
            color: red;
            font-weight: bold;
        }

        .summary {
            padding: 15px;
            background: #eef5ff;
            margin-bottom: 20px;
            border-radius: 8px;
        }
    </style>
<link rel="stylesheet" href="../assets/style.css"><script defer src="../assets/app.js"></script>
</head>

<body>

<div class="container">

<h2>Library Management System</h2>
<h3>Backend Health Check</h3>

<div class="summary">
    <h3>
        <?= $passedCount ?> / <?= $totalChecks ?> checks passed
    </h3>
</div>

<table>
<tr>
    <th>Test</th>
    <th>Result</th>
    <th>Details</th>
</tr>

<?php foreach ($checks as $check): ?>
<tr>
    <td><?= escape($check["title"]) ?></td>

    <td class="<?= $check["passed"] ? 'pass' : 'fail' ?>">
        <?= $check["passed"] ? "PASS" : "FAIL" ?>
    </td>

    <td>
        <?php
        if ($check["error"]) {
            echo escape($check["error"]);
        } else {
            echo "Count: " . escape($check["count"]);
        }
        ?>
    </td>
</tr>
<?php endforeach; ?>

</table>

<p>
    <a href="dashboard.php">Back to Admin Dashboard</a>
</p>

</div>
</body>
</html>
