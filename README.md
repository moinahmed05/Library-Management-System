# EWU Smart Library — Library Management System

A role-based, web-based Library Management System built with **PHP (PDO)** and **MySQL/MariaDB**. It digitises the day-to-day work of a university library: student registration, book cataloguing, borrow requests, book issue and return, fines, lost-book charges and payment records.

> **Course Project** — Database / Web Application Development
> **Course Code & Title:** _<fill in>_  **Section:** _<fill in>_
> **Instructor:** _<fill in>_  **Semester:** _<fill in>_

## Group Members

| Name | Student ID |
|---|---|
| Moin Uddin Ahmed | 2024-3-60-690 |
| Rafid Bin Taher | 2024-3-60-781 |
| Ishtiak Ahmed Saif | 2024-3-60-689 |

---

## Table of Contents

1. [Project Overview](#1-project-overview)
2. [Objectives](#2-objectives)
3. [Technology Stack](#3-technology-stack)
4. [System Roles and Features](#4-system-roles-and-features)
5. [Business Rules](#5-business-rules)
6. [System Workflow](#6-system-workflow)
7. [Database Design](#7-database-design)
8. [Security Measures](#8-security-measures)
9. [Project Structure](#9-project-structure)
10. [Installation and Setup](#10-installation-and-setup)
11. [Sample Data and Test Accounts](#11-sample-data-and-test-accounts)
12. [Admin System Health Check](#12-admin-system-health-check)
13. [Limitations and Future Work](#13-limitations-and-future-work)

---

## 1. Project Overview

Manual library record keeping is slow and error-prone: copies are miscounted, fines are forgotten and nobody can easily tell who holds which book. This project replaces that with a centralised web application with three kinds of users (**Admin**, **Librarian**, **Student**). Each user sees only the pages for their role, and the important rules (borrowing limits, copy counts, payment ownership) are enforced **inside the database** with stored procedures, triggers and foreign keys, not only in PHP code. The data therefore stays consistent even if a page has a bug.

## 2. Objectives

- Provide secure login with role-based access control (RBAC).
- Let admins manage the book catalogue, user accounts, student registrations and payments.
- Let students search the catalogue, request books and track their loans and payments.
- Let librarians approve or reject requests, issue and return books, and record lost books.
- Keep book availability correct using transactional stored procedures.
- Track every money-related event (registration fee, fine, lost-book charge) in one `payments` table.
- Give the admin a built-in tool that checks the database for inconsistencies.

## 3. Technology Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.x (procedural, PDO with prepared statements) |
| Database | MySQL / MariaDB 10.4+ (InnoDB, foreign keys, triggers, stored procedures) |
| Frontend | HTML5, custom CSS (`assets/style.css`), small vanilla JavaScript (`assets/app.js`) |
| Fonts | Google Fonts (DM Sans, Manrope) |
| Local server | XAMPP / WAMP / LAMP (Apache + MySQL) |
| DB tool | phpMyAdmin (the SQL dump was generated with phpMyAdmin 5.2.1, MariaDB 10.4.32, PHP 8.2.12) |

## 4. System Roles and Features

### 4.1 Admin
| Page | What it does |
|---|---|
| `admin/dashboard.php` | Landing page with quick-access cards to every admin tool. |
| `admin/books.php` | Add, edit, delete and search books (by title, category or ISBN). When total copies are edited, the number of borrowed copies is preserved and the available count is recalculated. Total copies cannot go below the number currently borrowed. |
| `admin/users.php` | List all accounts and change status (`ACTIVE`, `INACTIVE`, `BLOCKED`). An admin cannot change their own status. |
| `admin/create_user.php` | Create a **Student** or **Librarian** account. The user row and profile row (plus a `PENDING` registration for students) are created in one database transaction. Passwords must be at least 8 characters and are stored hashed. |
| `admin/registrations.php` | Approve (`ACTIVE`) or reject (`REJECTED`) pending student registrations. Approval also sets the user's account to `ACTIVE`. |
| `admin/payments.php` | View all payments and manually add a payment record (registration, fine or lost book) after validating that the registration/loan really belongs to the chosen user. |
| `admin/complete_payment.php` | List `UNPAID` payments and mark them `PAID` with a payment method (cash, card, online). The payment date is set automatically. |
| `admin/fines.php` | Detects overdue loans (issued and past due, or returned late) and creates one `FINE` payment record per loan. Duplicate fines for the same loan are blocked. |
| `admin/reports.php` | Summary counts: total books, total users, issued, overdue and returned books, and total paid amount. |
| `admin/backend_health_check.php` | Runs automatic data-integrity checks (see [Section 12](#12-admin-system-health-check)). |

### 4.2 Librarian
| Page | What it does |
|---|---|
| `librarian/requests.php` | See all borrow requests. **Approve** or **Reject** pending requests, and **Issue** an approved request (calls the `issue_book` stored procedure with a 14-day due date). |
| `librarian/loans.php` | See all loans and **Return** an issued book (calls the `return_book` stored procedure). |
| `librarian/lost_books.php` | Mark an issued book as `LOST` and automatically create an `UNPAID` lost-book charge. Done in one transaction. |

### 4.3 Student
| Page | What it does |
|---|---|
| `student/books.php` | Search the catalogue, see availability and authors, and send a borrow request. |
| `student/my_books.php` | Track all requests (pending, approved, rejected) and all loans with issue, due and return dates. |
| `student/registration.php` | See the library registration status. |
| `student/payments.php` | See personal payment history (registration fee, fines, lost-book charges). |

### 4.4 Shared components
- `index.php` — login page. Already-logged-in users are redirected to their dashboard.
- `auth/login.php`, `auth/logout.php` — authentication handlers.
- `config/db.php` — PDO database connection.
- `config/auth.php` — session handling, `requireLogin()`, `requireRole()`, CSRF helpers, `escape()` for output encoding and `redirectByRole()`.
- `includes/dashboard_view.php` — one reusable dashboard template that renders the correct menu for each role.
- `test_connection.php` — small page to confirm the database connection works.

## 5. Business Rules

| # | Rule | Enforced in |
|---|---|---|
| 1 | Only **ACTIVE** accounts can log in. | `auth/login.php` |
| 2 | A student must have an **ACTIVE registration** to request or borrow books. | `check_borrow_request` trigger, `issue_book` procedure, `student/books.php` |
| 3 | A student can hold at most **3 issued books** at one time. | `issue_book` procedure |
| 4 | A book can only be issued if `available_copies > 0`. | `issue_book` procedure (row locked with `FOR UPDATE`) |
| 5 | A loan can only be issued from an **APPROVED** request that belongs to the same student and book. | `issue_book` procedure |
| 6 | One request can produce only **one loan** (`UNIQUE request_id` on `loans`). | Database index + `librarian/requests.php` |
| 7 | Standard loan period is **14 days**. | `librarian/requests.php` |
| 8 | The due date cannot be before the issue date; the return date cannot be before the issue date. | `issue_book`, `return_book` |
| 9 | Issuing a book decreases `available_copies` by 1; returning increases it by 1. | Stored procedures (inside a transaction) |
| 10 | A student cannot send a second pending request for the same book, or request a book already issued to them. | `student/books.php` |
| 11 | A user's **role can never be changed** after creation. | `prevent_user_role_change` trigger |
| 12 | Admin, librarian and student profile rows can only be linked to a user with the matching role, and profile rows cannot be deleted. | `check_*_role`, `check_*_profile_update`, `prevent_*_profile_delete` triggers |
| 13 | A payment must belong to the same user as its registration or loan. | `check_payment_owner` trigger |
| 14 | Only one **FINE** record may exist per loan. | `admin/fines.php` |
| 15 | An admin cannot change their own account status. | `admin/users.php` |

## 6. System Workflow

**Student lifecycle**

```
Admin creates student account  ->  Registration = PENDING
Admin approves registration    ->  Registration = ACTIVE, user = ACTIVE
Student searches book          ->  sends borrow request (PENDING)
Librarian approves request     ->  APPROVED
Librarian issues book          ->  loan = ISSUED, available_copies - 1
Librarian processes return     ->  loan = RETURNED, available_copies + 1
```

**Late return / lost book**

```
Loan returned late or still overdue -> Admin (fines.php) creates a FINE payment (UNPAID)
Librarian marks book as lost        -> loan = LOST + LOST_BOOK payment (UNPAID)
Admin (complete_payment.php)        -> payment becomes PAID, with method and date
```

## 7. Database Design

Database name: **`ewusmartlibrary`** (file: `ewusmartlibrary (1).sql`).

### 7.1 Tables (12)

| Table | Purpose | Key columns |
|---|---|---|
| `users` | Login accounts for all roles | `user_id`, `email` (unique), `password_hash`, `role` (ADMIN / LIBRARIAN / STUDENT), `account_status` (ACTIVE / INACTIVE / BLOCKED), `created_at` |
| `admins` | Admin profile (1:1 with `users`) | `admin_id`, `user_id` (unique), `full_name` |
| `librarians` | Librarian profile (1:1 with `users`) | `librarian_id`, `user_id` (unique), `full_name`, `phone` |
| `students` | Student profile (1:1 with `users`) | `student_id`, `user_id` (unique), `full_name`, `university_id` (unique), `department`, `phone` |
| `registrations` | Library membership of a student | `registration_id`, `student_id` (unique), `registration_date`, `status` (PENDING / ACTIVE / REJECTED) |
| `books` | Book catalogue | `book_id`, `title`, `category`, `isbn` (unique), `publisher`, `publication_year`, `total_copies`, `available_copies`, `shelf_location` |
| `authors` | Author list | `author_id`, `author_name` |
| `book_authors` | Many-to-many link between books and authors, with author order | `book_id`, `author_id`, `author_order` |
| `borrow_requests` | Student requests for a book | `request_id`, `user_id`, `book_id`, `request_date`, `status` (PENDING / APPROVED / REJECTED / CANCELLED) |
| `loans` | Issued books | `loan_id`, `user_id`, `book_id`, `librarian_id`, `request_id` (unique), `issue_date`, `due_date`, `return_date`, `status` (ISSUED / RETURNED / LOST) |
| `payments` | All money records | `payment_id`, `user_id`, `registration_id`, `loan_id`, `amount`, `payment_type` (REGISTRATION / FINE / LOST_BOOK), `payment_method` (CASH / CARD / ONLINE), `payment_status` (PAID / UNPAID / PARTIAL), `payment_date` |

### 7.2 Relationships

- `users` 1—1 `admins` / `librarians` / `students` (a user has exactly one profile, matching the role).
- `students` 1—1 `registrations`.
- `books` M—N `authors` through `book_authors`.
- `users` (student) 1—N `borrow_requests`; `books` 1—N `borrow_requests`.
- `borrow_requests` 1—0..1 `loans`; `librarians` 1—N `loans`; `books` 1—N `loans`; `users` 1—N `loans`.
- `payments` references `users`, and either `registrations` (registration fee) or `loans` (fine / lost book).

All relationships are enforced with `FOREIGN KEY` constraints.

### 7.3 Stored procedures

| Procedure | Description |
|---|---|
| `issue_book(user, book, librarian, request, issue_date, due_date)` | Runs in a transaction. Locks the student and book rows, checks the student's role/status, active registration, 3-loan limit, librarian validity, dates, copy availability and the approved request. Then inserts the loan and decreases `available_copies`. On any error it rolls back and re-raises the error. |
| `return_book(loan, return_date)` | Runs in a transaction. Confirms the loan is `ISSUED` and the return date is valid, marks it `RETURNED` and increases `available_copies`. |
| `example_procedure()` | Simple demo procedure (`SELECT * FROM books`). |

### 7.4 Triggers (11)

| Trigger | Table | Purpose |
|---|---|---|
| `check_admin_role`, `check_librarian_role`, `check_student_role` | profile tables (before insert) | The linked user must have the matching role. |
| `check_admin_profile_update`, `check_librarian_profile_update`, `check_student_profile_update` | profile tables (before update) | Prevent re-linking a profile to a user of the wrong role. |
| `prevent_admin_profile_delete`, `prevent_librarian_profile_delete`, `prevent_student_profile_delete` | profile tables (before delete) | Profiles cannot be deleted. |
| `prevent_user_role_change` | `users` (before update) | A user's role is immutable. |
| `check_borrow_request` | `borrow_requests` (before insert) | Only active, registered students may create requests. |
| `check_payment_owner` | `payments` (before insert) | Payment owner must match the registration's or loan's owner. |

## 8. Security Measures

- **Password hashing** with `password_hash()` / `password_verify()` (bcrypt). Plain-text passwords are never stored.
- **SQL injection protection** — all queries use PDO prepared statements.
- **XSS protection** — all output goes through `escape()` (`htmlspecialchars`, UTF-8).
- **CSRF protection** — every form carries a session-bound token verified with `hash_equals()`; logout is POST-only and token-checked.
- **Session fixation protection** — `session_regenerate_id(true)` after login.
- **Role-based access control** — each page calls `requireRole()`; wrong roles get HTTP 403.
- **Generic login errors** — the same message is shown for unknown email and wrong password, so accounts cannot be guessed.
- **Database-level integrity** — foreign keys, unique keys, triggers and transactional procedures with row locking (`FOR UPDATE`) prevent inconsistent data and race conditions.

## 9. Project Structure

```
library_management_system/
├── index.php                  # Login page
├── test_connection.php        # DB connection test
├── ewusmartlibrary (1).sql    # Database dump (schema + sample data + triggers + procedures)
├── config/
│   ├── db.php                 # PDO connection settings
│   └── auth.php               # Session, RBAC, CSRF, helpers
├── auth/
│   ├── login.php              # Login handler
│   └── logout.php             # Logout handler
├── includes/
│   └── dashboard_view.php     # Shared role-based dashboard template
├── admin/                     # Admin module (9 pages + dashboard)
├── librarian/                 # Librarian module (3 pages + dashboard)
├── student/                   # Student module (4 pages + dashboard)
└── assets/
    ├── style.css              # Styling
    └── app.js                 # Small UI helpers (prevents double form submit)
```

## 10. Installation and Setup

**Requirements:** PHP 8.0+ and MySQL/MariaDB 10.4+ (XAMPP is the easiest option).

1. **Copy the project.** Place the `library_management_system` folder inside the web root (for XAMPP: `C:\xampp\htdocs\`).
2. **Start services.** Start **Apache** and **MySQL** from the XAMPP control panel.
3. **Import the database.**
   - Open `http://localhost/phpmyadmin`.
   - Create a database named **`ewusmartlibrary`** (collation `utf8mb4_general_ci`).
   - Select it, go to **Import**, choose `ewusmartlibrary (1).sql` and click **Go**.
4. **Check the connection settings** in `config/db.php` (defaults: host `localhost`, user `root`, empty password). Change them if your MySQL is configured differently.
5. **Test the connection** at `http://localhost/library_management_system/test_connection.php`. It should print "Database Connected Successfully!".
6. **Open the application** at `http://localhost/library_management_system/`.

> **Note:** redirects use the absolute path `/library_management_system/`. Keep the folder name unchanged, or update the paths in `config/auth.php`, `auth/logout.php` and `includes/dashboard_view.php`.

## 11. Sample Data and Test Accounts

The SQL dump includes demo data: 5 admins, 8 librarians, 9 students, 10 books with 10 authors, requests, loans and payments covering returned, late and lost cases.

| Role | Example login emails |
|---|---|
| Admin | `admin1@gmail.com` … `admin5@gmail.com` |
| Librarian | `librarian1@gmail.com` … `librarian5@gmail.com` |
| Student | `student1@gmail.com` … `student5@gmail.com` |

Passwords are stored only as bcrypt hashes, so they cannot be read from the SQL file. _<Add the demo password your group uses here.>_ If you forget it, generate a new hash and update the user in phpMyAdmin:

```bash
php -r "echo password_hash('YourNewPassword', PASSWORD_DEFAULT);"
```

Notes on the seeded data: some accounts are `BLOCKED` or `INACTIVE` on purpose (for example `student2@gmail.com` is blocked) to demonstrate that such accounts cannot log in.

## 12. Admin System Health Check

`admin/backend_health_check.php` is a self-diagnosis page. It verifies that:

- all required tables exist;
- the stored procedures (`issue_book`, `return_book`) exist and triggers are present;
- every user has the correct profile for their role;
- no student has duplicate registrations;
- payment ownership is consistent with registrations and loans;
- loans are consistent with their borrow requests;
- `available_copies` is never negative or above `total_copies`;
- no loan has duplicate fine records or invalid dates;
- registration payments point to valid registrations.

Each check shows a pass/fail result with a count, making it easy to demonstrate data integrity during evaluation.

## 13. Limitations and Future Work

- **Fine amounts are entered manually** by the admin; an automatic per-day fine rate is not yet implemented.
- Overdue fines are generated on demand (when the admin opens/uses the Fines page), not by a scheduled job.
- Students cannot yet register themselves online, cancel their own requests or renew a loan (the `CANCELLED` request status exists in the schema for future use).
- Authors are displayed in the student catalogue, but the admin page does not yet manage authors (add/edit) directly.
- No password-reset, e-mail/SMS notification or login rate-limiting.
- Database credentials are stored directly in `config/db.php`; a production deployment should use a dedicated MySQL user and environment-based configuration, and HTTPS.

**Possible extensions:** automatic fine calculation, e-mail reminders for due dates, book reservation queue, barcode/QR scanning, richer reports with charts and CSV/PDF export, and a REST API for a mobile app.

---

_Developed by Moin Uddin Ahmed (2024-3-60-690), Rafid Bin Taher (2024-3-60-781) and Ishtiak Ahmed Saif (2024-3-60-689) for academic purposes._
