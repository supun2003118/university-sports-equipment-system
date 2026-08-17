<?php
session_start();
require_once "../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

$sql = "SELECT * FROM categories ORDER BY category_id DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Categories</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 30px;
        }

        .container {
            max-width: 900px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
        }

        .add-btn {
            display: inline-block;
            margin-bottom: 20px;
            padding: 10px 15px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            border-radius: 5px;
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

        a {
            text-decoration: none;
        }

        .edit {
            color: #2563eb;
            margin-right: 10px;
        }

        .delete {
            color: red;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Category Management</h1>

    <a class="add-btn" href="add_category.php">
        + Add Category
    </a>

    <table>
        <tr>
            <th>ID</th>
            <th>Category Name</th>
            <th>Actions</th>
        </tr>

        <?php while ($row = $result->fetch_assoc()) { ?>

            <tr>
                <td>
                    <?php echo $row["category_id"]; ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($row["category_name"]); ?>
                </td>

                <td>
                    <a
                        class="edit"
                        href="edit_category.php?id=<?php echo $row["category_id"]; ?>"
                    >
                        Edit
                    </a>

                    <a
                        class="delete"
                        href="delete_category.php?id=<?php echo $row["category_id"]; ?>"
                        onclick="return confirm('Delete this category?');"
                    >
                        Delete
                    </a>
                </td>
            </tr>

        <?php } ?>

    </table>

    <br>

    <a href="../dashboard.php">← Back to Dashboard</a>

</div>

</body>
</html>