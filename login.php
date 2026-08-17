<?php
session_start();
require_once "config/db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    $sql = "SELECT * FROM users 
            WHERE username = ? AND status = 'active' 
            LIMIT 1";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows === 1) {

        $user = $result->fetch_assoc();

        if ($password === $user["password_hash"]) {

            $_SESSION["user_id"] = $user["user_id"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["role"] = $user["role"];
            $_SESSION["full_name"] = $user["full_name"];

            if ($user["role"] === "admin") {
                header("Location: admin/dashboard.php");
                exit;
            }

            if ($user["role"] === "counter_staff") {
                header("Location: staff/dashboard.php");
                exit;
            }

        } else {
            $message = "Invalid password.";
        }

    } else {
        $message = "Invalid username.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Sports Equipment Login</title>
</head>
<body>

<h2>University Sports Equipment System</h2>

<form method="POST">

    <label>Username:</label><br>
    <input type="text" name="username" required>
    <br><br>

    <label>Password:</label><br>
    <input type="password" name="password" required>
    <br><br>

    <button type="submit">Login</button>

</form>

<p><?php echo htmlspecialchars($message); ?></p>

</body>
</html>