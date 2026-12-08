-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 07, 2026 at 04:53 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ewusmartlibrary`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `example_procedure` ()   BEGIN
    SELECT * FROM books;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `issue_book` (IN `p_user_id` INT, IN `p_book_id` INT, IN `p_librarian_id` INT, IN `p_request_id` INT, IN `p_issue_date` DATE, IN `p_due_date` DATE)   BEGIN
    DECLARE v_role VARCHAR(20);
    DECLARE v_account_status VARCHAR(20);
    DECLARE v_available INT;
    DECLARE v_count INT;
    DECLARE v_active_loans INT;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    -- Check student account
    SELECT role, account_status
    INTO v_role, v_account_status
    FROM users
    WHERE user_id = p_user_id
    FOR UPDATE;

    IF v_role <> 'STUDENT' OR v_account_status <> 'ACTIVE' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Only active students can borrow books';
    END IF;

    -- Check active registration
    SELECT COUNT(*)
    INTO v_count
    FROM students s
    JOIN registrations r
        ON s.student_id = r.student_id
    WHERE s.user_id = p_user_id
      AND r.status = 'ACTIVE';

    IF v_count = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Student registration is not active';
    END IF;

    -- Check maximum 3 active loans
    SELECT COUNT(*)
    INTO v_active_loans
    FROM loans
    WHERE user_id = p_user_id
      AND status = 'ISSUED';

    IF v_active_loans >= 3 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Student cannot borrow more than 3 books';
    END IF;

    -- Check librarian
    SELECT COUNT(*)
    INTO v_count
    FROM librarians l
    JOIN users u ON l.user_id = u.user_id
    WHERE l.librarian_id = p_librarian_id
      AND u.role = 'LIBRARIAN'
      AND u.account_status = 'ACTIVE';

    IF v_count = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Invalid or inactive librarian';
    END IF;

    -- Check dates
    IF p_due_date < p_issue_date THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Due date cannot be before issue date';
    END IF;

    -- Check book availability
    SELECT available_copies
    INTO v_available
    FROM books
    WHERE book_id = p_book_id
    FOR UPDATE;

    IF v_available <= 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Book is not available';
    END IF;

    -- Check approved request, if provided
    IF p_request_id IS NOT NULL THEN

        SELECT COUNT(*)
        INTO v_count
        FROM borrow_requests
        WHERE request_id = p_request_id
          AND user_id = p_user_id
          AND book_id = p_book_id
          AND status = 'APPROVED';

        IF v_count = 0 THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Invalid or unapproved borrow request';
        END IF;

    END IF;

    -- Insert loan record
    INSERT INTO loans
    (user_id, book_id, librarian_id, request_id,
     issue_date, due_date, status)
    VALUES
    (p_user_id, p_book_id, p_librarian_id, p_request_id,
     p_issue_date, p_due_date, 'ISSUED');

    -- Decrease available copies
    UPDATE books
    SET available_copies = available_copies - 1
    WHERE book_id = p_book_id;

    COMMIT;

END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `return_book` (IN `p_loan_id` INT, IN `p_return_date` DATE)   BEGIN
    DECLARE v_book_id INT;
    DECLARE v_status VARCHAR(20);
    DECLARE v_issue_date DATE;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    -- Find loan information
    SELECT book_id, status, issue_date
    INTO v_book_id, v_status, v_issue_date
    FROM loans
    WHERE loan_id = p_loan_id
    FOR UPDATE;

    -- Check loan status
    IF v_status <> 'ISSUED' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'This book is not currently issued';
    END IF;

    -- Check return date
    IF p_return_date < v_issue_date THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Invalid return date';
    END IF;

    -- Update loan
    UPDATE loans
    SET return_date = p_return_date,
        status = 'RETURNED'
    WHERE loan_id = p_loan_id;

    -- Increase available copies
    UPDATE books
    SET available_copies = available_copies + 1
    WHERE book_id = v_book_id;

    COMMIT;

END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `admin_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`admin_id`, `user_id`, `full_name`) VALUES
(1, 1, 'Rahim Ahmed'),
(2, 2, 'Karim Hasan'),
(3, 3, 'Nusrat Jahan'),
(4, 4, 'Sadia Islam'),
(5, 5, 'Tanvir Hossain');

