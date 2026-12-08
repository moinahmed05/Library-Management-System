<?php
require_once __DIR__ . "/../config/auth.php";
function renderDashboard($requiredRole, $title)
{
    requireRole($requiredRole);
    $user = $_SESSION['user'];
    $base = "/library_management_system/";
    $groups = [
        "ADMIN" => [
            ["Books", "Add, update, remove and search library books.", "admin/books.php", "BK"],
            ["Users", "View and manage library user accounts.", "admin/users.php", "US"],
            ["Create Account", "Create student or librarian accounts.", "admin/create_user.php", "+"],
            ["Registrations", "Review and approve student registrations.", "admin/registrations.php", "RG"],
            ["Payments", "Review payment records and statuses.", "admin/payments.php", "$"],
            ["Complete Payments", "Record received pending payments.", "admin/complete_payment.php", "PA"],
            ["Fines", "Manage overdue book fines.", "admin/fines.php", "FN"],
            ["Reports", "View library activity and reports.", "admin/reports.php", "RP"],
            ["System Health", "Check database and backend consistency.", "admin/backend_health_check.php", "OK"]
        ],
        "LIBRARIAN" => [
            ["Borrow Requests", "Approve or reject student book requests.", "librarian/requests.php", "RQ"],
            ["Issued Books & Returns", "View active loans and process returns.", "librarian/loans.php", "LN"],
            ["Lost Books", "Record books reported as lost.", "librarian/lost_books.php", "LS"]
        ],
        "STUDENT" => [
            ["Browse Books", "Search the catalogue and request books.", "student/books.php", "BK"],
            ["My Books", "Track requests and issued books.", "student/my_books.php", "MB"],
            ["Registration", "Check your library registration status.", "student/registration.php", "RG"],
            ["Payment History", "Review your payment records.", "student/payments.php", "$" ]
        ]
    ];
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title><?= escape($title) ?> - Library Management System</title><link rel="stylesheet" href="<?= $base ?>assets/style.css"><script defer src="<?= $base ?>assets/app.js"></script></head><body>
<div class="topline"></div><header class="navbar"><h2>Library Management System</h2></header>
<main class="container"><div class="page-top"><div><h1><?= escape($title) ?></h1><p>Welcome back. Manage your library activities from one place.</p></div><span class="badge"><?= escape($requiredRole) ?> ACCOUNT</span></div>
<section class="info"><p><strong>Email:</strong> <?= escape($user['email']) ?></p><p><strong>User ID:</strong> <?= escape($user['user_id']) ?></p><p><strong>Role:</strong> <?= escape($user['role']) ?></p></section>
<h2>Quick Access</h2><div class="dashboard-grid">
<?php foreach ($groups[$requiredRole] as $item): ?><a class="dash-card" href="<?= $base . escape($item[2]) ?>"><span class="dash-icon"><?= escape($item[3]) ?></span><strong><?= escape($item[0]) ?></strong><span><?= escape($item[1]) ?></span></a><?php endforeach; ?>
</div>
<form action="<?= $base ?>auth/logout.php" method="POST"><input type="hidden" name="csrf_token" value="<?= escape(getCSRFToken()) ?>"><button class="logout" type="submit">Log Out</button></form>
</main></body></html>
<?php } ?>