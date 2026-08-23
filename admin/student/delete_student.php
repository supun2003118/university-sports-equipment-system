<?php
session_start();
require_once(__DIR__ . '/../../config/db.php');

// Security check: Only admins can delete students
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

// Check if student ID is set in the URL
if (isset($_GET['id'])) {
    $student_id = intval($_GET['id']);

    // Prepared statement to delete student
    $sql = "DELETE FROM students WHERE student_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $student_id);

    if ($stmt->execute()) {
        // Successful deletion redirect back to student list
        header("Location: students.php?msg=deleted");
        exit;
    } else {
        echo "Error deleting record: " . $conn->error;
    }
} else {
    header("Location: students.php");
    exit;
}
?>