--
-- Triggers `admins`
--
DELIMITER $$
CREATE TRIGGER `check_admin_profile_update` BEFORE UPDATE ON `admins` FOR EACH ROW BEGIN
    DECLARE v_role VARCHAR(20);

    SELECT role INTO v_role
    FROM users
    WHERE user_id = NEW.user_id;

    IF v_role <> 'ADMIN' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'User is not an Admin';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `check_admin_role` BEFORE INSERT ON `admins` FOR EACH ROW BEGIN
    DECLARE v_count INT;

    SELECT COUNT(*) INTO v_count
    FROM users
    WHERE user_id = NEW.user_id
      AND role = 'ADMIN';

    IF v_count = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'This user is not an Admin';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `prevent_admin_profile_delete` BEFORE DELETE ON `admins` FOR EACH ROW BEGIN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Admin profile cannot be deleted';
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `authors`
--

CREATE TABLE `authors` (
  `author_id` int(11) NOT NULL,
  `author_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `authors`
--

INSERT INTO `authors` (`author_id`, `author_name`) VALUES
(1, 'Abraham Silberschatz'),
(2, 'Henry F. Korth'),
(3, 'Andrew S. Tanenbaum'),
(4, 'Robert C. Martin'),
(5, 'Thomas H. Cormen'),
(6, 'Brian W. Kernighan'),
(7, 'Stuart Russell'),
(8, 'David J. Griffiths'),
(9, 'Ian Sommerville'),
(10, 'Mark Allen Weiss');

-- --------------------------------------------------------

--
-- Table structure for table `books`
--

CREATE TABLE `books` (
  `book_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `category` varchar(80) NOT NULL,
  `isbn` varchar(30) NOT NULL,
  `publisher` varchar(100) DEFAULT NULL,
  `publication_year` int(11) DEFAULT NULL,
  `total_copies` int(11) NOT NULL DEFAULT 0,
  `available_copies` int(11) NOT NULL DEFAULT 0,
  `shelf_location` varchar(50) DEFAULT NULL
) ;

--
-- Dumping data for table `books`
--

INSERT INTO `books` (`book_id`, `title`, `category`, `isbn`, `publisher`, `publication_year`, `total_copies`, `available_copies`, `shelf_location`) VALUES
(1, 'Database System Concepts', 'Database', 'ISBN001', 'McGraw Hill', 2019, 5, 5, 'A-01'),
(2, 'Operating System Concepts', 'Operating System', 'ISBN002', 'Wiley', 2020, 5, 5, 'A-02'),
(3, 'Computer Networks', 'Networking', 'ISBN003', 'Pearson', 2018, 5, 4, 'A-03'),
(4, 'Clean Code', 'Programming', 'ISBN004', 'Prentice Hall', 2008, 5, 5, 'B-01'),
(5, 'Introduction to Algorithms', 'Algorithms', 'ISBN005', 'MIT Press', 2022, 5, 5, 'B-02'),
(6, 'C Programming Language', 'Programming', 'ISBN006', 'PHI', 2015, 5, 5, 'B-03'),
(7, 'Artificial Intelligence', 'AI', 'ISBN007', 'Pearson', 2021, 5, 4, 'C-01'),
(8, 'Digital Logic Design', 'Electronics', 'ISBN008', 'Oxford', 2017, 5, 5, 'C-02'),
(9, 'Software Engineering', 'Software', 'ISBN009', 'McGraw Hill', 2020, 5, 5, 'C-03'),
(10, 'Data Structures', 'Programming', 'ISBN010', 'Pearson', 2019, 5, 5, 'D-01');

-- --------------------------------------------------------

--
-- Table structure for table `book_authors`
--

CREATE TABLE `book_authors` (
  `book_id` int(11) NOT NULL,
  `author_id` int(11) NOT NULL,
  `author_order` int(11) NOT NULL DEFAULT 1
) ;

--
-- Dumping data for table `book_authors`
--

INSERT INTO `book_authors` (`book_id`, `author_id`, `author_order`) VALUES
(1, 1, 1),
(1, 2, 2),
(2, 1, 1),
(2, 3, 2),
(3, 3, 1),
(4, 4, 1),
(5, 5, 1),
(6, 6, 1),
(7, 7, 1),
(8, 8, 1),
(9, 9, 1),
(10, 10, 1);

