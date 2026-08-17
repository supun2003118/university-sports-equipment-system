<?php
session_start();
require_once(__DIR__ . '/../../config/db.php');

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

$sql = "SELECT * FROM students ORDER BY student_id DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Students</title>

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

        h1 {
            margin-bottom: 20px;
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

    <h1>Student Management</h1>

    <a class="add-btn" href="add_student.php">+ Add Student</a>

    <table>

        <tr>
            <th>ID</th>
            <th>Registration No</th>
            <th>Name</th>
            <th>Faculty</th>
            <th>Contact</th>
            <th>Actions</th>
        </tr>

        <?php while ($row = $result->fetch_assoc()) { ?>

            <tr>

                <td><?php echo $row["student_id"]; ?></td>

                <td>
                    <?php echo htmlspecialchars($row["registration_no"]); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($row["student_name"]); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($row["faculty"]); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($row["contact_no"]); ?>
                </td>

                <td>
                    <a class="edit"
                       href="edit_student.php?id=<?php echo $row["student_id"]; ?>">
                       Edit
                    </a>

                    <a class="delete"
                       href="delete_student.php?id=<?php echo $row["student_id"]; ?>"
                       onclick="return confirm('Are you sure you want to delete this student?');">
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