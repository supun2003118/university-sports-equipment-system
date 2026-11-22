<?php
session_start();
require_once(__DIR__ . '/../../config/csrf.php');
require_once(__DIR__ . '/../../config/db.php');

if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] !== "admin" && $_SESSION["role"] !== "counter_staff")
) {
    header("Location: ../../login.php");
    exit;
}

$full_name = htmlspecialchars($_SESSION["full_name"] ?? "Staff Member");
$students = [];
$search_term = "";
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!verify_csrf_token()) {
        $message = "Invalid or expired request. Please try again.";
    } else {
        $search_term = trim($_POST["registration_no"] ?? "");

        if ($search_term === "") {
            $message = "Please enter a student ID, registration number, name, faculty, or contact number.";
        } elseif (strlen($search_term) > 100) {
            $message = "Search text must be 100 characters or fewer.";
        } else {
            $sql = "SELECT
                        student_id,
                        registration_no,
                        student_name,
                        faculty,
                        contact_no
                    FROM students
                    WHERE CAST(student_id AS CHAR) LIKE ?
                       OR registration_no LIKE ?
                       OR student_name LIKE ?
                       OR faculty LIKE ?
                       OR contact_no LIKE ?
                    ORDER BY student_name ASC
                    LIMIT 50";

            try {
                $stmt = $conn->prepare($sql);
                $search_pattern = "%" . $search_term . "%";
                $stmt->bind_param(
                    "sssss",
                    $search_pattern,
                    $search_pattern,
                    $search_pattern,
                    $search_pattern,
                    $search_pattern
                );
                $stmt->execute();
                $result = $stmt->get_result();
                $students = $result->fetch_all(MYSQLI_ASSOC);
                $stmt->close();

                if (!$students) {
                    $message = "No students matched your search.";
                }
            } catch (mysqli_sql_exception $exception) {
                error_log("Student search failed: " . $exception->getMessage());
                $message = "Unable to search students right now. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Student | Sports Equipment System</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, Helvetica, sans-serif;
        }

        body {
            background: #f4f7fb;
            color: #1f2937;
            min-height: 100vh;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 255px;
            background: #0f172a;
            color: #e5e7eb;
            padding: 22px 15px;
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            overflow-y: auto;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 12px 25px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            margin-bottom: 20px;
        }

        .brand-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: #2563eb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 21px;
        }

        .brand h2 {
            font-size: 16px;
            line-height: 1.2;
        }

        .brand span {
            font-size: 11px;
            color: #94a3b8;
        }

        .menu-title {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #64748b;
            padding: 0 12px 10px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 13px;
            margin: 5px 0;
            border-radius: 10px;
            color: #cbd5e1;
            font-size: 14px;
            transition: 0.2s ease;
        }

        .nav-link:hover,
        .nav-link.active {
            background: #1e3a8a;
            color: #ffffff;
        }

        .nav-icon {
            width: 22px;
            text-align: center;
        }

        .logout {
            color: #fca5a5;
            margin-top: 15px;
        }

        /* Main */
        .main {
            margin-left: 255px;
            width: calc(100% - 255px);
            padding: 24px;
        }

        .topbar {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 17px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
            margin-bottom: 20px;
        }

        .topbar h1 {
            font-size: 23px;
            margin-bottom: 4px;
            color: #0f172a;
        }

        .topbar p {
            color: #64748b;
            font-size: 13px;
        }

        .profile {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: #dbeafe;
            color: #1d4ed8;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .profile strong {
            display: block;
            font-size: 13px;
            color: #111827;
        }

        .profile span {
            color: #64748b;
            font-size: 11px;
        }

        /* Content Panel */
        .panel {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
            max-width: 800px;
        }

        .panel-header {
            margin-bottom: 20px;
        }

        .panel-header h3 {
            font-size: 18px;
            color: #0f172a;
            margin-bottom: 4px;
        }

        .panel-header p {
            font-size: 13px;
            color: #64748b;
        }

        /* Form elements */
        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            color: #374151;
            margin-bottom: 8px;
        }

        input[type="text"] {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-size: 14px;
            outline: none;
            transition: 0.2s;
        }

        input[type="text"]:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        .btn {
            background: #2563eb;
            color: white;
            padding: 12px 20px;
            border-radius: 10px;
            border: none;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn:hover {
            background: #1d4ed8;
        }

        .message {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
            padding: 12px 16px;
            border-radius: 10px;
            margin-top: 20px;
            font-size: 13px;
            font-weight: 500;
        }

        /* Result Card */
        .student-card {
            margin-top: 25px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 20px;
        }

        .student-card h2 {
            font-size: 18px;
            color: #0f172a;
            margin-bottom: 12px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 8px;
        }

        .detail-row {
            display: flex;
            margin-bottom: 8px;
            font-size: 13px;
        }

        .detail-row strong {
            width: 140px;
            color: #475569;
        }

        .detail-row span {
            color: #0f172a;
        }

        .borrow-btn {
            margin-top: 18px;
            background: #16a34a;
        }

        .borrow-btn:hover {
            background: #15803d;
        }

        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 11px;
            color: #94a3b8;
        }

        /* Responsive */
        @media (max-width: 780px) {
            .sidebar {
                width: 78px;
                padding: 15px 9px;
            }

            .brand {
                justify-content: center;
                padding: 10px 5px 20px;
            }

            .brand-text,
            .menu-title,
            .nav-link span:not(.nav-icon),
            .logout span {
                display: none;
            }

            .nav-link {
                justify-content: center;
                padding: 12px 8px;
            }

            .main {
                margin-left: 78px;
                width: calc(100% - 78px);
                padding: 15px;
            }
        }
    </style>