-- --------------------------------------------------------

--
-- Table structure for table `borrow_requests`
--

CREATE TABLE `borrow_requests` (
  `request_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `request_date` date NOT NULL,
  `status` enum('PENDING','APPROVED','REJECTED','CANCELLED') NOT NULL DEFAULT 'PENDING'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `borrow_requests`
--

INSERT INTO `borrow_requests` (`request_id`, `user_id`, `book_id`, `request_date`, `status`) VALUES
(1, 11, 1, '2026-11-01', 'APPROVED'),
(2, 12, 2, '2026-11-02', 'APPROVED'),
(3, 13, 3, '2026-11-03', 'APPROVED'),
(4, 14, 4, '2026-11-04', 'APPROVED'),
(5, 15, 5, '2026-11-05', 'APPROVED'),
(6, 11, 6, '2026-11-06', 'APPROVED'),
(7, 12, 7, '2026-11-07', 'APPROVED'),
(8, 13, 8, '2026-11-08', 'APPROVED'),
(9, 14, 9, '2026-11-09', 'APPROVED'),
(10, 15, 10, '2026-11-10', 'APPROVED'),
(11, 11, 9, '2026-12-05', 'REJECTED'),
(12, 11, 7, '2026-12-05', 'APPROVED'),
(13, 11, 1, '2026-12-06', 'APPROVED'),
(14, 11, 3, '2026-12-06', 'APPROVED'),
(15, 13, 7, '2026-12-07', 'APPROVED');

--
-- Triggers `borrow_requests`
--
DELIMITER $$
CREATE TRIGGER `check_borrow_request` BEFORE INSERT ON `borrow_requests` FOR EACH ROW BEGIN
    DECLARE v_count INT;

    SELECT COUNT(*) INTO v_count
    FROM users u
    JOIN students s
        ON u.user_id = s.user_id
    JOIN registrations r
        ON s.student_id = r.student_id
    WHERE u.user_id = NEW.user_id
      AND u.role = 'STUDENT'
      AND u.account_status = 'ACTIVE'
      AND r.status = 'ACTIVE';

    IF v_count = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Only active registered students can request books';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `librarians`
--

CREATE TABLE `librarians` (
  `librarian_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `librarians`
--

INSERT INTO `librarians` (`librarian_id`, `user_id`, `full_name`, `phone`) VALUES
(1, 6, 'Abdullah Khan', '01711111111'),
(2, 7, 'Mehedi Hasan', '01722222222'),
(3, 8, 'Farzana Akter', '01733333333'),
(4, 9, 'Rakib Hossain', '01744444444'),
(5, 10, 'Samiha Rahman', '01755555555'),
(6, 17, 'Test Librarian', '01912345679'),
(7, 20, 'rafid', '01912345680'),
(8, 23, 'Subha', '01308229685');

--
-- Triggers `librarians`
--
DELIMITER $$
CREATE TRIGGER `check_librarian_profile_update` BEFORE UPDATE ON `librarians` FOR EACH ROW BEGIN
    DECLARE v_role VARCHAR(20);

    SELECT role INTO v_role
    FROM users
    WHERE user_id = NEW.user_id;

    IF v_role <> 'LIBRARIAN' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'User is not a Librarian';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `check_librarian_role` BEFORE INSERT ON `librarians` FOR EACH ROW BEGIN
    DECLARE v_count INT;

    SELECT COUNT(*) INTO v_count
    FROM users
    WHERE user_id = NEW.user_id
      AND role = 'LIBRARIAN';

    IF v_count = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'This user is not a Librarian';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `prevent_librarian_profile_delete` BEFORE DELETE ON `librarians` FOR EACH ROW BEGIN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Librarian profile cannot be deleted';
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `loans`
--

CREATE TABLE `loans` (
  `loan_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `librarian_id` int(11) NOT NULL,
  `request_id` int(11) DEFAULT NULL,
  `issue_date` date NOT NULL,
  `due_date` date NOT NULL,
  `return_date` date DEFAULT NULL,
  `status` enum('ISSUED','RETURNED','LOST') NOT NULL DEFAULT 'ISSUED'
) ;

--
-- Dumping data for table `loans`
--

INSERT INTO `loans` (`loan_id`, `user_id`, `book_id`, `librarian_id`, `request_id`, `issue_date`, `due_date`, `return_date`, `status`) VALUES
(1, 11, 1, 1, 1, '2026-11-01', '2026-11-15', '2026-11-20', 'RETURNED'),
(2, 12, 2, 2, 2, '2026-11-02', '2026-11-20', '2026-11-30', 'RETURNED'),
(3, 13, 3, 3, 3, '2026-11-03', '2026-11-17', '2026-11-15', 'RETURNED'),
(4, 14, 4, 4, 4, '2026-11-04', '2026-12-01', '2026-12-02', 'RETURNED'),
(5, 15, 5, 5, 5, '2026-11-30', '2026-12-14', '2026-12-04', 'RETURNED'),
(6, 11, 6, 1, 6, '2026-12-01', '2026-12-15', '2026-12-04', 'RETURNED'),
(7, 12, 7, 2, 7, '2026-10-20', '2026-11-03', NULL, 'LOST'),
(8, 13, 8, 3, 8, '2026-11-08', '2026-11-22', '2026-11-20', 'RETURNED'),
(9, 14, 9, 4, 9, '2026-12-02', '2026-12-16', '2026-12-04', 'RETURNED'),
(10, 15, 10, 5, 10, '2026-11-10', '2026-11-24', '2026-11-23', 'RETURNED'),
(12, 11, 7, 1, 12, '2026-12-04', '2026-12-18', '2026-12-06', 'RETURNED'),
(13, 11, 1, 1, 13, '2026-12-06', '2026-12-20', '2026-12-06', 'RETURNED'),
(14, 11, 3, 1, 14, '2026-12-06', '2026-12-20', NULL, 'LOST'),
(15, 13, 7, 1, 15, '2026-12-07', '2026-12-21', '2026-12-07', 'RETURNED');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `payment_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `registration_id` int(11) DEFAULT NULL,
  `loan_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_type` enum('REGISTRATION','FINE','LOST_BOOK') NOT NULL,
  `payment_method` enum('CASH','CARD','ONLINE') NOT NULL,
  `payment_status` enum('PAID','UNPAID','PARTIAL') NOT NULL DEFAULT 'UNPAID',
  `payment_date` date DEFAULT NULL
) ;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`payment_id`, `user_id`, `registration_id`, `loan_id`, `amount`, `payment_type`, `payment_method`, `payment_status`, `payment_date`) VALUES
(1, 11, 1, NULL, 500.00, 'REGISTRATION', 'CASH', 'PAID', '2026-10-01'),
(2, 12, 2, NULL, 500.00, 'REGISTRATION', 'ONLINE', 'PAID', '2026-10-02'),
(3, 13, 3, NULL, 500.00, 'REGISTRATION', 'CARD', 'PAID', '2026-10-03'),
(4, 14, 4, NULL, 500.00, 'REGISTRATION', 'CASH', 'PAID', '2026-10-04'),
(5, 15, 5, NULL, 500.00, 'REGISTRATION', 'ONLINE', 'PAID', '2026-10-05'),
(6, 11, NULL, 1, 25.00, 'FINE', 'CASH', 'PAID', '2026-11-20'),
(7, 12, NULL, 2, 50.00, 'FINE', 'ONLINE', 'PARTIAL', '2026-11-30'),
(8, 14, NULL, 4, 5.00, 'FINE', 'CASH', 'PAID', '2026-12-07'),
(9, 12, NULL, 7, 1000.00, 'LOST_BOOK', 'CARD', 'UNPAID', NULL),
(10, 14, NULL, 9, 10.00, 'FINE', 'CASH', 'PAID', '2026-12-07'),
(11, 11, 1, NULL, 250.00, 'REGISTRATION', 'CASH', 'PAID', '2026-12-04'),
(12, 11, NULL, 14, 1000.00, 'LOST_BOOK', 'CASH', 'UNPAID', NULL);

