<?php
session_start();
require_once(__DIR__ . '/../../config/db.php');

if (
    !isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "counter_staff"
) {
    header("Location: ../../login.php");
    exit;
}

$student = null;
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $registration_no = trim($_POST["registration_no"]);

    if ($registration_no === "") {
        $message = "Please enter a registration number.";
    } else {

        $sql = "SELECT
                    student_id,
                    registration_no,
                    student_name,
                    faculty,
                    contact_no
                FROM students
                WHERE registration_no = ?
                LIMIT 1";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $registration_no);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $student = $result->fetch_assoc();
        } else {
            $message = "Student not found.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Find Student</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 30px;
        }

        .container {
            max-width: 700px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
        }

        input {
            width: 100%;
            padding: 10px;
            margin-top: 8px;
            margin-bottom: 15px;
        }

        button {
            padding: 10px 18px;
            border: none;
            cursor: pointer;
        }

        .message {
            color: red;
            margin: 15px 0;
        }

        .student-card {
            margin-top: 25px;
            padding: 20px;
            background: #f1f5f9;
            border-radius: 8px;
        }

        .borrow-btn {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 15px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Find Student</h1>

    <form method="POST">

        <label>Registration Number</label>

        <input
            type="text"
            name="registration_no"
            placeholder="Enter registration number"
            required
        >

        <button type="submit">
            Search Student
        </button>

    </form>

    <?php if ($message !== "") { ?>

        <p class="message">
            <?php echo htmlspecialchars($message); ?>
        </p>

    <?php } ?>

    <?php if ($student) { ?>

        <div class="student-card">

            <h2>
                <?php echo htmlspecialchars($student["student_name"]); ?>
            </h2>

            <p>
                <strong>Student ID:</strong>
                <?php echo $student["student_id"]; ?>
            </p>

            <p>
                <strong>Registration No:</strong>
                <?php echo htmlspecialchars($student["registration_no"]); ?>
            </p>

            <p>
                <strong>Faculty:</strong>
                <?php echo htmlspecialchars($student["faculty"]); ?>
            </p>

            <p>
                <strong>Contact:</strong>
                <?php echo htmlspecialchars($student["contact_no"]); ?>
            </p>

            <a
                class="borrow-btn"
                href="../../staff/create_borrowing.php?student_id=<?php echo $student["student_id"]; ?>"
            >
                Borrow Equipment
            </a>

        </div>

    <?php } ?>

    <br>

    <a href="../../admin/dashboard.php">← Back to Dashboard</a>

</div>

</body>
</html>