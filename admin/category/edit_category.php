<?php
session_start();
require_once "../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: ../categories.php");
    exit;
}

$id = (int) $_GET["id"];
$message = "";

$sql = "SELECT * FROM categories WHERE category_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    header("Location: categories.php");
    exit;
}

$category = $result->fetch_assoc();

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $category_name = trim($_POST["category_name"]);

    if ($category_name === "") {
        $message = "Please enter a category name.";
    } else {

        $sql = "UPDATE categories
                SET category_name = ?
                WHERE category_id = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $category_name, $id);

        if ($stmt->execute()) {
            header("Location: categories.php");
            exit;
        } else {
            $message = "Could not update category.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Category</title>
</head>

<body>

<h1>Edit Category</h1>

<p style="color:red;">
    <?php echo htmlspecialchars($message); ?>
</p>

<form method="POST">

    <label>Category Name</label><br>

    <input
        type="text"
        name="category_name"
        value="<?php echo htmlspecialchars($category["category_name"]); ?>"
        required
    >

    <br><br>

    <button type="submit">Update Category</button>

</form>

<br>

<a href="categories.php">← Back to Categories</a>

</body>
</html>