--
-- Triggers `payments`
--
DELIMITER $$
CREATE TRIGGER `check_payment_owner` BEFORE INSERT ON `payments` FOR EACH ROW BEGIN
    DECLARE v_count INT;

    IF NEW.payment_type = 'REGISTRATION' THEN

        SELECT COUNT(*) INTO v_count
        FROM registrations r
        JOIN students s
            ON r.student_id = s.student_id
        WHERE r.registration_id = NEW.registration_id
          AND s.user_id = NEW.user_id;

        IF v_count = 0 THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Registration payment owner does not match';
        END IF;

    ELSE

        SELECT COUNT(*) INTO v_count
        FROM loans
        WHERE loan_id = NEW.loan_id
          AND user_id = NEW.user_id;

        IF v_count = 0 THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Loan payment owner does not match';
        END IF;

    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `registrations`
--

CREATE TABLE `registrations` (
  `registration_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `registration_date` date NOT NULL,
  `status` enum('PENDING','ACTIVE','REJECTED') NOT NULL DEFAULT 'PENDING'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `registrations`
--

INSERT INTO `registrations` (`registration_id`, `student_id`, `registration_date`, `status`) VALUES
(1, 1, '2026-10-01', 'ACTIVE'),
(2, 2, '2026-10-02', 'ACTIVE'),
(3, 3, '2026-10-03', 'ACTIVE'),
(4, 4, '2026-10-04', 'ACTIVE'),
(5, 5, '2026-10-05', 'ACTIVE'),
(6, 6, '2026-12-06', 'ACTIVE'),
(7, 8, '2026-12-07', 'REJECTED'),
(8, 9, '2026-12-07', 'ACTIVE'),
(9, 10, '2026-12-07', 'ACTIVE');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `student_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `university_id` varchar(30) NOT NULL,
  `department` varchar(50) NOT NULL,
  `phone` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`student_id`, `user_id`, `full_name`, `university_id`, `department`, `phone`) VALUES
