<?php
session_start();

if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] !== "counter_staff" && $_SESSION["role"] !== "admin")
) {
    header("Location: ../login.php");
    exit;
}

$borrowing_id = $_GET["id"] ?? "";
$full_name = htmlspecialchars($_SESSION["full_name"] ?? "Staff User");
$user_role = $_SESSION["role"];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Borrowing Successful | Sports Equipment System</title>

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

        /* Success Panel */
        .success-panel {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 35px;
            box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
            max-width: 650px;
            text-align: center;
        }

        .success-icon {
            width: 70px;
            height: 70px;
            background: #dcfce7;
            color: #16a34a;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            margin: 0 auto 20px;
        }

        .success-panel h2 {
            font-size: 22px;
            color: #0f172a;
            margin-bottom: 10px;
        }

        .success-panel p {
            color: #475569;
            font-size: 14px;
            line-height: 1.5;
            margin-bottom: 20px;
        }

        .borrowing-badge {
            display: inline-block;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 8px 16px;
            border-radius: 10px;
            font-size: 15px;
            color: #0f172a;
            font-weight: bold;
            margin-bottom: 25px;
        }

        .action-buttons {
            display: flex;
            flex-direction: column;
            gap: 10px;
            max-width: 320px;
            margin: 0 auto;
        }

        .btn {
            background: #2563eb;
            color: white;
            padding: 12px 20px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: bold;
            transition: 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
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

        <a class="nav-link active" href="find_student.php">
            <span class="nav-icon">➕</span>
            <span>Issue Equipment</span>
        </a>

        <a class="nav-link" href="#">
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
                <h1>Transaction Confirmation</h1>
                <p>Status of equipment issue transaction.</p>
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

        <!-- Success Panel -->
        <section class="success-panel">
            <div class="success-icon">✓</div>
            <h2>Borrowing Successful!</h2>
            <p>The sports equipment has been successfully recorded and issued to the student.</p>

            <div class="borrowing-badge">
                Borrowing Record ID: #<?php echo htmlspecialchars($borrowing_id); ?>
            </div>

            <div class="action-buttons">
                <a href="find_student.php" class="btn">
                    <span>➕</span> Borrow Another Equipment
                </a>

                <a href="borrowings.php" class="btn btn-secondary">
                    <span>📋</span> View Borrowing Records
                </a>

                <a href="<?php echo ($user_role === 'admin') ? '../admin/dashboard.php' : 'dashboard.php'; ?>" class="btn btn-secondary">
                    <span>📊</span> Back to Dashboard
                </a>
            </div>
        </section>

        <div class="footer">
            University Sports Equipment Borrowing & Management System
        </div>

    </main>
</div>
</body>
</html>