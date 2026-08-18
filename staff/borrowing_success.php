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
    <title>Borrowing Successful</title>
</head>

<body>

<h1>Borrowing Successful ✅</h1>

<p>
    Borrowing ID:
    <strong>
        <?php echo htmlspecialchars($borrowing_id); ?>
    </strong>
</p>

<p>
    The equipment has been successfully issued to the student.
</p>

<a href="find_student.php">
    Borrow Another Equipment
</a>

<br><br>

<a href="borrowings.php">
    View Borrowing Records
</a>

<br><br>

<a href="dashboard.php">
    Back to Dashboard
</a>

</body>

</html>