</head>

<body>
<div class="layout">

    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-icon">🏅</div>
            <div class="brand-text">
                <h2>Sports Equipment</h2>
                <span>Counter Staff Portal</span>
            </div>
        </div>

        <div class="menu-title">Main Menu</div>

        <a class="nav-link" href="../../staff/dashboard.php">
            <span class="nav-icon">📊</span>
            <span>Dashboard</span>
        </a>

        <a class="nav-link active" href="../../staff/find_student.php">
            <span class="nav-icon">🔎</span>
            <span>Find Student</span>
        </a>

        <a class="nav-link" href="../student/add_student.php">
            <span class="nav-icon">➕</span>
            <span>Add Student</span>
        </a>

        <a class="nav-link" href="../../staff/borrowing_details.php">
            <span class="nav-icon">📦</span>
            <span>Borrow Equipment</span>
        </a>

        <a class="nav-link" href="../../staff/return_equipment.php">
            <span class="nav-icon">↩️</span>
            <span>Return Equipment</span>
        </a>

        <a class="nav-link" href="../../staff/lost_items.php">
            <span class="nav-icon">⚠️</span>
            <span>Lost / Damaged</span>
        </a>

        <div class="menu-title" style="margin-top: 18px;">Account</div>

        <a class="nav-link logout" href="../../logout.php">
            <span class="nav-icon">🚪</span>
            <span>Logout</span>
        </a>
    </aside>

    <!-- Main content -->
    <main class="main">

        <!-- Top bar -->
        <div class="topbar">
            <div>
                <h1>Find Student</h1>
                <p>Search for a student to issue or manage equipment.</p>
            </div>

            <div class="profile">
                <div class="avatar">
                    <?php echo strtoupper(substr($full_name, 0, 1)); ?>
                </div>
                <div>
                    <strong><?php echo $full_name; ?></strong>
                    <span>Counter Staff</span>
                </div>
            </div>
        </div>

        <!-- Main Form Panel -->
        <section class="panel">
            <div class="panel-header">
                <h3>Student Search Form</h3>
                <p>Search by student ID, registration number, name, faculty, or contact number.</p>
            </div>

            <form method="POST">
                <?php echo csrf_field(); ?>
                <div class="form-group">
                    <label for="registration_no">Student Details</label>
                    <input
                        type="text"
                        id="registration_no"
                        name="registration_no"
                        placeholder="ID, registration number, name, faculty, or contact"
                        maxlength="100"
                        value="<?php echo htmlspecialchars($search_term, ENT_QUOTES, 'UTF-8'); ?>"
                        required
                    >
                </div>

                <button type="submit" class="btn">
                    <span>🔎</span> Search Student
                </button>
            </form>

            <?php if ($message !== "") { ?>
                <div class="message">
                    ⚠️ <?php echo htmlspecialchars($message); ?>
                </div>
            <?php } ?>

            <?php foreach ($students as $student) { ?>
                <div class="student-card">
                    <h2><?php echo htmlspecialchars($student["student_name"], ENT_QUOTES, 'UTF-8'); ?></h2>

                    <div class="detail-row">
                        <strong>Student ID:</strong>
                        <span><?php echo (int) $student["student_id"]; ?></span>
                    </div>

                    <div class="detail-row">
                        <strong>Registration No:</strong>
                        <span><?php echo htmlspecialchars($student["registration_no"], ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>

                    <div class="detail-row">
                        <strong>Faculty:</strong>
                        <span><?php echo htmlspecialchars($student["faculty"], ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>

                    <div class="detail-row">
                        <strong>Contact No:</strong>
                        <span><?php echo htmlspecialchars($student["contact_no"] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>

                    <a
                        class="btn borrow-btn"
                        href="../../staff/create_borrowing.php?student_id=<?php echo (int) $student["student_id"]; ?>"
                    >
                        <span>📦</span> Borrow Equipment
                    </a>
                </div>
            <?php } ?>
        </section>

        <div class="footer">
            University Sports Equipment Borrowing & Management System
        </div>

    </main>
</div>
</body>
</html>