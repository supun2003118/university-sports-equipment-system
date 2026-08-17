<?php
session_start();
require_once "../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $category_name = trim($_POST["category_name"]);

    if ($category_name === "") {
        $message = "Please enter a category name.";
    } else {

        $sql = "INSERT INTO categories (category_name) VALUES (?)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $category_name);

        if ($stmt->execute()) {
            header("Location: categories.php");
            exit;
        } else {
            $message = "Category already exists or an error occurred.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Category</title>
</head>

<body>

<h1>Add Category</h1>

<p style="color:red;">
    <?php echo htmlspecialchars($message); ?>
</p>

<form method="POST">

    <label>Category Name</label><br>
    <input type="text" name="category_name" required>
    <br><br>

    <button type="submit">Save Category</button>

</form>

<br>

<a href="categories.php">← Back to Categories</a>

</body>
</html>