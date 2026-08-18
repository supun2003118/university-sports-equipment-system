<?php
session_start();

if (
    !isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "counter_staff"
) {
    header("Location: ../login.php");
    exit;
}

$borrowing_id = $_GET["id"] ?? "";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Return Successful</title>
</head>

<body>

<h1>Return Process Completed ✅</h1>

<p>
    Borrowing ID:
    <strong>
        <?php echo htmlspecialchars($borrowing_id); ?>
    </strong>
</p>

<p>
    Equipment return information has been updated successfully.
</p>

<a href="return_equipment.php">
    Process Another Return
</a>

<br><br>

<a href="lost_items.php">
    View Lost Items
</a>

<br><br>

<a href="dashboard.php">
    Back to Dashboard
</a>

</body>

</html>