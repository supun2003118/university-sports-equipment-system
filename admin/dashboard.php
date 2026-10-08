<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

$full_name = htmlspecialchars($_SESSION["full_name"] ?? "Admin User");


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


// Dashboard Counts

// 1. Total Students
$result = $conn->query("SELECT COUNT(*) AS total FROM students");
$total_students = $result->fetch_assoc()['total'];


// 2. Total Equipment
$result = $conn->query("SELECT COUNT(*) AS total FROM equipment");
$total_equipment = $result->fetch_assoc()['total'];


// 3. Currently Borrowed Equipment
$result = $conn->query("
    SELECT COALESCE(SUM(quantity_borrowed - quantity_returned), 0) AS total
    FROM borrowing_details
    WHERE item_status = 'Borrowed'
");
$current_borrowed = $result->fetch_assoc()['total'];


// 4. Lost Items
$result = $conn->query("
    SELECT COALESCE(SUM(lost_quantity), 0) AS total
    FROM loss_records
    WHERE status = 'Pending'
");
$lost_items = $result->fetch_assoc()['total'];

// 5. Recent Borrowing Transactions (Top 5)
$recent_borrowings = $conn->query("
    SELECT 
        s.full_name AS student_name, 
        e.equipment_name, 
        bd.item_status,
        bd.borrow_date
    FROM borrowing_details bd
    JOIN borrowings b ON bd.borrow_id = b.borrow_id
    JOIN students s ON b.student_id = s.student_id
    JOIN equipment e ON bd.equipment_id = e.equipment_id
    ORDER BY bd.borrow_date DESC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Sports Equipment System</title>

   <style>
    /* CSS Variables (Light & Dark Mode) */
    :root {
        --bg-body: #f4f7fb;
        --bg-card: #ffffff;
        --bg-sidebar: #0f172a;
        --text-main: #0f172a;
        --text-muted: #64748b;
        --border-color: #e5e7eb;
        --primary: #2563eb;
        --primary-hover: #1d4ed8;
        --sidebar-active: #1e3a8a;
        --stat-icon-bg: #eff6ff;
        --stat-icon-color: #2563eb;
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

    /* Main Area */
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

    /* Welcome Section */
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

    /* Stat Cards */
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

    /* Overview Panel */
    .panel {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        padding: 24px;
        margin-top: 20px;
        box-shadow: 0 3px 12px var(--shadow);
        transition: background 0.3s ease, border-color 0.3s ease;
    }

    .panel-header {
        margin-bottom: 12px;
    }

    .panel-header h3 {
        font-size: 18px;
        color: var(--text-main);
    }

    .panel p {
        color: var(--text-muted);
        font-size: 13px;
        line-height: 1.6;
    }

    .footer {
        margin-top: 30px;
        text-align: center;
        font-size: 11px;
        color: var(--text-muted);
    }

    /* Responsive */
    @media (max-width: 1100px) {
        .stats {
            grid-template-columns: repeat(2, 1fr);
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
                <h2>Sports System</h2>
                <span>Administrator Portal</span>
            </div>
        </div>

        <div class="menu-title">Main Menu</div>

        <a class="nav-link active" href="dashboard.php">
            <span class="nav-icon">📊</span>
            <span>Dashboard</span>
        </a>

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

        <a class="nav-link" href="../staff/borrowings.php">
            <span class="nav-icon">📋</span>
            <span>Borrowings</span>
        </a>

        <a class="nav-link" href="../staff/lost_items.php">
            <span class="nav-icon">⚠️</span>
            <span>Lost Items</span>
        </a>


        <div class="menu-title" style="margin-top: 18px;">Account</div>

        <a class="nav-link logout" href="../logout.php">
            <span class="nav-icon">🚪</span>
            <span>Logout</span>
        </a>
    </aside>

    <!-- Main Content -->
    <main class="main">

       <!-- Top Bar -->
<div class="topbar">
    <div>
        <h1>Admin Dashboard</h1>
        <p>Overview and manage your system data efficiently.</p>
    </div>

    <div class="topbar-actions">
        <!-- Theme Toggle Button -->
        <button id="theme-toggle" class="theme-toggle" aria-label="Toggle Theme">
            <span id="theme-icon">🌙</span>
        </button>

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
</div>

        <!-- Welcome Banner -->
        <section class="welcome">
            <div>
                <h2>Welcome, <?php echo $full_name; ?> 👋</h2>
                <p>
                    Use the navigation menu to manage students, sports equipment inventory,
                    category records, borrowing transactions, and system reports.
                </p>
            </div>

            <div class="welcome-badge">
                <strong>Admin</strong>
                <span>System Overview</span>
            </div>
        </section>

        <!-- System Overview Cards -->
        <h2 class="section-title">System Metrics</h2>

        <section class="stats">
            <div class="stat-card">
                <div>
                    <p>Total Students</p>
                    <h3><?php echo $total_students; ?></h3>
                </div>
                <div class="stat-icon">👨‍🎓</div>
            </div>

            <div class="stat-card">
                <div>
                    <p>Total Equipment</p>
                    <h3><?php echo $total_equipment; ?></h3>
                </div>
                <div class="stat-icon">⚽</div>
            </div>

            <div class="stat-card">
                <div>
                    <p>Currently Borrowed</p>
                    <h3><?php echo $current_borrowed; ?></h3>
                </div>
                <div class="stat-icon">📋</div>
            </div>

            <div class="stat-card">
                <div>
                    <p>Lost Items</p>
                    <h3><?php echo $lost_items; ?></h3>
                </div>
                <div class="stat-icon">⚠️</div>
            </div>
        </section>

       <!-- Dynamic Recent Borrowings Table -->
<section class="panel">
    <div class="panel-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
        <h3>Recent Borrowing Transactions</h3>
        <a href="../staff/borrowings.php" style="color: #2563eb; font-size: 13px; font-weight: bold; text-decoration: none;">View All →</a>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; font-size: 14px; text-align: left;">
            <thead>
                <tr style="border-bottom: 2px solid #f1f5f9; color: #64748b; font-size: 12px; text-transform: uppercase;">
                    <th style="padding: 10px;">Student</th>
                    <th style="padding: 10px;">Equipment</th>
                    <th style="padding: 10px;">Date</th>
                    <th style="padding: 10px;">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($recent_borrowings && $recent_borrowings->num_rows > 0): ?>
                    <?php while ($row = $recent_borrowings->fetch_assoc()): ?>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 12px 10px; font-weight: 500; color: #0f172a;">
                                <?php echo htmlspecialchars($row['student_name']); ?>
                            </td>
                            <td style="padding: 12px 10px; color: #334155;">
                                <?php echo htmlspecialchars($row['equipment_name']); ?>
                            </td>
                            <td style="padding: 12px 10px; color: #64748b;">
                                <?php echo date('M d, Y', strtotime($row['borrow_date'])); ?>
                            </td>
                            <td style="padding: 12px 10px;">
                                <span style="padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; background: #dbeafe; color: #1e40af;">
                                    <?php echo htmlspecialchars($row['item_status']); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="padding: 20px; text-align: center; color: #94a3b8;">No recent borrowing records found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

        <div class="footer">
            University Sports Equipment Borrowing & Management System
        </div>

        

    </main>
</div>
<script>
    const themeToggleBtn = document.getElementById('theme-toggle');
    const themeIcon = document.getElementById('theme-icon');

    // Load user preference on startup
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme) {
        document.documentElement.setAttribute('data-theme', savedTheme);
        themeIcon.textContent = savedTheme === 'dark' ? '☀️' : '🌙';
    }

    // Toggle theme on button click
    themeToggleBtn.addEventListener('click', () => {
        const currentTheme = document.documentElement.getAttribute('data-theme');
        const targetTheme = currentTheme === 'dark' ? 'light' : 'dark';

        document.documentElement.setAttribute('data-theme', targetTheme);
        localStorage.setItem('theme', targetTheme);
        themeIcon.textContent = targetTheme === 'dark' ? '☀️' : '🌙';
    });
</script>
</body>

</body>
</html>