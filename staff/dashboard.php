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

// Calculate time-based greeting
$hour = (int)date('H');
if ($hour < 12) {
    $greeting = "Good Morning";
} elseif ($hour < 18) {
    $greeting = "Good Afternoon";
} else {
    $greeting = "Good Evening";
}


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
 

    <!-- Font Awesome 6 Icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<!-- Chart.js Analytics Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

   <style>
    /* CSS Custom Properties / Variables */
    :root {
        --bg-body: #f4f7fb;
        --bg-card: #ffffff;
        --bg-sidebar: #0f172a;
        --text-main: #1f2937;
        --text-muted: #64748b;
        --border-color: #e5e7eb;
        --primary: #2563eb;
        --primary-hover: #1d4ed8;
        --sidebar-active: #1e3a8a;
        --stat-icon-bg: #eff6ff;
        --stat-icon-color: #2563eb;
        --action-card-bg: #fbfdff;
        --check-border: #eef2f7;
        --avatar-bg: #dbeafe;
        --avatar-text: #1d4ed8;
        --shadow: rgba(15, 23, 42, 0.04);
    }

    [data-theme="dark"] {
        --bg-body: #0f172a;
        --bg-card: #1e293b;
        --bg-sidebar: #020617;
        --text-main: #f8fafc;
        --text-muted: #94a3b8;
        --border-color: #334155;
        --primary: #3b82f6;
        --primary-hover: #2563eb;
        --sidebar-active: #1d4ed8;
        --stat-icon-bg: #0f172a;
        --stat-icon-color: #60a5fa;
        --action-card-bg: #0f172a;
        --check-border: #334155;
        --avatar-bg: #1e3a8a;
        --avatar-text: #93c5fd;
        --shadow: rgba(0, 0, 0, 0.3);
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: Arial, Helvetica, sans-serif;
    }

    body {
        background: var(--bg-body);
        color: var(--text-main);
        min-height: 100vh;
        transition: background 0.3s ease, color 0.3s ease;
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
        background: var(--bg-sidebar);
        color: #e5e7eb;
        padding: 22px 15px;
        position: fixed;
        top: 0;
        left: 0;
        bottom: 0;
        overflow-y: auto;
        transition: background 0.3s ease;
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
        background: var(--primary);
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
        background: var(--sidebar-active);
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
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        padding: 17px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        box-shadow: 0 3px 12px var(--shadow);
        transition: background 0.3s ease, border-color 0.3s ease;
    }

    .topbar h1 {
        font-size: 23px;
        margin-bottom: 4px;
        color: var(--text-main);
    }

    .topbar p {
        color: var(--text-muted);
        font-size: 13px;
    }

    .topbar-actions {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    /* Theme Toggle Button */
    .theme-toggle {
        background: var(--stat-icon-bg);
        border: 1px solid var(--border-color);
        color: var(--text-main);
        padding: 8px 12px;
        border-radius: 10px;
        cursor: pointer;
        font-size: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: 0.2s ease;
    }

    .theme-toggle:hover {
        background: var(--border-color);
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
        background: var(--avatar-bg);
        color: var(--avatar-text);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
    }

    .profile strong {
        display: block;
        font-size: 13px;
        color: var(--text-main);
    }

    .profile span {
        color: var(--text-muted);
        font-size: 11px;
    }

    /* Welcome */
    .welcome {
        margin-top: 20px;
        background: linear-gradient(135deg, var(--primary-hover), var(--primary));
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
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.18);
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
        color: var(--text-main);
    }

    .stats {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 15px;
    }

    .stat-card {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 14px;
        padding: 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        box-shadow: 0 3px 12px var(--shadow);
        transition: background 0.3s ease, border-color 0.3s ease;
    }

    .stat-card p {
        color: var(--text-muted);
        font-size: 12px;
        margin-bottom: 7px;
    }

    .stat-card h3 {
        font-size: 25px;
        color: var(--text-main);
    }

    .stat-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        background: var(--stat-icon-bg);
        color: var(--stat-icon-color);
    }

    /* Action cards & Panels */
    .content-grid {
        display: grid;
        grid-template-columns: 1.4fr 1fr;
        gap: 18px;
        margin-top: 18px;
    }

    .panel {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        padding: 19px;
        box-shadow: 0 3px 12px var(--shadow);
        transition: background 0.3s ease, border-color 0.3s ease;
    }

    .panel-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
    }

    .panel-header h3 {
        font-size: 16px;
        color: var(--text-main);
    }

    .panel-header span {
        font-size: 11px;
        color: var(--text-muted);
    }

    .actions {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }

    .action-card {
        border: 1px solid var(--border-color);
        border-radius: 13px;
        padding: 15px;
        transition: 0.2s ease;
        background: var(--action-card-bg);
    }

    .action-card:hover {
        transform: translateY(-2px);
        border-color: var(--primary);
        box-shadow: 0 5px 15px rgba(37, 99, 235, 0.08);
    }

    .action-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: var(--stat-icon-bg);
        color: var(--stat-icon-color);
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 11px;
        font-size: 17px;
    }

    .action-card h4 {
        font-size: 13px;
        margin-bottom: 5px;
        color: var(--text-main);
    }

    .action-card p {
        font-size: 11px;
        color: var(--text-muted);
        line-height: 1.45;
    }

    /* Checklist */
    .check-item {
        display: flex;
        gap: 10px;
        padding: 12px 0;
        border-bottom: 1px solid var(--check-border);
    }

    .check-item:last-child {
        border-bottom: none;
    }

    .check-number {
        width: 27px;
        height: 27px;
        border-radius: 8px;
        background: var(--stat-icon-bg);
        color: var(--stat-icon-color);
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
        color: var(--text-main);
    }

    .check-item p {
        font-size: 11px;
        color: var(--text-muted);
        line-height: 1.4;
    }

    /* Footer */
    .footer {
        margin-top: 22px;
        text-align: center;
        font-size: 11px;
        color: var(--text-muted);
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

    <div class="topbar-actions">
        <!-- Dark Mode Toggle Button -->
        <button id="theme-toggle" class="theme-toggle" aria-label="Toggle Theme">
            <span id="theme-icon">🌙</span>
        </button>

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
</div>

        <!-- Welcome -->
        <section class="welcome">
            <div>
                <h2><?php echo $greeting; ?>, <?php echo $full_name; ?> 👋</h2>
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

<script>
    const themeToggleBtn = document.getElementById('theme-toggle');
    const themeIcon = document.getElementById('theme-icon');

    // System preferences or previously saved preference check
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme) {
        document.documentElement.setAttribute('data-theme', savedTheme);
        themeIcon.textContent = savedTheme === 'dark' ? '☀️' : '🌙';
    }

    // Toggle button event listener
    themeToggleBtn.addEventListener('click', () => {
        const currentTheme = document.documentElement.getAttribute('data-theme');
        const targetTheme = currentTheme === 'dark' ? 'light' : 'dark';

        document.documentElement.setAttribute('data-theme', targetTheme);
        localStorage.setItem('theme', targetTheme);
        themeIcon.textContent = targetTheme === 'dark' ? '☀️' : '🌙';
    });
</script>
</body>
</html>
