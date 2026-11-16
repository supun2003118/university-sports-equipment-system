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

/*
|--------------------------------------------------------------------------
| Get borrowing ID
|--------------------------------------------------------------------------
*/

$borrowing_id = 0;

if (
    isset($_GET["borrowing_id"]) &&
    is_numeric($_GET["borrowing_id"])
) {
    $borrowing_id = (int) $_GET["borrowing_id"];
}

if (
    isset($_POST["borrowing_id"]) &&
    is_numeric($_POST["borrowing_id"])
) {
    $borrowing_id = (int) $_POST["borrowing_id"];
}

if ($borrowing_id <= 0) {
    header("Location: return_equipment.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| If this is the first visit, show the borrowed items
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "GET") {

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
            WHERE b.borrowing_id = ?
            AND b.status <> 'Returned'
            LIMIT 1";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die("Database error: " . $conn->error);
    }

    $stmt->bind_param("i", $borrowing_id);
    $stmt->execute();

    $borrowing_result = $stmt->get_result();

    if ($borrowing_result->num_rows !== 1) {
        die("No active borrowing record found.");
    }

    $borrowing = $borrowing_result->fetch_assoc();

    /*
    |--------------------------------------------------------------------------
    | Get borrowed items
    |--------------------------------------------------------------------------
    */

    $sql = "SELECT
                bd.borrowing_detail_id,
                bd.quantity_borrowed,
                bd.quantity_returned,
                bd.item_status,
                bd.condition_borrowed,
                e.equipment_name
            FROM borrowing_details bd
            INNER JOIN equipment e
                ON bd.equipment_id = e.equipment_id
            WHERE bd.borrowing_id = ?";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die("Database error: " . $conn->error);
    }

    $stmt->bind_param("i", $borrowing_id);
    $stmt->execute();

    $details_result = $stmt->get_result();

    $details = [];

    while ($row = $details_result->fetch_assoc()) {
        $details[] = $row;
    }
    ?>

    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Process Return | Sports Equipment System</title>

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

            /* Panels */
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

            /* Table Styling */
            .table-responsive {
                width: 100%;
                overflow-x: auto;
                margin-bottom: 20px;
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

            input[type="number"],
            select,
            textarea {
                width: 100%;
                padding: 9px 12px;
                border: 1px solid #cbd5e1;
                border-radius: 8px;
                font-size: 14px;
                outline: none;
                background-color: #ffffff;
                transition: 0.2s;
            }

            input[type="number"]:focus,
            select:focus,
            textarea:focus {
                border-color: #2563eb;
                box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
            }

            label {
                font-size: 13px;
                font-weight: bold;
                color: #374151;
                margin-bottom: 8px;
                display: block;
            }

            .btn {
                background: #16a34a;
                color: white;
                padding: 12px 22px;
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
                background: #15803d;
            }

            .btn-back {
                background: #f1f5f9;
                color: #475569;
                border: 1px solid #cbd5e1;
                padding: 10px 18px;
                border-radius: 10px;
                font-size: 13px;
                font-weight: bold;
                display: inline-flex;
                align-items: center;
                gap: 6px;
                margin-top: 15px;
            }

            .btn-back:hover {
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

            <!-- Top Header Bar -->
            <div class="topbar">
                <div>
                    <h1>Process Return</h1>
                    <p>Specify returned quantities and inspect item conditions.</p>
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

            <section class="panel">
                <div class="panel-header">
                    <h3>Student Borrowing Overview</h3>
                </div>

                <div class="student-card">
                    <div class="info-item">
                        <span>Student Name</span>
                        <strong><?php echo htmlspecialchars($borrowing["student_name"]); ?></strong>
                    </div>
                    <div class="info-item">
                        <span>Registration No</span>
                        <strong><?php echo htmlspecialchars($borrowing["registration_no"]); ?></strong>
                    </div>
                    <div class="info-item">
                        <span>Borrowing ID</span>
                        <strong>#<?php echo $borrowing["borrowing_id"]; ?></strong>
                    </div>
                    <div class="info-item">
                        <span>Borrow Date</span>
                        <strong><?php echo $borrowing["borrow_date"]; ?></strong>
                    </div>
                    <div class="info-item">
                        <span>Due Date</span>
                        <strong><?php echo $borrowing["due_date"]; ?></strong>
                    </div>
                </div>

                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="borrowing_id" value="<?php echo $borrowing_id; ?>">

                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Equipment</th>
                                    <th>Borrowed Qty</th>
                                    <th>Already Returned</th>
                                    <th>Remaining</th>
                                    <th style="width: 120px;">Return Qty</th>
                                    <th style="width: 150px;">Result</th>
                                    <th style="width: 150px;">Condition</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($details as $item) { ?>
                                    <?php
                                    $remaining = $item["quantity_borrowed"] - $item["quantity_returned"];
                                    ?>
                                    <?php if ($remaining > 0) { ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($item["equipment_name"]); ?></strong></td>
                                            <td><?php echo $item["quantity_borrowed"]; ?></td>
                                            <td><?php echo $item["quantity_returned"]; ?></td>
                                            <td><span style="color: #d97706; font-weight: bold;"><?php echo $remaining; ?></span></td>
                                            <td>
                                                <input
                                                    type="number"
                                                    name="return_qty[<?php echo $item["borrowing_detail_id"]; ?>]"
                                                    min="0"
                                                    max="<?php echo $remaining; ?>"
                                                    value="<?php echo $remaining; ?>"
                                                    required
                                                >
                                            </td>
                                            <td>
                                                <select name="item_status[<?php echo $item["borrowing_detail_id"]; ?>]">
                                                    <option value="Returned">Returned</option>
                                                    <option value="Lost">Lost</option>
                                                    <option value="Damaged">Damaged</option>
                                                </select>
                                            </td>
                                            <td>
                                                <select name="condition_returned[<?php echo $item["borrowing_detail_id"]; ?>]">
                                                    <option value="Good" selected>Good</option>
                                                    <option value="Fair">Fair</option>
                                                    <option value="Poor">Poor</option>
                                                    <option value="Lost">Lost</option>
                                                    <option value="Damaged">Damaged</option>
                                                </select>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>

                    <div style="margin-bottom: 20px;">
                        <label for="description">Lost / Damaged Description (Optional)</label>
                        <textarea
                            id="description"
                            name="description"
                            rows="3"
                            placeholder="Enter additional details if any item is lost or damaged..."
                        ></textarea>
                    </div>

                    <button type="submit" class="btn">
                        <span>✅</span> Complete Return Process
                    </button>
                </form>

                <div>
                    <a href="return_equipment.php" class="btn-back">
                        ← Back to Borrowings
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

    <?php
    exit;
}

/*
|--------------------------------------------------------------------------
| PROCESS RETURN POST
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!verify_csrf_token()) {
        die("Invalid or expired request. Please try again.");
    }

    $return_qty = $_POST["return_qty"] ?? [];
    $item_status = $_POST["item_status"] ?? [];
    $condition_returned = $_POST["condition_returned"] ?? [];
    $description = trim($_POST["description"] ?? "");

    if (empty($return_qty)) {
        die("No return items were selected.");
    }

    /*
    |--------------------------------------------------------------------------
    | Verify borrowing
    |--------------------------------------------------------------------------
    */

    $sql = "SELECT borrowing_id, status FROM borrowings WHERE borrowing_id = ? AND status <> 'Returned' LIMIT 1";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die("Database error: " . $conn->error);
    }

    $stmt->bind_param("i", $borrowing_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows !== 1) {
        die("This borrowing is already completed or does not exist.");
    }

    $conn->begin_transaction();

    try {

        foreach ($return_qty as $detail_id => $qty) {

            $detail_id = (int) $detail_id;
            $qty = (int) $qty;

            if ($qty <= 0) {
                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Get borrowing detail
            |--------------------------------------------------------------------------
            */

            $sql = "SELECT
                        bd.borrowing_detail_id,
                        bd.borrowing_id,
                        bd.equipment_id,
                        bd.quantity_borrowed,
                        bd.quantity_returned,
                        e.equipment_name
                    FROM borrowing_details bd
                    INNER JOIN equipment e
                        ON bd.equipment_id = e.equipment_id
                    WHERE bd.borrowing_detail_id = ?
                    AND bd.borrowing_id = ?
                    LIMIT 1";

            $stmt = $conn->prepare($sql);

            if (!$stmt) {
                throw new Exception("Could not prepare detail query.");
            }

            $stmt->bind_param("ii", $detail_id, $borrowing_id);
            $stmt->execute();
            $detail_result = $stmt->get_result();

            if ($detail_result->num_rows !== 1) {
                throw new Exception("Invalid borrowing item.");
            }

            $detail = $detail_result->fetch_assoc();
            $remaining = $detail["quantity_borrowed"] - $detail["quantity_returned"];

            if ($qty > $remaining) {
                throw new Exception("Return quantity exceeds remaining quantity for " . $detail["equipment_name"]);
            }

            $status = $item_status[$detail_id] ?? "Returned";
            $condition = $condition_returned[$detail_id] ?? "Good";
            $new_returned = $detail["quantity_returned"] + $qty;

            if ($new_returned >= $detail["quantity_borrowed"]) {
                $new_status = $status;
            } else {
                $new_status = "Borrowed";
            }

            $sql = "UPDATE borrowing_details
                    SET quantity_returned = ?, item_status = ?, condition_returned = ?
                    WHERE borrowing_detail_id = ?";

            $stmt = $conn->prepare($sql);

            if (!$stmt) {
                throw new Exception("Could not update borrowing detail.");
            }

            $stmt->bind_param("issi", $new_returned, $new_status, $condition, $detail_id);
            $stmt->execute();

            /*
            |--------------------------------------------------------------------------
            | Return item to available stock
            |--------------------------------------------------------------------------
            */

            if ($status === "Returned" && $qty > 0) {
                $sql = "UPDATE equipment SET available_quantity = available_quantity + ? WHERE equipment_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ii", $qty, $detail["equipment_id"]);
                $stmt->execute();
            }

            /*
            |--------------------------------------------------------------------------
            | Create lost record
            |--------------------------------------------------------------------------
            */

            if (($status === "Lost" || $status === "Damaged") && $qty > 0) {
                $sql = "INSERT INTO loss_records (borrowing_detail_id, lost_quantity, reported_date, description, status)
                        VALUES (?, ?, NOW(), ?, 'Pending')";

                $stmt = $conn->prepare($sql);

                if (!$stmt) {
                    throw new Exception("Could not create lost record.");
                }

                $stmt->bind_param("iis", $detail_id, $qty, $description);
                $stmt->execute();
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Calculate borrowing status
        |--------------------------------------------------------------------------
        */

        $sql = "SELECT SUM(quantity_borrowed) AS total_borrowed, SUM(quantity_returned) AS total_returned
                FROM borrowing_details WHERE borrowing_id = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $borrowing_id);
        $stmt->execute();
        $summary_result = $stmt->get_result();
        $summary = $summary_result->fetch_assoc();

        if ($summary["total_borrowed"] == $summary["total_returned"]) {
            $borrowing_status = "Returned";
        } else {
            $borrowing_status = "Partially_Returned";
        }

        /*
        |--------------------------------------------------------------------------
        | Update borrowing status & date
        |--------------------------------------------------------------------------
        */

        $return_date = date("Y-m-d H:i:s");

        $sql = "UPDATE borrowings SET return_date = ?, status = ? WHERE borrowing_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssi", $return_date, $borrowing_status, $borrowing_id);
        $stmt->execute();

        $conn->commit();

        header("Location: return_success.php?id=" . $borrowing_id);
        exit;

    } catch (Exception $e) {
        $conn->rollback();
        die("Return process failed: " . htmlspecialchars($e->getMessage()));
    }
}
?>