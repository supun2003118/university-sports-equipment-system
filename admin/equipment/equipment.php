<?php
session_start();
require_once "../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

$sql = "SELECT 
            e.*,
            c.category_name
        FROM equipment e
        INNER JOIN categories c
            ON e.category_id = c.category_id
        ORDER BY e.equipment_id DESC";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Equipment</title>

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

        .add-btn {
            display: inline-block;
            padding: 10px 15px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #f1f5f9;
        }

        .edit {
            color: #2563eb;
            text-decoration: none;
            margin-right: 10px;
        }

        .delete {
            color: red;
            text-decoration: none;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Equipment Management</h1>

    <a class="add-btn" href="add_equipment.php">
        + Add Equipment
    </a>

    <table>

        <tr>
            <th>ID</th>
            <th>Equipment</th>
            <th>Category</th>
            <th>Total Qty</th>
            <th>Available Qty</th>
            <th>Condition</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>

        <?php while ($row = $result->fetch_assoc()) { ?>

            <tr>

                <td>
                    <?php echo $row["equipment_id"]; ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($row["equipment_name"]); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($row["category_name"]); ?>
                </td>

                <td>
                    <?php echo $row["total_quantity"]; ?>
                </td>

                <td>
                    <?php echo $row["available_quantity"]; ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($row["condition_status"]); ?>
                </td>

                <td>
                    <?php echo $row["status"]; ?>
                </td>

                <td>
                    <a class="edit"
                       href="edit_equipment.php?id=<?php echo $row["equipment_id"]; ?>">
                       Edit
                    </a>

                    <a class="delete"
                       href="delete_equipment.php?id=<?php echo $row["equipment_id"]; ?>"
                       onclick="return confirm('Delete this equipment?');">
                       Delete
                    </a>
                </td>

            </tr>

        <?php } ?>

    </table>

    <br>

    <a href=" ../../admin/dashboard.php">← Back to Dashboard</a>

</div>

</body>
</html>