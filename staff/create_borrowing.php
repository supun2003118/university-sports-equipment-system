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

if (!isset($_GET["student_id"]) || !is_numeric($_GET["student_id"])) {
    header("Location: find_student.php");
    exit;
}

$student_id = (int) $_GET["student_id"];
$full_name = htmlspecialchars($_SESSION["full_name"] ?? "Staff User");
$user_role = $_SESSION["role"];
$message = "";

/* Get student */
$sql = "SELECT *
        FROM students
        WHERE student_id = ?
        LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();

$student_result = $stmt->get_result();

if ($student_result->num_rows !== 1) {
    header("Location: find_student.php");
    exit;
}

$student = $student_result->fetch_assoc();

/* Get available equipment */
$equipment_sql = "SELECT
                    equipment_id,
                    equipment_name,
                    available_quantity,
                    condition_status
                  FROM equipment
                  WHERE available_quantity > 0
                  AND status = 'Available'
                  ORDER BY equipment_name ASC";

$equipment_result = $conn->query($equipment_sql);

/* Save borrowing */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!verify_csrf_token()) {
        $message = "Invalid or expired request. Please try again.";
    } else {
        $equipment_id = (int) ($_POST["equipment_id"] ?? 0);
        $quantity = (int) ($_POST["quantity"] ?? 0);
        $due_date = trim($_POST["due_date"] ?? "");
        $condition_borrowed = trim($_POST["condition_borrowed"] ?? "");

        if (
            $equipment_id <= 0 ||
            $quantity <= 0 ||
            $due_date === "" ||
            $condition_borrowed === ""
        ) {
            $message = "Please fill all required fields.";
        } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $due_date)) {
            $message = "Please enter a valid due date.";
        } elseif (!in_array($condition_borrowed, ["Good", "Fair", "Poor"], true)) {
            $message = "Please select a valid condition for the borrowed equipment.";
        } else {
            $today = new DateTime('today');
            $due = new DateTime($due_date);

            if ($due < $today) {
                $message = "Due date cannot be earlier than today.";
            } else {
                /* Check equipment */
                $sql = "SELECT *
                        FROM equipment
                        WHERE equipment_id = ?
                        AND available_quantity > 0
                        AND status = 'Available'
                        LIMIT 1";

                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $equipment_id);
                $stmt->execute();

                $equipment_result_check = $stmt->get_result();

                if ($equipment_result_check->num_rows !== 1) {
                    $message = "Selected equipment is not available.";
                } else {
                    $equipment = $equipment_result_check->fetch_assoc();

                    if ($quantity > $equipment["available_quantity"]) {
                        $message = "Requested quantity is greater than available quantity.";
                    } else {
                        $conn->begin_transaction();

                        try {
                            /* 1. Create borrowing */
                            $sql = "INSERT INTO borrowings
                                    (
                                        student_id,
                                        issued_by,
                                        borrow_date,
                                        due_date,
                                        status
                                    )
                                    VALUES (?, ?, NOW(), ?, 'Active')";

                            $stmt = $conn->prepare($sql);

                            $stmt->bind_param(
                                "iis",
                                $student_id,
                                $_SESSION["user_id"],
                                $due_date
                            );

                            $stmt->execute();

                            $borrowing_id = $conn->insert_id;

                            /* 2. Create borrowing detail */
                            $sql = "INSERT INTO borrowing_details
                                    (
                                        borrowing_id,
                                        equipment_id,
                                        quantity_borrowed,
                                        quantity_returned,
                                        item_status,
                                        condition_borrowed
                                    )
                                    VALUES (?, ?, ?, 0, 'Borrowed', ?)";

                            $stmt = $conn->prepare($sql);

                            $stmt->bind_param(
                                "iiis",
                                $borrowing_id,
                                $equipment_id,
                                $quantity,
                                $condition_borrowed
                            );

                            $stmt->execute();

                            /* 3. Reduce available quantity */
                            $sql = "UPDATE equipment
                                    SET available_quantity =
                                        available_quantity - ?
                                    WHERE equipment_id = ?";

                            $stmt = $conn->prepare($sql);

                            $stmt->bind_param(
                                "ii",
                                $quantity,
                                $equipment_id
                            );

                            $stmt->execute();

                            $conn->commit();

                            header(
                                "Location: borrowing_success.php?id="
                                . $borrowing_id
                            );
                            exit;
                        } catch (Exception $e) {
                            $conn->rollback();
                            $message = "Borrowing could not be completed.";
                        }
                    }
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
    <title>Borrow Equipment | Sports Equipment System</title>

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

        /* Student Details Card */
        .student-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 18px 20px;
            margin-bottom: 24px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
        }

        .info-item {
            display: flex;
            flex-direction: column;
        }

        .info-item span {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
            font-weight: bold;
            margin-bottom: 4px;
        }

        .info-item strong {
            font-size: 14px;
            color: #0f172a;
        }

        /* Form Panel */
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

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group.full-width {
            grid-column: span 2;
        }

        label {
            font-size: 13px;
            font-weight: bold;
            color: #374151;
            margin-bottom: 8px;
        }

        label span {
            color: #dc2626;
        }

        input[type="number"],
        input[type="date"],
        select {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-size: 14px;
            outline: none;
            background-color: #ffffff;
            transition: 0.2s;
        }

        input[type="number"]:focus,
        input[type="date"]:focus,
        select:focus {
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

            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full-width {
                grid-column: span 1;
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
                <h1>Issue Sports Equipment</h1>
                <p>Complete the borrowing record form for the selected student.</p>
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

        <!-- Form Panel -->
        <section class="panel">
            <div class="panel-header">
                <h3>Borrowing Form</h3>
                <p>Assign equipment and specify expected return date.</p>
            </div>

            <!-- Student Summary Header Box -->
            <div class="student-card">
                <div class="info-item">
                    <span>Student ID</span>
                    <strong>#<?php echo $student["student_id"]; ?></strong>
                </div>
                <div class="info-item">
                    <span>Registration No</span>
                    <strong><?php echo htmlspecialchars($student["registration_no"]); ?></strong>
                </div>
                <div class="info-item">
                    <span>Full Name</span>
                    <strong><?php echo htmlspecialchars($student["student_name"]); ?></strong>
                </div>
                <div class="info-item">
                    <span>Faculty</span>
                    <strong><?php echo htmlspecialchars($student["faculty"]); ?></strong>
                </div>
            </div>

            <?php if ($message !== "") { ?>
                <div class="message">
                    ⚠️ <?php echo htmlspecialchars($message); ?>
                </div>
            <?php } ?>

            <form method="POST">
                <?= csrf_field() ?>
                <div class="form-grid">
                    
                    <div class="form-group full-width">
                        <label for="equipment_id">Equipment <span>*</span></label>
                        <select id="equipment_id" name="equipment_id" required>
                            <option value="">-- Select Equipment --</option>
                            <?php while ($equipment = $equipment_result->fetch_assoc()) { ?>
                                <option value="<?php echo $equipment["equipment_id"]; ?>">
                                    <?php echo htmlspecialchars($equipment["equipment_name"]); ?>
                                    (Available: <?php echo $equipment["available_quantity"]; ?>)
                                </option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="quantity">Quantity <span>*</span></label>
                        <input
                            type="number"
                            id="quantity"
                            name="quantity"
                            min="1"
                            value="1"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="due_date">Due Date <span>*</span></label>
                        <input
                            type="date"
                            id="due_date"
                            name="due_date"
                            required
                        >
                    </div>

                    <div class="form-group full-width">
                        <label for="condition_borrowed">Condition When Borrowed <span>*</span></label>
                        <select id="condition_borrowed" name="condition_borrowed" required>
                            <option value="">-- Select Condition --</option>
                            <option value="Good" selected>Good</option>
                            <option value="Fair">Fair</option>
                            <option value="Poor">Poor</option>
                        </select>
                    </div>

                </div>

                <div class="form-actions">
                    <button type="submit" class="btn">
                        <span>✅</span> Confirm Borrowing
                    </button>
                    <a href="../admin/student/find_student.php" class="btn btn-secondary">
                        ← Back to Search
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