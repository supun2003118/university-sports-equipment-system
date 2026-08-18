<?php
session_start();
require_once(__DIR__ . '/../../config/db.php');

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] !== "admin" && $_SESSION["role"] !== "counter_staff")) {
    header("Location: ../../login.php");
    exit;
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $registration_no = trim($_POST["registration_no"]);
    $student_name = trim($_POST["student_name"]);
    $faculty = trim($_POST["faculty"]);
    $contact_no = trim($_POST["contact_no"]);

    if ($registration_no === "" || $student_name === "" || $faculty === "") {
        $message = "Please fill all required fields.";
    } else {

        $sql = "INSERT INTO students
                (registration_no, student_name, faculty, contact_no)
                VALUES (?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ssss",
            $registration_no,
            $student_name,
            $faculty,
            $contact_no
        );

        if ($stmt->execute()) {
            header("Location: students.php");
            exit;
        } else {
            $message = "Registration number already exists or an error occurred.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Student</title>
</head>

<body>

<h1>Add Student</h1>

<p style="color:red;">
    <?php echo htmlspecialchars($message); ?>
</p>

<form method="POST">

    <label>Registration Number</label><br>
    <input type="text" name="registration_no" required>
    <br><br>

    <label>Student Name</label><br>
    <input type="text" name="student_name" required>
    <br><br>

    <label>Faculty</label><br>
    <input type="text" name="faculty" required>
    <br><br>

    <label>Contact Number</label><br>
    <input type="text" name="contact_no">
    <br><br>

    <button type="submit">Save Student</button>

</form>

<br>

<a href="students.php">← Back to Students</a>

</body>
</html>