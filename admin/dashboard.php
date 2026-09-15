<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

$full_name = htmlspecialchars($_SESSION["full_name"] ?? "Admin User");

/*
|--------------------------------------------------------------------------
| Fetch Dynamic System Metrics from Database
|--------------------------------------------------------------------------
*/

// 1. Total Students Count
$sql_students = "SELECT COUNT(*) AS total FROM students";
$res_students = $conn->query($sql_students);
$total_students = ($res_students && $row = $res_students->fetch_assoc()) ? $row['total'] : 0;

// 2. Total Equipment Count
$sql_equipment = "SELECT COUNT(*) AS total FROM equipment";
$res_equipment = $conn->query($sql_equipment);
$total_equipment = ($res_equipment && $row = $res_equipment->fetch_assoc()) ? $row['total'] : 0;

// 3. Currently Borrowed Items Count
$sql_borrowed = "SELECT COUNT(*) AS total FROM borrowings WHERE status IN ('Active', 'Borrowed', 'Partially_Returned')";
$res_borrowed = $conn->query($sql_borrowed);
$total_borrowed = ($res_borrowed && $row = $res_borrowed->fetch_assoc()) ? $row['total'] : 0;

// 4. Lost / Damaged Items Count
$sql_lost = "SELECT COUNT(*) AS total FROM loss_records WHERE status = 'Pending'";
$res_lost = $conn->query($sql_lost);
$total_lost = ($res_lost && $row = $res_lost->fetch_assoc()) ? $row['total'] : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Sports Equipment System</title>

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

        /* Welcome Section */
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

        /* Stat Cards */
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

        /* Overview Panel */
        .panel {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 24px;
            margin-top: 20px;
            box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
        }

        .panel-header {
            margin-bottom: 12px;
        }

        .panel-header h3 {
            font-size: 18px;
            color: #0f172a;
        }

        .panel p {
            color: #64748b;
            font-size: 13px;
            line-height: 1.6;
        }

        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 11px;
            color: #94a3b8;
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
                    <h3><?php echo $total_borrowed; ?></h3>
                </div>
                <div class="stat-icon">📋</div>
            </div>

            <div class="stat-card">
                <div>
                    <p>Lost Items</p>
                    <h3><?php echo $total_lost; ?></h3>
                </div>
                <div class="stat-icon">⚠️</div>
            </div>
        </section>

        <!-- Information Panel -->
        <section class="panel">
            <div class="panel-header">
                <h3>System Overview</h3>
            </div>
            <p>
                Use the left side menu to manage student registrations, update sports equipment stock levels,
                track currently borrowed items, and view system reports.
            </p>
        </section>

        <div class="footer">
            University Sports Equipment Borrowing & Management System
        </div>

    </main>
</div>
</body>
</html>