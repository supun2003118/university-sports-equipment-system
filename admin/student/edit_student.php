<?php
session_start();
require_once(__DIR__ . '/../../config/csrf.php');
require_once(__DIR__ . '/../../config/db.php');

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: students.php");
    exit;
}

$id = (int) $_GET["id"];
$full_name = htmlspecialchars($_SESSION["full_name"] ?? "Admin User");
$message = "";

/* Get current student */
$sql = "SELECT * FROM students WHERE student_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    header("Location: students.php");
    exit;
}

$student = $result->fetch_assoc();

/* Update student */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!verify_csrf_token()) {
        $message = "Invalid or expired request. Please try again.";
    } else {
        $registration_no = trim($_POST["registration_no"] ?? "");
        $student_name = trim($_POST["student_name"] ?? "");
        $faculty = trim($_POST["faculty"] ?? "");
        $contact_no = trim($_POST["contact_no"] ?? "");

        if ($registration_no === "" || $student_name === "" || $faculty === "") {
            $message = "Please fill all required fields.";
        } elseif (!preg_match('/^[A-Za-z0-9\/\-_ .]+$/', $registration_no) || strlen($registration_no) < 4) {
            $message = "Registration number is invalid. Use letters, numbers, /, -, or underscores.";
        } elseif (strlen($student_name) < 2) {
            $message = "Student name must be at least 2 characters long.";
        } elseif (strlen($faculty) < 2) {
            $message = "Faculty name must be at least 2 characters long.";
        } elseif ($contact_no !== "" && !preg_match('/^\+?[0-9\s-]{7,20}$/', $contact_no)) {
            $message = "Contact number is invalid. Please enter a valid phone number.";
        } else {
            $duplicateSql = "SELECT student_id FROM students WHERE registration_no = ? AND student_id != ? LIMIT 1";
            $duplicateStmt = $conn->prepare($duplicateSql);
            $duplicateStmt->bind_param("si", $registration_no, $id);
            $duplicateStmt->execute();
            $duplicateResult = $duplicateStmt->get_result();

            if ($duplicateResult->num_rows > 0) {
                $message = "Another student already uses this registration number.";
            } else {
                $sql = "UPDATE students
                        SET registration_no = ?,
                            student_name = ?,
                            faculty = ?,
                            contact_no = ?
                        WHERE student_id = ?";

                $stmt = $conn->prepare($sql);
                $stmt->bind_param(
                    "ssssi",
                    $registration_no,
                    $student_name,
                    $faculty,
                    $contact_no,
                    $id
                );

                if ($stmt->execute()) {
                    header("Location: students.php");
                    exit;
                } else {
                    $message = "Could not update student record.";
                }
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
    <title>Edit Student | Sports Equipment System</title>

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

        /* Main Area */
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

        /* Form Panel */
        .panel {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
            max-width: 700px;
        }

        .panel-header {
            margin-bottom: 20px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 12px;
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

        label span {
            color: #dc2626;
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

        .form-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 24px;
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

        .btn-secondary {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
        }

        .btn-secondary:hover {
            background: #e2e8f0;
            color: #0f172a;
        }

        .message {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 13px;
            font-weight: 500;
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
                <h2>Sports System</h2>
                <span>Administrator Portal</span>
            </div>
        </div>

        <div class="menu-title">Main Menu</div>

        <a class="nav-link" href="../dashboard.php">
            <span class="nav-icon">📊</span>
            <span>Dashboard</span>
        </a>

        <a class="nav-link active" href="students.php">
            <span class="nav-icon">👨‍🎓</span>
            <span>Students</span>
        </a>

        <a class="nav-link" href="../equipment/equipment.php">
            <span class="nav-icon">⚽</span>
            <span>Equipment</span>
        </a>

        <a class="nav-link" href="../category/categories.php">
            <span class="nav-icon">🏷️</span>
            <span>Categories</span>
        </a>

        <a class="nav-link" href="../../staff/borrowings.php">
            <span class="nav-icon">📋</span>
            <span>Borrowings</span>
        </a>

        <a class="nav-link" href="#">
            <span class="nav-icon">⚠️</span>
            <span>Lost Items</span>
        </a>

        <a class="nav-link" href="#">
            <span class="nav-icon">📈</span>
            <span>Reports</span>
        </a>

        <div class="menu-title" style="margin-top: 18px;">Account</div>

        <a class="nav-link logout" href="../../logout.php">
            <span class="nav-icon">🚪</span>
            <span>Logout</span>
        </a>
    </aside>

    <!-- Main Content -->
    <main class="main">

        <!-- Top Bar -->
        <div class="topbar">
            <div>
                <h1>Edit Student</h1>
                <p>Update student details in the system database.</p>
            </div>

            <div class="profile">
                <div class="avatar">
                    <?php echo strtoupper(substr($full_name, 0, 1)); ?>
                </div>
                <div>
                    <strong><?php echo $full_name; ?></strong>
                    <span>System Admin</span>
                </div>
            </div>
        </div>

        <!-- Edit Form Panel -->
        <section class="panel">
            <div class="panel-header">
                <h3>Update Student Details</h3>
                <p>Editing record for ID: #<?php echo $id; ?></p>
            </div>

            <?php if ($message !== "") { ?>
                <div class="message">
                    ⚠️ <?php echo htmlspecialchars($message); ?>
                </div>
            <?php } ?>

            <form method="POST">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="registration_no">Registration Number <span>*</span></label>
                    <input
                        type="text"
                        id="registration_no"
                        name="registration_no"
                        value="<?php echo htmlspecialchars($student["registration_no"]); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="student_name">Student Name <span>*</span></label>
                    <input
                        type="text"
                        id="student_name"
                        name="student_name"
                        value="<?php echo htmlspecialchars($student["student_name"]); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="faculty">Faculty <span>*</span></label>
                    <input
                        type="text"
                        id="faculty"
                        name="faculty"
                        value="<?php echo htmlspecialchars($student["faculty"]); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="contact_no">Contact Number</label>
                    <input
                        type="text"
                        id="contact_no"
                        name="contact_no"
                        value="<?php echo htmlspecialchars($student["contact_no"]); ?>"
                    >
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn">
                        <span>🔄</span> Update Student
                    </button>
                    <a href="students.php" class="btn btn-secondary">
                        ← Back to Students
                    </a>
                </div>
            </form>
        </section>

        <div class="footer">
            University Sports Equipment Borrowing & Management System
        </div>

    </main>
</div>
</body>
</html>