(1, 11, 'Arif Hossain', '2023001', 'CSE', '01811111111'),
(2, 12, 'Sakib Ahmed', '2023002', 'EEE', '01822222222'),
(3, 13, 'Mim Akter', '2023003', 'CSE', '01833333333'),
(4, 14, 'Nabila Islam', '2023004', 'BBA', '01844444444'),
(5, 15, 'Fahim Rahman', '2023005', 'CSE', '01855555555'),
(6, 16, 'Test Student', '2023999', 'CSE', '01912345678'),
(8, 19, 'moin', '2024999', 'GEB', '01912345679'),
(9, 21, 'saif', '2024998', 'GEB', '01912345681'),
(10, 22, 'Israt Sultana', '2024360690', 'CSE', '01308229699');

--
-- Triggers `students`
--
DELIMITER $$
CREATE TRIGGER `check_student_profile_update` BEFORE UPDATE ON `students` FOR EACH ROW BEGIN
    DECLARE v_role VARCHAR(20);

    SELECT role INTO v_role
    FROM users
    WHERE user_id = NEW.user_id;

    IF v_role <> 'STUDENT' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'User is not a Student';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `check_student_role` BEFORE INSERT ON `students` FOR EACH ROW BEGIN
    DECLARE v_count INT;

    SELECT COUNT(*) INTO v_count
    FROM users
    WHERE user_id = NEW.user_id
      AND role = 'STUDENT';

    IF v_count = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'This user is not a Student';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `prevent_student_profile_delete` BEFORE DELETE ON `students` FOR EACH ROW BEGIN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Student profile cannot be deleted';
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('ADMIN','LIBRARIAN','STUDENT') NOT NULL,
  `account_status` enum('ACTIVE','INACTIVE','BLOCKED') NOT NULL DEFAULT 'ACTIVE',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `email`, `password_hash`, `role`, `account_status`, `created_at`) VALUES
