<?php
session_start();
require_once "../config/csrf.php";
require_once "../config/db.php";

if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] !== "counter_staff" && $_SESSION["role"] !== "admin")
) {
    header("Location: ../login.php");
    exit;
}

$full_name = htmlspecialchars($_SESSION["full_name"] ?? "Staff User");
$user_role = $_SESSION["role"];

$registration_no = "";
$borrowings = [];
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!verify_csrf_token()) {
        $message = "Invalid or expired request. Please try again.";
    } else {
        $registration_no = trim($_POST["registration_no"]);

        if ($registration_no === "") {

            $message = "Please enter a registration number.";

        } else {

            $sql = "SELECT
                        b.borrowing_id,
                        b.borrow_date,
                        b.due_date,
                        b.status,
                        s.student_id,
                        s.registration_no,
                        s.student_name,
                        s.faculty
                    FROM borrowings b
                    INNER JOIN students s
                        ON b.student_id = s.student_id
                    WHERE s.registration_no = ?
                    AND b.status <> 'Returned'
                    ORDER BY b.borrowing_id DESC";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $registration_no);
            $stmt->execute();

            $result = $stmt->get_result();

            while ($row = $result->fetch_assoc()) {
                $borrowings[] = $row;
            }

            if (empty($borrowings)) {
                $message = "No active borrowing record found for this student.";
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
    <title>Return Equipment | Sports Equipment System</title>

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

        /* Sidebar Navigation */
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
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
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

        /* Main Workspace */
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

        /* Panel & Form Elements */
        .panel {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
            margin-bottom: 24px;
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

        .search-box {
            display: flex;
            gap: 12px;
            max-width: 600px;
        }

        label {
            font-size: 13px;
            font-weight: bold;
            color: #374151;
            margin-bottom: 8px;
            display: block;
        }

        input[type="text"] {
            width: 100%;
            padding: 11px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-size: 14px;
            outline: none;
            background-color: #ffffff;
            transition: 0.2s;
        }

        input[type="text"]:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        .btn {
            background: #2563eb;
            color: white;
            padding: 11px 20px;
            border-radius: 10px;
            border: none;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }

        .btn:hover {
            background: #1d4ed8;
        }

        .select-btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #16a34a;
            color: white;
            padding: 7px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: bold;
            transition: 0.2s ease;
        }

        .select-btn:hover {
            background: #15803d;
        }

        .message {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
            padding: 12px 16px;
            border-radius: 10px;
            margin-top: 15px;
            font-size: 13px;
            font-weight: 500;
        }

        /* Status Badges */
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .badge-active {
            background: #dbeafe;
            color: #1e40af;
        }

        .badge-partial {
            background: #fef3c7;
            color: #92400e;
        }

        /* Table Styling */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 14px;
        }

        th {
            background: #f8fafc;
            color: #475569;
            font-weight: bold;
            padding: 12px 16px;
            border-bottom: 2px solid #e2e8f0;
            white-space: nowrap;
        }

        td {
            padding: 12px 16px;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            vertical-align: middle;
        }

        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 11px;
            color: #94a3b8;
        }

        /* Responsive Breakpoints */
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

            .search-box {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>
<div class="layout">

    <!-- Sidebar Navigation -->
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-icon">🏅</div>
            <div class="brand-text">
                <h2>Sports System</h2>
                <span><?php echo ($user_role === 'admin') ? 'Administrator Portal' : 'Staff Portal'; ?></span>
            </div>
        </div>

        <div class="menu-title">Main Menu</div>

        <a class="nav-link" href="<?php echo ($user_role === 'admin') ? '../admin/dashboard.php' : 'dashboard.php'; ?>">
            <span class="nav-icon">📊</span>
            <span>Dashboard</span>
        </a>

        <?php if ($user_role === 'admin') { ?>
            <a class="nav-link" href="../admin/student/students.php">
                <span class="nav-icon">👨‍🎓</span>
                <span>Students</span>
            </a>

            <a class="nav-link" href="../admin/equipment/equipment.php">
                <span class="nav-icon">⚽</span>
                <span>Equipment</span>
            </a>

            <a class="nav-link" href="../admin/category/categories.php">
                <span class="nav-icon">🏷️</span>
                <span>Categories</span>
            </a>
        <?php } ?>

        <a class="nav-link" href="borrowings.php">
            <span class="nav-icon">📋</span>
            <span>Borrowings</span>
        </a>

        <a class="nav-link" href="find_student.php">
            <span class="nav-icon">➕</span>
            <span>Issue Equipment</span>
        </a>

        <a class="nav-link active" href="return_equipment.php">
            <span class="nav-icon">🔄</span>
            <span>Return Equipment</span>
        </a>

        <a class="nav-link" href="lost_items.php">
            <span class="nav-icon">⚠️</span>
            <span>Lost Items</span>
        </a>

        <div class="menu-title" style="margin-top: 18px;">Account</div>

        <a class="nav-link logout" href="../logout.php">
            <span class="nav-icon">🚪</span>
            <span>Logout</span>
        </a>
    </aside>

    <!-- Main Workspace -->
    <main class="main">

        <!-- Header -->
        <div class="topbar">
            <div>
                <h1>Return Equipment</h1>
                <p>Search active borrowings and select records for equipment return processing.</p>
            </div>

            <div class="profile">
                <div class="avatar">
                    <?php echo strtoupper(substr($full_name, 0, 1)); ?>
                </div>
                <div>
                    <strong><?php echo $full_name; ?></strong>
                    <span><?php echo ucfirst($user_role); ?></span>
                </div>
            </div>
        </div>

        <!-- Search Form Card -->
        <section class="panel">
            <div class="panel-header">
                <h3>Search Active Borrowings</h3>
                <p>Enter student registration number to view open borrowing records.</p>
            </div>

            <form method="POST">
                <?= csrf_field() ?>
                <label for="registration_no">Student Registration Number</label>
                <div class="search-box">
                    <input
                        type="text"
                        id="registration_no"
                        name="registration_no"
                        value="<?php echo htmlspecialchars($registration_no); ?>"
                        placeholder="e.g. IT2024001"
                        required
                    >
                    <button type="submit" class="btn">
                        <span>🔍</span> Search Borrowings
                    </button>
                </div>
            </form>

            <?php if ($message !== "") { ?>
                <div class="message">
                    ⚠️ <?php echo htmlspecialchars($message); ?>
                </div>
            <?php } ?>
        </section>

        <!-- Search Results Table Panel -->
        <?php if (!empty($borrowings)) { ?>
            <section class="panel">
                <div class="panel-header">
                    <h3>Active Borrowing Records</h3>
                </div>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Borrowing ID</th>
                                <th>Student Name</th>
                                <th>Registration No</th>
                                <th>Borrow Date</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th style="text-align: center;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($borrowings as $row) { ?>
                                <tr>
                                    <td><strong>#<?php echo $row["borrowing_id"]; ?></strong></td>
                                    <td><?php echo htmlspecialchars($row["student_name"]); ?></td>
                                    <td><?php echo htmlspecialchars($row["registration_no"]); ?></td>
                                    <td><?php echo $row["borrow_date"]; ?></td>
                                    <td><?php echo $row["due_date"]; ?></td>
                                    <td>
                                        <?php
                                        $badge_class = ($row["status"] === 'Partially_Returned') ? 'badge-partial' : 'badge-active';
                                        ?>
                                        <span class="badge <?php echo $badge_class; ?>">
                                            <?php echo htmlspecialchars($row["status"]); ?>
                                        </span>
                                    </td>
                                    <td style="text-align: center;">
                                        <a
                                            class="select-btn"
                                            href="process_return.php?borrowing_id=<?php echo $row["borrowing_id"]; ?>"
                                        >
                                            Select ➔
                                        </a>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php } ?>

        <div class="footer">
            University Sports Equipment Borrowing & Management System
        </div>

    </main>
</div>
</body>
</html>