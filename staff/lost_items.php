<?php
session_start();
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

$sql = "SELECT
            l.loss_id,
            l.lost_quantity,
            l.reported_date,
            l.description,
            l.status,

            b.borrowing_id,

            s.registration_no,
            s.student_name,

            e.equipment_name

        FROM loss_records l

        INNER JOIN borrowing_details bd
            ON l.borrowing_detail_id = bd.borrowing_detail_id

        INNER JOIN borrowings b
            ON bd.borrowing_id = b.borrowing_id

        INNER JOIN students s
            ON b.student_id = s.student_id

        INNER JOIN equipment e
            ON bd.equipment_id = e.equipment_id

        ORDER BY l.loss_id DESC";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lost Items | Sports Equipment System</title>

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

        /* Table Panel */
        .panel {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
        }

        .panel-header {
            margin-bottom: 20px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .panel-header h3 {
            font-size: 18px;
            color: #0f172a;
        }

        .btn-download {
            background: #0f766e;
            color: white;
            padding: 10px 18px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: bold;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.2s ease;
        }

        .btn-download:hover {
            background: #115e59;
        }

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
            padding: 14px 16px;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
        }

        tr:hover {
            background: #f8fafc;
        }

        /* Status Badges */
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: capitalize;
        }

        .badge-pending {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .badge-resolved {
            background: #f0fdf4;
            color: #16a34a;
            border: 1px solid #bbf7d0;
        }

        .empty-row {
            text-align: center;
            color: #94a3b8;
            padding: 30px;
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

        <a class="nav-link" href="find_student.php">
            <span class="nav-icon">➕</span>
            <span>Issue Equipment</span>
        </a>

        <a class="nav-link active" href="lost_items.php">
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
                <h1>Lost Items Report</h1>
                <p>Overview of reported equipment losses and replacements.</p>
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

        <!-- Table Panel -->
        <section class="panel">
            <div class="panel-header">
                <h3>Loss Records Table</h3>
                <a class="btn-download" href="download_lost_items_pdf.php">
                    <span aria-hidden="true">&#128196;</span>
                    <span>Download PDF</span>
                </a>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Loss ID</th>
                            <th>Borrowing ID</th>
                            <th>Registration No</th>
                            <th>Student Name</th>
                            <th>Equipment</th>
                            <th>Lost Qty</th>
                            <th>Reported Date</th>
                            <th>Description</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result && $result->num_rows > 0) { ?>
                            <?php while ($row = $result->fetch_assoc()) { ?>
                                <tr>
                                    <td><strong>#<?php echo $row["loss_id"]; ?></strong></td>
                                    <td>#<?php echo $row["borrowing_id"]; ?></td>
                                    <td><?php echo htmlspecialchars($row["registration_no"]); ?></td>
                                    <td><?php echo htmlspecialchars($row["student_name"]); ?></td>
                                    <td><?php echo htmlspecialchars($row["equipment_name"]); ?></td>
                                    <td><strong><?php echo $row["lost_quantity"]; ?></strong></td>
                                    <td><?php echo $row["reported_date"]; ?></td>
                                    <td><?php echo htmlspecialchars($row["description"] ?? "-"); ?></td>
                                    <td>
                                        <?php if ($row["status"] === "Pending") { ?>
                                            <span class="badge badge-pending">Pending</span>
                                        <?php } else { ?>
                                            <span class="badge badge-resolved">Resolved</span>
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                        <?php } else { ?>
                            <tr>
                                <td colspan="9" class="empty-row">
                                    No lost items recorded yet.
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </section>

        <div class="footer">
            University Sports Equipment Borrowing & Management System
        </div>

    </main>
</div>
</body>
</html>