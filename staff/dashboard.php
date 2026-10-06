<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "counter_staff") {
    header("Location: ../login.php");
    exit;
}

$full_name = htmlspecialchars($_SESSION["full_name"] ?? "Staff Member");


// Database connection
$conn = new mysqli(
    "localhost",
    "root",
    "",
    "university_sports_equipment_db"
);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");


// ===============================
// STAFF DASHBOARD COUNTS
// ===============================

// 1. Today's Borrowings
$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM borrowings
    WHERE DATE(borrow_date) = CURDATE()
");

$today_borrowings = $result->fetch_assoc()['total'];


// 2. Today's Returns
$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM borrowings
    WHERE return_date IS NOT NULL
    AND DATE(return_date) = CURDATE()
");

$today_returns = $result->fetch_assoc()['total'];


// 3. Active Borrowings
$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM borrowings
    WHERE status IN ('Active', 'Partially_Returned')
");

$active_borrowings = $result->fetch_assoc()['total'];


// 4. Issues Reported Today
$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM loss_records
    WHERE DATE(reported_date) = CURDATE()
");

$issues_reported = $result->fetch_assoc()['total'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Counter Staff Dashboard | Sports Equipment System</title>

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

        /* Welcome */
        .welcome {
            margin-top: 20px;
            background: linear-gradient(135deg, #1d4ed8, #2563eb);
            color: white;
            padding: 24px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.18);
        }

        .welcome h2 {
            margin-bottom: 7px;
            font-size: 22px;
        }

        .welcome p {
            font-size: 13px;
            color: #dbeafe;
            max-width: 650px;
        }

        .welcome-badge {
            background: rgba(255,255,255,0.14);
            border: 1px solid rgba(255,255,255,0.18);
            border-radius: 14px;
            padding: 15px 18px;
            min-width: 160px;
            text-align: center;
        }

        .welcome-badge strong {
            display: block;
            font-size: 20px;
            margin-bottom: 4px;
        }

        .welcome-badge span {
            font-size: 11px;
            color: #dbeafe;
        }

        /* Stat cards */
        .section-title {
            margin: 25px 0 13px;
            font-size: 17px;
            color: #0f172a;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
        }

        .stat-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
        }

        .stat-card p {
            color: #64748b;
            font-size: 12px;
            margin-bottom: 7px;
        }

        .stat-card h3 {
            font-size: 25px;
            color: #0f172a;
        }

        .stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            background: #eff6ff;
            color: #2563eb;
        }

        /* Action cards */
        .content-grid {
            display: grid;
            grid-template-columns: 1.4fr 1fr;
            gap: 18px;
            margin-top: 18px;
        }

        .panel {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 19px;
            box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
        }

        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .panel-header h3 {
            font-size: 16px;
            color: #0f172a;
        }

        .panel-header span {
            font-size: 11px;
            color: #64748b;
        }

        .actions {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        .action-card {
            border: 1px solid #e5e7eb;
            border-radius: 13px;
            padding: 15px;
            transition: 0.2s ease;
            background: #fbfdff;
        }

        .action-card:hover {
            transform: translateY(-2px);
            border-color: #93c5fd;
            box-shadow: 0 5px 15px rgba(37, 99, 235, 0.08);
        }

        .action-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #eff6ff;
            color: #2563eb;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 11px;
            font-size: 17px;
        }

        .action-card h4 {
            font-size: 13px;
            margin-bottom: 5px;
            color: #111827;
        }

        .action-card p {
            font-size: 11px;
            color: #64748b;
            line-height: 1.45;
        }

        /* Checklist */
        .check-item {
            display: flex;
            gap: 10px;
            padding: 12px 0;
            border-bottom: 1px solid #eef2f7;
        }

        .check-item:last-child {
            border-bottom: none;
        }

        .check-number {
            width: 27px;
            height: 27px;
            border-radius: 8px;
            background: #eff6ff;
            color: #2563eb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
            flex-shrink: 0;
        }

        .check-item h4 {
            font-size: 12px;
            margin-bottom: 3px;
        }

        .check-item p {
            font-size: 11px;
            color: #64748b;
            line-height: 1.4;
        }

        /* Footer */
        .footer {
            margin-top: 22px;
            text-align: center;
            font-size: 11px;
            color: #94a3b8;
        }

        /* Responsive */
        @media (max-width: 1100px) {
            .stats {
                grid-template-columns: repeat(2, 1fr);
            }

            .content-grid {
                grid-template-columns: 1fr;
            }
        }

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

            .welcome {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        @media (max-width: 580px) {
            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .stats {
                grid-template-columns: 1fr;
            }

            .actions {
                grid-template-columns: 1fr;
            }

            .profile {
                width: 100%;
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

        <a class="nav-link active" href="#">
            <span class="nav-icon">📊</span>
            <span>Dashboard</span>
        </a>

        <a class="nav-link" href="../admin/student/find_student.php">
            <span class="nav-icon">🔎</span>
            <span>Find Student</span>
        </a>

        <a class="nav-link" href="../admin/student/add_student.php">
            <span class="nav-icon">➕</span>
            <span>Add Student</span>
        </a>

        <a class="nav-link" href="../admin/student/find_student.php">
            <span class="nav-icon">📦</span>
            <span>Borrow Equipment</span>
        </a>

        <a class="nav-link" href="return_equipment.php">
            <span class="nav-icon">↩️</span>
            <span>Return Equipment</span>
        </a>

        <a class="nav-link" href="lost_items.php">
            <span class="nav-icon">⚠️</span>
            <span>Lost / Damaged</span>
        </a>

        <div class="menu-title" style="margin-top: 18px;">Account</div>

        <a class="nav-link logout" href="../logout.php">
            <span class="nav-icon">🚪</span>
            <span>Logout</span>
        </a>
    </aside>

    <!-- Main content -->
    <main class="main">

        <!-- Top bar -->
        <div class="topbar">
            <div>
                <h1>Counter Staff Dashboard</h1>
                <p>Manage sports equipment borrowing and returns.</p>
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

        <!-- Welcome -->
        <section class="welcome">
            <div>
                <h2>Welcome, <?php echo $full_name; ?> 👋</h2>
                <p>
                    Use this dashboard to find students, issue sports equipment,
                    process returns, and record lost or damaged items.
                </p>
            </div>

            <div class="welcome-badge">
                <strong>Counter</strong>
                <span>Sports Equipment Office</span>
            </div>
        </section>

        <!-- Stats -->
        <h2 class="section-title">Today's Overview</h2>

        <section class="stats">
            <div class="stat-card">
                <div>
                    <p>Today's Borrowings</p>
                    <h3><?php echo $today_borrowings; ?></h3>
                </div>
                <div class="stat-icon">📦</div>
            </div>

            <div class="stat-card">
                <div>
                    <p>Today's Returns</p>
                    <h3><?php echo $today_returns; ?></h3>
                </div>
                <div class="stat-icon">↩️</div>
            </div>

            <div class="stat-card">
                <div>
                    <p>Active Borrowings</p>
                    <h3><?php echo $active_borrowings; ?></h3>
                </div>
                <div class="stat-icon">🏃</div>
            </div>

            <div class="stat-card">
                <div>
                    <p>Issues Reported</p>
                    <h3><?php echo $issues_reported; ?></h3>
                </div>
                <div class="stat-icon">⚠️</div>
            </div>
        </section>

        <!-- Main panels -->
        <div class="content-grid">

            <section class="panel">
                <div class="panel-header">
                    <h3>Quick Actions</h3>
                    <span>Counter operations</span>
                </div>

                <div class="actions">

                    <a class="action-card" href="../admin/student/find_student.php">
                        <div class="action-icon">🔎</div>
                        <h4>Find Student</h4>
                        <p>Search a student using registration number or student ID.</p>
                    </a>

                    <a class="action-card" href="../admin/student/add_student.php">
                        <div class="action-icon">➕</div>
                        <h4>Add Student</h4>
                        <p>Register a new student to the sports equipment system.</p>
                    </a>

                    

                    <a class="action-card" href="../admin/student/find_student.php">
                        <div class="action-icon">📦</div>
                        <h4>Borrow Equipment</h4>
                        <p>Select equipment, enter quantity, and create a borrowing record.</p>
                    </a>

                    <a class="action-card" href="#">
                        <div class="action-icon">↩️</div>
                        <h4>Return Equipment</h4>
                        <p>Check borrowed items and complete the return process.</p>
                    </a>

                    <a class="action-card" href="#">
                        <div class="action-icon">⚠️</div>
                        <h4>Lost / Damaged</h4>
                        <p>Record lost or damaged sports items linked to the borrowing.</p>
                    </a>

                </div>
            </section>

            <section class="panel">
                <div class="panel-header">
                    <h3>Counter Workflow</h3>
                    <span>Simple process</span>
                </div>

                <div class="check-item">
                    <div class="check-number">1</div>
                    <div>
                        <h4>Find Student</h4>
                        <p>Search by registration number or student ID.</p>
                    </div>
                </div>

                <div class="check-item">
                    <div class="check-number">2</div>
                    <div>
                        <h4>Select Equipment</h4>
                        <p>Choose available sports items and required quantities.</p>
                    </div>
                </div>

                <div class="check-item">
                    <div class="check-number">3</div>
                    <div>
                        <h4>Record Borrowing</h4>
                        <p>Save the borrowing date and due date.</p>
                    </div>
                </div>

                <div class="check-item">
                    <div class="check-number">4</div>
                    <div>
                        <h4>Process Return</h4>
                        <p>Check every item and update the return status.</p>
                    </div>
                </div>

                <div class="check-item">
                    <div class="check-number">5</div>
                    <div>
                        <h4>Report Issues</h4>
                        <p>Record lost or damaged items when necessary.</p>
                    </div>
                </div>
            </section>

        </div>

        <div class="footer">
            University Sports Equipment Borrowing & Management System
        </div>

    </main>
</div>
</body>
</html>