(1, 'admin1@gmail.com', '$2y$10$GIG/qoQlRzJhMJne2N9EDup1IGsa29ukXcVjXXoJCLaOQnl14kYJe', 'ADMIN', 'ACTIVE', '2026-12-03 19:25:15'),
(2, 'admin2@gmail.com', '$2y$10$GIG/qoQlRzJhMJne2N9EDup1IGsa29ukXcVjXXoJCLaOQnl14kYJe', 'ADMIN', 'ACTIVE', '2026-12-03 19:25:15'),
(3, 'admin3@gmail.com', '$2y$10$GIG/qoQlRzJhMJne2N9EDup1IGsa29ukXcVjXXoJCLaOQnl14kYJe', 'ADMIN', 'ACTIVE', '2026-12-03 19:25:15'),
(4, 'admin4@gmail.com', '$2y$10$GIG/qoQlRzJhMJne2N9EDup1IGsa29ukXcVjXXoJCLaOQnl14kYJe', 'ADMIN', 'ACTIVE', '2026-12-03 19:25:15'),
(5, 'admin5@gmail.com', '$2y$10$GIG/qoQlRzJhMJne2N9EDup1IGsa29ukXcVjXXoJCLaOQnl14kYJe', 'ADMIN', 'ACTIVE', '2026-12-03 19:25:15'),
(6, 'librarian1@gmail.com', '$2y$10$GIG/qoQlRzJhMJne2N9EDup1IGsa29ukXcVjXXoJCLaOQnl14kYJe', 'LIBRARIAN', 'ACTIVE', '2026-12-03 19:25:15'),
(7, 'librarian2@gmail.com', '$2y$10$GIG/qoQlRzJhMJne2N9EDup1IGsa29ukXcVjXXoJCLaOQnl14kYJe', 'LIBRARIAN', 'ACTIVE', '2026-12-03 19:25:15'),
(8, 'librarian3@gmail.com', '$2y$10$GIG/qoQlRzJhMJne2N9EDup1IGsa29ukXcVjXXoJCLaOQnl14kYJe', 'LIBRARIAN', 'ACTIVE', '2026-12-03 19:25:15'),
(9, 'librarian4@gmail.com', '$2y$10$GIG/qoQlRzJhMJne2N9EDup1IGsa29ukXcVjXXoJCLaOQnl14kYJe', 'LIBRARIAN', 'ACTIVE', '2026-12-03 19:25:15'),
(10, 'librarian5@gmail.com', '$2y$10$GIG/qoQlRzJhMJne2N9EDup1IGsa29ukXcVjXXoJCLaOQnl14kYJe', 'LIBRARIAN', 'ACTIVE', '2026-12-03 19:25:15'),
(11, 'student1@gmail.com', '$2y$10$GIG/qoQlRzJhMJne2N9EDup1IGsa29ukXcVjXXoJCLaOQnl14kYJe', 'STUDENT', 'ACTIVE', '2026-12-03 19:25:15'),
(12, 'student2@gmail.com', '$2y$10$GIG/qoQlRzJhMJne2N9EDup1IGsa29ukXcVjXXoJCLaOQnl14kYJe', 'STUDENT', 'BLOCKED', '2026-12-03 19:25:15'),
(13, 'student3@gmail.com', '$2y$10$GIG/qoQlRzJhMJne2N9EDup1IGsa29ukXcVjXXoJCLaOQnl14kYJe', 'STUDENT', 'ACTIVE', '2026-12-03 19:25:15'),
(14, 'student4@gmail.com', '$2y$10$GIG/qoQlRzJhMJne2N9EDup1IGsa29ukXcVjXXoJCLaOQnl14kYJe', 'STUDENT', 'ACTIVE', '2026-12-03 19:25:15'),
(15, 'student5@gmail.com', '$2y$10$GIG/qoQlRzJhMJne2N9EDup1IGsa29ukXcVjXXoJCLaOQnl14kYJe', 'STUDENT', 'ACTIVE', '2026-12-03 19:25:15'),
(16, 'teststudent@gmail.com', '$2y$10$Oh084rOY9VcRD3W./G.1yOcbKKan.HtMG/fi0g3bWUMGGTTEgmKbK', 'STUDENT', 'ACTIVE', '2026-12-05 18:21:27'),
(17, 'testlibrarian@gmail.com', '$2y$10$ROJ2b8Chv5NZmyFZwo2ETOst75pqaDQ3oUPvyAXvP8OxURwk./UG2', 'LIBRARIAN', 'ACTIVE', '2026-12-05 18:22:23'),
(19, 'std8@gmail.com', '$2y$10$a8pof/Nwjn1GuPuv2phV9ueXRsb7GDHZJshu.AY0IjWTWymMHCgRm', 'STUDENT', 'ACTIVE', '2026-12-06 19:10:34'),
(20, 'librarian9@gmail.com', '$2y$10$rgGEuHat3OdUT1oXsoCxgOlmWsvLxq4zklMrX9QVQ2/6BhyNsP/fm', 'LIBRARIAN', 'INACTIVE', '2026-12-06 19:13:49'),
(21, 'std7@gmail.com', '$2y$10$6..64UxSOJV8OGmGHS9ng.m.fv1iKHa5YIF8OXpJw73ECZFMNfqi2', 'STUDENT', 'ACTIVE', '2026-12-06 19:18:05'),
(22, 'isratsultana@gmail.com', '$2y$10$A.QWAGNkGc4O.aASncL9OO7N1o1DMhuxVk/DbEC8UhLbpSyi0ZY1a', 'STUDENT', 'ACTIVE', '2026-12-07 11:51:10'),
(23, 'subhanoor@gmail.com', '$2y$10$QsROHEFE4iTmlP/lea/l9uVIZkOc5pv0ZxRrtG0i9ZCKtBg3qy4UC', 'LIBRARIAN', 'INACTIVE', '2026-12-07 11:52:27');

