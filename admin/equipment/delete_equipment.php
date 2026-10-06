<?php
session_start();
require_once "../../config/db.php";

if (
    $_SERVER["REQUEST_METHOD"] !== "POST" ||
    !isset($_POST["id"]) ||
    !is_numeric($_POST["id"])
) {
    header("Location: ../equipment/equipment.php");
    exit;
}

$id = (int) $_POST["id"];

$sql = "DELETE FROM equipment WHERE equipment_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);

if (!$stmt->execute()) {
    die("This equipment may already be used in borrowing records.");
}

header("Location: equipment.php");
exit;
?>