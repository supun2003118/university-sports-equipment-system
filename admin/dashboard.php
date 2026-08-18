<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f6f9;
        }

        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 240px;
            height: 100vh;
            background: #090c2d;
            padding: 25px 15px;
        }

        .sidebar h2 {
            color: white;
            text-align: center;
            margin-bottom: 30px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 14px;
            margin-bottom: 8px;
            border-radius: 6px;
        }

        .sidebar a:hover {
            background: #374151;
        }

        .main {
            margin-left: 240px;
            padding: 30px;
        }

        .topbar {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .topbar h1 {
            margin-bottom: 8px;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .card h3 {
            color: #555;
            margin-bottom: 10px;
        }

        .card p {
            font-size: 30px;
            font-weight: bold;
        }

        .section {
            margin-top: 30px;
            background: white;
            padding: 25px;
            border-radius: 10px;
        }

        @media (max-width: 900px) {
            .cards {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>

<body>

<div class="sidebar">

    <h2>Sports System</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="../admin/student/students.php">Students</a>
    <a href="../admin/equipment/equipment.php">Equipment</a>
    <a href="../admin/category/categories.php">Categories</a>
    <a href="/staff/borrowings.php">Borrowings</a>
    <a href="#">Lost Items</a>
    <a href="#">Reports</a>
    <a href="../logout.php">Logout</a>
    
</div>

<div class="main">

    <div class="topbar">

        <h1>Admin Dashboard</h1>

        <p>
            Welcome,
            <?php echo htmlspecialchars($_SESSION["full_name"]); ?>
        </p>

    </div>

    <div class="cards">

        <div class="card">
            <h3>Total Students</h3>
            <p>0</p>
        </div>

        <div class="card">
            <h3>Total Equipment</h3>
            <p>0</p>
        </div>

        <div class="card">
            <h3>Currently Borrowed</h3>
            <p>0</p>
        </div>

        <div class="card">
            <h3>Lost Items</h3>
            <p>0</p>
        </div>

    </div>

    <div class="section">

        <h2>System Overview</h2>

        <br>

        <p>
            Use the menu on the left to manage students,
            sports equipment, borrowing records and lost items.
        </p>

    </div>

</div>

</body>
</html>