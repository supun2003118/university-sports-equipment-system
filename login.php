<?php
ini_set("session.use_strict_mode", "1");
ini_set("session.cookie_httponly", "1");
ini_set("session.cookie_samesite", "Lax");

if (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") {
    ini_set("session.cookie_secure", "1");
}

session_start();
require_once "config/csrf.php";

// Include the database connection file
require_once "config/db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!verify_csrf_token()) {
        $message = "Invalid or expired request. Please try again.";
    } else {
        $username = trim($_POST["username"] ?? "");
        $password = $_POST["password"] ?? "";

        $sql = "SELECT * FROM users 
                WHERE username = ? AND status = 'active' 
                LIMIT 1";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $user = $result->fetch_assoc();

            $storedPassword = (string) $user["password_hash"];
            $passwordMatches = password_verify($password, $storedPassword);
            $legacyPasswordMatches = !$passwordMatches && hash_equals($storedPassword, $password);

            if ($passwordMatches || $legacyPasswordMatches) {

                if (!in_array($user["role"], ["admin", "counter_staff"], true)) {
                    $message = "This account does not have an authorized role.";
                } else {
                    if ($legacyPasswordMatches || password_needs_rehash($storedPassword, PASSWORD_DEFAULT)) {
                        $newPasswordHash = password_hash($password, PASSWORD_DEFAULT);
                        $upgradeStatement = $conn->prepare(
                            "UPDATE users SET password_hash = ? WHERE user_id = ?"
                        );

                        if ($upgradeStatement) {
                            $upgradeStatement->bind_param("si", $newPasswordHash, $user["user_id"]);
                            $upgradeStatement->execute();
                            $upgradeStatement->close();
                        }
                    }

                    session_regenerate_id(true);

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
                }

            } else {
                $message = "Invalid password.";
            }

        } else {
            $message = "Invalid username.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Sports Equipment System</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, Helvetica, sans-serif;
        }

        body {
            background: #f4f7fb;
            color: #1f2937;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            width: 100%;
            max-width: 420px;
            padding: 32px 28px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08);
        }

        .brand-header {
            text-align: center;
            margin-bottom: 25px;
        }

        .brand-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            background: #2563eb;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            margin: 0 auto 15px;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
        }

        .brand-header h2 {
            font-size: 20px;
            color: #0f172a;
            margin-bottom: 6px;
        }

        .brand-header p {
            font-size: 13px;
            color: #64748b;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            color: #374151;
            margin-bottom: 8px;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-size: 14px;
            outline: none;
            transition: 0.2s;
        }

        input[type="text"]:focus,
        input[type="password"]:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        .btn-login {
            width: 100%;
            background: #2563eb;
            color: white;
            padding: 12px;
            border-radius: 10px;
            border: none;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.2s ease;
            margin-top: 8px;
        }

        .btn-login:hover {
            background: #1d4ed8;
        }

        .message {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 13px;
            font-weight: 500;
            text-align: center;
        }

        .footer {
            margin-top: 25px;
            text-align: center;
            font-size: 11px;
            color: #94a3b8;
        }
    </style>
</head>

<body>

<div class="login-card">

    <div class="brand-header">
        <div class="brand-icon">🏅</div>
        <h2>Sports Equipment System</h2>
        <p>Please enter your credentials to sign in</p>
    </div>

    <?php if ($message !== "") { ?>
        <div class="message">
            ⚠️ <?php echo htmlspecialchars($message); ?>
        </div>
    <?php } ?>

    <form method="POST">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="username">Username</label>
            <input 
                type="text" 
                id="username" 
                name="username" 
                placeholder="Enter your username" 
                required
            >
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input 
                type="password" 
                id="password" 
                name="password" 
                placeholder="Enter your password" 
                required
            >
        </div>

        <button type="submit" class="btn-login">Sign In</button>
    </form>

    <div class="footer">
        University Sports Equipment Management System
    </div>

</div>

</body>
</html>