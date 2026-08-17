<?php
session_start();
require_once "../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: ../equipment.php");
    exit;
}

$id = (int) $_GET["id"];
$message = "";

/* Load categories */
$categories = $conn->query(
    "SELECT * FROM categories ORDER BY category_name ASC"
);

/* Get equipment */
$sql = "SELECT * FROM equipment WHERE equipment_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    header("Location: equipment.php");
    exit;
}

$equipment = $result->fetch_assoc();

/* Update */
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

        /*
         * Keep the currently borrowed quantity.
         * borrowed = old total - old available
         */
        $borrowed_quantity =
            $equipment["total_quantity"]
            - $equipment["available_quantity"];

        if ($total_quantity < $borrowed_quantity) {

            $message =
                "Total quantity cannot be less than currently borrowed quantity.";

        } else {

            $available_quantity =
                $total_quantity - $borrowed_quantity;

            $sql = "UPDATE equipment
                    SET category_id = ?,
                        equipment_name = ?,
                        total_quantity = ?,
                        available_quantity = ?,
                        condition_status = ?,
                        status = ?
                    WHERE equipment_id = ?";

            $stmt = $conn->prepare($sql);

            $stmt->bind_param(
                "isiissi",
                $category_id,
                $equipment_name,
                $total_quantity,
                $available_quantity,
                $condition_status,
                $status,
                $id
            );

            if ($stmt->execute()) {
                header("Location: equipment.php");
                exit;
            } else {
                $message = "Could not update equipment.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Equipment</title>
</head>

<body>

<h1>Edit Equipment</h1>

<p style="color:red;">
    <?php echo htmlspecialchars($message); ?>
</p>

<form method="POST">

    <label>Equipment Name</label><br>

    <input
        type="text"
        name="equipment_name"
        value="<?php echo htmlspecialchars($equipment["equipment_name"]); ?>"
        required
    >

    <br><br>

    <label>Category</label><br>

    <select name="category_id" required>

        <?php while ($category = $categories->fetch_assoc()) { ?>

            <option
                value="<?php echo $category["category_id"]; ?>"
                <?php
                if (
                    $category["category_id"]
                    == $equipment["category_id"]
                ) {
                    echo "selected";
                }
                ?>
            >
                <?php echo htmlspecialchars($category["category_name"]); ?>
            </option>

        <?php } ?>

    </select>

    <br><br>

    <label>Total Quantity</label><br>

    <input
        type="number"
        name="total_quantity"
        min="0"
        value="<?php echo $equipment["total_quantity"]; ?>"
        required
    >

    <br><br>

    <label>Condition</label><br>

    <select name="condition_status">

        <option
            value="Good"
            <?php
            echo $equipment["condition_status"] === "Good"
                ? "selected"
                : "";
            ?>
        >
            Good
        </option>

        <option
            value="Fair"
            <?php
            echo $equipment["condition_status"] === "Fair"
                ? "selected"
                : "";
            ?>
        >
            Fair
        </option>

        <option
            value="Poor"
            <?php
            echo $equipment["condition_status"] === "Poor"
                ? "selected"
                : "";
            ?>
        >
            Poor
        </option>

    </select>

    <br><br>

    <label>Status</label><br>

    <select name="status">

        <option
            value="Available"
            <?php
            echo $equipment["status"] === "Available"
                ? "selected"
                : "";
            ?>
        >
            Available
        </option>

        <option
            value="Unavailable"
            <?php
            echo $equipment["status"] === "Unavailable"
                ? "selected"
                : "";
            ?>
        >
            Unavailable
        </option>

    </select>

    <br><br>

    <button type="submit">Update Equipment</button>

</form>

<br>

<a href="equipment.php">← Back to Equipment</a>

</body>
</html>