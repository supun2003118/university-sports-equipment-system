<?php
session_start();
require_once "../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

$message = "";

/* Load categories */
$categories = $conn->query(
    "SELECT * FROM categories ORDER BY category_name ASC"
);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $equipment_name = trim($_POST["equipment_name"]);
    $category_id = (int) $_POST["category_id"];
    $total_quantity = (int) $_POST["total_quantity"];
    $condition_status = trim($_POST["condition_status"]);
    $status = $_POST["status"];

    if (
        $equipment_name === "" ||
        $category_id <= 0 ||
        $total_quantity < 0
    ) {
        $message = "Please enter valid equipment details.";
    } else {

        $available_quantity = $total_quantity;

        $sql = "INSERT INTO equipment
                (
                    category_id,
                    equipment_name,
                    total_quantity,
                    available_quantity,
                    condition_status,
                    status
                )
                VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param(
            "isiiss",
            $category_id,
            $equipment_name,
            $total_quantity,
            $available_quantity,
            $condition_status,
            $status
        );

        if ($stmt->execute()) {
            header("Location: equipment.php");
            exit;
        } else {
            $message = "Could not add equipment.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Equipment</title>
</head>

<body>

<h1>Add Equipment</h1>

<p style="color:red;">
    <?php echo htmlspecialchars($message); ?>
</p>

<form method="POST">

    <label>Equipment Name</label><br>
    <input type="text" name="equipment_name" required>
    <br><br>

    <label>Category</label><br>

    <select name="category_id" required>

        <option value="">-- Select Category --</option>

        <?php while ($category = $categories->fetch_assoc()) { ?>

            <option value="<?php echo $category["category_id"]; ?>">
                <?php echo htmlspecialchars($category["category_name"]); ?>
            </option>

        <?php } ?>

    </select>

    <br><br>

    <label>Total Quantity</label><br>
    <input type="number" name="total_quantity" min="0" required>
    <br><br>

    <label>Condition</label><br>

    <select name="condition_status">

        <option value="Good">Good</option>
        <option value="Fair">Fair</option>
        <option value="Poor">Poor</option>

    </select>

    <br><br>

    <label>Status</label><br>

    <select name="status">

        <option value="Available">Available</option>
        <option value="Unavailable">Unavailable</option>

    </select>

    <br><br>

    <button type="submit">Save Equipment</button>

</form>

<br>

<a href="equipment.php">← Back to Equipment</a>

</body>
</html>