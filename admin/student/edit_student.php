<?php
session_start();
require_once(__DIR__ . '/../../config/db.php');

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: ../../student/students.php");
    exit;
}

$id = (int) $_GET["id"];
$message = "";

/* Get current student */
$sql = "SELECT * FROM students WHERE student_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    header("Location: students.php");
    exit;
}

$student = $result->fetch_assoc();

/* Update student */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $registration_no = trim($_POST["registration_no"]);
    $student_name = trim($_POST["student_name"]);
    $faculty = trim($_POST["faculty"]);
    $contact_no = trim($_POST["contact_no"]);

    if ($registration_no === "" || $student_name === "" || $faculty === "") {
        $message = "Please fill all required fields.";
    } else {

        $sql = "UPDATE students
                SET registration_no = ?,
                    student_name = ?,
                    faculty = ?,
                    contact_no = ?
                WHERE student_id = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ssssi",
            $registration_no,
            $student_name,
            $faculty,
            $contact_no,
            $id
        );

        if ($stmt->execute()) {
            header("Location: students.php");
            exit;
        } else {
            $message = "Could not update student.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Student</title>
</head>

<body>

<h1>Edit Student</h1>

<p style="color:red;">
    <?php echo htmlspecialchars($message); ?>
</p>

<form method="POST">

    <label>Registration Number</label><br>
    <input
        type="text"
        name="registration_no"
        value="<?php echo htmlspecialchars($student["registration_no"]); ?>"
        required
    >
    <br><br>

    <label>Student Name</label><br>
    <input
        type="text"
        name="student_name"
        value="<?php echo htmlspecialchars($student["student_name"]); ?>"
        required
    >
    <br><br>

    <label>Faculty</label><br>
    <input
        type="text"
        name="faculty"
        value="<?php echo htmlspecialchars($student["faculty"]); ?>"
        required
    >
    <br><br>

    <label>Contact Number</label><br>
    <input
        type="text"
        name="contact_no"
        value="<?php echo htmlspecialchars($student["contact_no"]); ?>"
    >
    <br><br>

    <button type="submit">Update Student</button>

</form>

<br>

<a href="students.php">← Back to Students</a>

</body>
</html>