<?php
session_start();

require_once "../config/db.php";

// Session/Role Validation Check
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] !== "counter_staff" && $_SESSION["role"] !== "admin")
) {
    header("Location: ../login.php");
    exit;
}

// ID parameter validation
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: borrowings.php");
    exit;
}

$borrowing_id = (int)$_GET['id'];

$sql = "SELECT 
            b.*, 
            s.registration_no, s.student_name,
            u.full_name AS issued_by_name
        FROM borrowings b
        INNER JOIN students s ON b.student_id = s.student_id
        INNER JOIN users u ON b.issued_by = u.user_id
        WHERE b.borrowing_id = ?";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Query Preparation Failed: " . $conn->error);
}

$stmt->bind_param("i", $borrowing_id);
$stmt->execute();
$result = $stmt->get_result();
$details = $result->fetch_assoc();

if (!$details) {
    echo "<h3 style='color:red; text-align:center; margin-top:50px;'>Borrowing record not found!</h3>";
    echo "<p style='text-align:center;'><a href='borrowings.php'>Back to Borrowings</a></p>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Borrowing Details #<?php echo $borrowing_id; ?></title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f4f7fb; color: #1f2937; }
        .card { background: white; padding: 25px; border-radius: 12px; max-width: 600px; margin: 40px auto; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
        h2 { margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 10px; font-size: 20px; }
        .row { margin-bottom: 12px; font-size: 15px; }
        .btn-back { display: inline-block; padding: 9px 16px; background: #2563eb; color: white; text-decoration: none; border-radius: 8px; margin-top: 15px; font-weight: bold; }
        .btn-back:hover { background: #1d4ed8; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Borrowing Details (#<?php echo htmlspecialchars($details['borrowing_id']); ?>)</h2>
        <div class="row"><strong>Student:</strong> <?php echo htmlspecialchars($details['student_name']); ?> (<?php echo htmlspecialchars($details['registration_no']); ?>)</div>
        <div class="row"><strong>Contact No:</strong> <?php echo htmlspecialchars($details['phone'] ?? 'N/A'); ?></div>
        <div class="row"><strong>Borrow Date:</strong> <?php echo htmlspecialchars($details['borrow_date']); ?></div>
        <div class="row"><strong>Due Date:</strong> <?php echo htmlspecialchars($details['due_date']); ?></div>
        <div class="row"><strong>Status:</strong> <?php echo htmlspecialchars($details['status']); ?></div>
        <div class="row"><strong>Issued By:</strong> <?php echo htmlspecialchars($details['issued_by_name']); ?></div>
        
        <a href="borrowings.php" class="btn-back">⬅ Back to Borrowings</a>
    </div>
</body>
</html>