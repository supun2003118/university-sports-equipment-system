<?php
session_start();
require_once "../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: ../../category/categories.php");
    exit;
}

$id = (int) $_GET["id"];

$sql = "DELETE FROM categories WHERE category_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);

if (!$stmt->execute()) {
    die("This category may already be linked to equipment.");
}

header("Location: categories.php");
exit;
?>