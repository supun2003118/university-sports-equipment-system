<?php
session_start();
require_once "../config/db.php";

if (
    !isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "counter_staff"
) {
    header("Location: ../login.php");
    exit;
}

if (!isset($_GET["student_id"]) || !is_numeric($_GET["student_id"])) {
    header("Location: find_student.php");
    exit;
}

$student_id = (int) $_GET["student_id"];
$message = "";

/* Get student */
$sql = "SELECT * FROM students WHERE student_id = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();

$student_result = $stmt->get_result();

if ($student_result->num_rows !== 1) {
    header("Location: find_student.php");
    exit;
}

$student = $student_result->fetch_assoc();

/* Get available equipment */
$equipment_sql = "SELECT
                    equipment_id,
                    equipment_name,
                    available_quantity,
                    condition_status
                  FROM equipment
                  WHERE available_quantity > 0
                  AND status = 'Available'
                  ORDER BY equipment_name ASC";

$equipment_result = $conn->query($equipment_sql);

/* Borrow */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $equipment_id = (int) $_POST["equipment_id"];
    $quantity = (int) $_POST["quantity"];
    $due_date = $_POST["due_date"];
    $condition_borrowed = trim($_POST["condition_borrowed"]);

    if (
        $equipment_id <= 0 ||
        $quantity <= 0 ||
        $due_date === "" ||
        $condition_borrowed === ""
    ) {
        $message = "Please fill all required fields.";
    } else {

        /* Get selected equipment */
        $sql = "SELECT *
                FROM equipment
                WHERE equipment_id = ?
                AND available_quantity > 0
                AND status = 'Available'
                LIMIT 1";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $equipment_id);
        $stmt->execute();

        $equipment_result = $stmt->get_result();

        if ($equipment_result->num_rows !== 1) {

            $message = "Selected equipment is not available.";

        } else {

            $equipment = $equipment_result->fetch_assoc();

            if ($quantity > $equipment["available_quantity"]) {

                $message = "Requested quantity is greater than available quantity.";

            } else {

                /*
                 * Transaction starts here.
                 * Both borrowing and inventory update must succeed.
                 */
                $conn->begin_transaction();

                try {

                    /* Insert borrowing */
                    $sql = "INSERT INTO borrowings
                            (
                                student_id,
                                issued_by,
                                borrow_date,
                                due_date,
                                status
                            )
                            VALUES (?, ?, NOW(), ?, 'Active')";

                    $stmt = $conn->prepare($sql);

                    $stmt->bind_param(
                        "iis",
                        $student_id,
                        $_SESSION["user_id"],
                        $due_date
                    );

                    $stmt->execute();

                    $borrowing_id = $conn->insert_id;

                    /* Insert borrowing detail */
                    $sql = "INSERT INTO borrowing_details
                            (
                                borrowing_id,
                                equipment_id,
                                quantity_borrowed,
                                quantity_returned,
                                item_status,
                                condition_borrowed
                            )
                            VALUES (?, ?, ?, 0, 'Borrowed', ?)";

                    $stmt = $conn->prepare($sql);

                    $stmt->bind_param(
                        "iiis",
                        $borrowing_id,
                        $equipment_id,
                        $quantity,
                        $condition_borrowed
                    );

                    $stmt->execute();

                    /* Reduce available quantity */
                    $sql = "UPDATE equipment
                            SET available_quantity =
                                available_quantity - ?
                            WHERE equipment_id = ?";

                    $stmt = $conn->prepare($sql);

                    $stmt->bind_param(
                        "ii",
                        $quantity,
                        $equipment_id
                    );

                    $stmt->execute();

                    $conn->commit();

                    header(
                        "Location: borrowing_success.php?id="
                        . $borrowing_id
                    );
                    exit;

                } catch (Exception $e) {

                    $conn->rollback();

                    $message = "Borrowing could not be completed.";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <title>Borrow Equipment</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 30px;
        }

        .container {
            max-width: 800px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
        }

        .student-box {
            background: #f1f5f9;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
        }

        input,
        select {
            width: 100%;
            padding: 10px;
            margin-top: 7px;
            margin-bottom: 18px;
        }

        button {
            background: #2563eb;
            color: white;
            border: none;
            padding: 12px 20px;
            cursor: pointer;
            border-radius: 5px;
        }

        .message {
            color: red;
            margin-bottom: 15px;
        }

    </style>

</head>

<body>

<div class="container">

    <h1>Borrow Sports Equipment</h1>

    <div class="student-box">

        <h2>Student Details</h2>

        <p>
            <strong>Student ID:</strong>
            <?php echo $student["student_id"]; ?>
        </p>

        <p>
            <strong>Registration No:</strong>
            <?php echo htmlspecialchars($student["registration_no"]); ?>
        </p>

        <p>
            <strong>Name:</strong>
            <?php echo htmlspecialchars($student["student_name"]); ?>
        </p>

        <p>
            <strong>Faculty:</strong>
            <?php echo htmlspecialchars($student["faculty"]); ?>
        </p>

    </div>

    <?php if ($message !== "") { ?>

        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php } ?>

    <form method="POST">

        <label>Equipment</label>

        <select name="equipment_id" required>

            <option value="">
                -- Select Equipment --
            </option>

            <?php while ($equipment = $equipment_result->fetch_assoc()) { ?>

                <option
                    value="<?php echo $equipment["equipment_id"]; ?>"
                >
                    <?php
                    echo htmlspecialchars(
                        $equipment["equipment_name"]
                    );
                    ?>
                    -
                    Available:
                    <?php echo $equipment["available_quantity"]; ?>
                </option>

            <?php } ?>

        </select>

        <label>Quantity</label>

        <input
            type="number"
            name="quantity"
            min="1"
            required
        >

        <label>Due Date</label>

        <input
            type="date"
            name="due_date"
            required
        >

        <label>Condition When Borrowed</label>

        <select name="condition_borrowed" required>

            <option value="">-- Select Condition --</option>
            <option value="Good">Good</option>
            <option value="Fair">Fair</option>
            <option value="Poor">Poor</option>

        </select>

        <button type="submit">
            Confirm Borrowing
        </button>

    </form>

    <br>

    <a href="find_student.php">
        ← Back to Student Search
    </a>

</div>

</body>

</html>