--
-- Triggers `users`
--
DELIMITER $$
CREATE TRIGGER `prevent_user_role_change` BEFORE UPDATE ON `users` FOR EACH ROW BEGIN
    IF NEW.role <> OLD.role THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'User role cannot be changed';
    END IF;
END
$$
DELIMITER ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `authors`
--
ALTER TABLE `authors`
  ADD PRIMARY KEY (`author_id`);

--
-- Indexes for table `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`book_id`),
  ADD UNIQUE KEY `isbn` (`isbn`);

--
-- Indexes for table `book_authors`
--
ALTER TABLE `book_authors`
  ADD PRIMARY KEY (`book_id`,`author_id`),
  ADD UNIQUE KEY `book_id` (`book_id`,`author_order`),
  ADD KEY `author_id` (`author_id`);

--
-- Indexes for table `borrow_requests`
--
ALTER TABLE `borrow_requests`
  ADD PRIMARY KEY (`request_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `book_id` (`book_id`);

--
-- Indexes for table `librarians`
--
ALTER TABLE `librarians`
  ADD PRIMARY KEY (`librarian_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `loans`
--
ALTER TABLE `loans`
  ADD PRIMARY KEY (`loan_id`),
  ADD UNIQUE KEY `request_id` (`request_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `book_id` (`book_id`),
  ADD KEY `librarian_id` (`librarian_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `registration_id` (`registration_id`),
  ADD KEY `loan_id` (`loan_id`);

--
-- Indexes for table `registrations`
--
ALTER TABLE `registrations`
  ADD PRIMARY KEY (`registration_id`),
  ADD UNIQUE KEY `student_id` (`student_id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`student_id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `university_id` (`university_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `authors`
--
ALTER TABLE `authors`
  MODIFY `author_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `books`
--
ALTER TABLE `books`
  MODIFY `book_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `borrow_requests`
--
ALTER TABLE `borrow_requests`
  MODIFY `request_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `librarians`
--
ALTER TABLE `librarians`
  MODIFY `librarian_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `loans`
--
ALTER TABLE `loans`
  MODIFY `loan_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `registrations`
--
ALTER TABLE `registrations`
  MODIFY `registration_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `student_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admins`
--
ALTER TABLE `admins`
  ADD CONSTRAINT `admins_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `book_authors`
--
ALTER TABLE `book_authors`
  ADD CONSTRAINT `book_authors_ibfk_1` FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`),
  ADD CONSTRAINT `book_authors_ibfk_2` FOREIGN KEY (`author_id`) REFERENCES `authors` (`author_id`);

--
-- Constraints for table `borrow_requests`
--
ALTER TABLE `borrow_requests`
  ADD CONSTRAINT `borrow_requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `borrow_requests_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`);

--
-- Constraints for table `librarians`
--
ALTER TABLE `librarians`
  ADD CONSTRAINT `librarians_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `loans`
--
ALTER TABLE `loans`
  ADD CONSTRAINT `loans_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `loans_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`),
  ADD CONSTRAINT `loans_ibfk_3` FOREIGN KEY (`librarian_id`) REFERENCES `librarians` (`librarian_id`),
  ADD CONSTRAINT `loans_ibfk_4` FOREIGN KEY (`request_id`) REFERENCES `borrow_requests` (`request_id`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`registration_id`),
  ADD CONSTRAINT `payments_ibfk_3` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`loan_id`);

--
-- Constraints for table `registrations`
--
ALTER TABLE `registrations`
  ADD CONSTRAINT `registrations_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`);

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `students_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
