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

$sql = "SELECT
            b.borrowing_id,
            s.registration_no,
            s.student_name,
            b.borrow_date,
            b.due_date,
            b.return_date,
            b.status,
            u.full_name AS issued_by
        FROM borrowings b

        INNER JOIN students s
            ON b.student_id = s.student_id

        INNER JOIN users u
            ON b.issued_by = u.user_id

        ORDER BY b.borrowing_id DESC";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <title>Borrowing Records</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 30px;
        }

        .container {
            background: white;
            padding: 25px;
            border-radius: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #f1f5f9;
        }

        .status {
            font-weight: bold;
        }

    </style>

</head>

<body>

<div class="container">

    <h1>Borrowing Records</h1>

    <table>

        <tr>

            <th>Borrowing ID</th>
            <th>Registration No</th>
            <th>Student</th>
            <th>Borrow Date</th>
            <th>Due Date</th>
            <th>Return Date</th>
            <th>Status</th>
            <th>Issued By</th>

        </tr>

        <?php while ($row = $result->fetch_assoc()) { ?>

            <tr>

                <td>
                    <?php echo $row["borrowing_id"]; ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($row["registration_no"]); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($row["student_name"]); ?>
                </td>

                <td>
                    <?php echo $row["borrow_date"]; ?>
                </td>

                <td>
                    <?php echo $row["due_date"]; ?>
                </td>

                <td>
                    <?php
                    echo $row["return_date"]
                        ? $row["return_date"]
                        : "-";
                    ?>
                </td>

                <td class="status">
                    <?php echo $row["status"]; ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($row["issued_by"]); ?>
                </td>

            </tr>

        <?php } ?>

    </table>

    <br>

    <a href="dashboard.php">
        ← Back to Dashboard
    </a>

</div>

</body>

</html>