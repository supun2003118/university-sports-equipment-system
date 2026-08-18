<?php
session_start();
require_once(__DIR__ . '/../../config/db.php');

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: ../../student/students.php");
    exit;
}

$id = (int) $_GET["id"];

$sql = "DELETE FROM students WHERE student_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);

$stmt->execute();

header("Location: students.php");
exit;
?>