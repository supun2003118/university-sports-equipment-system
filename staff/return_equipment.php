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

$borrowing = null;
$details = [];
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["search"])) {

    $registration_no = trim($_POST["registration_no"]);

    if ($registration_no === "") {

        $message = "Please enter a registration number.";

    } else {

        $sql = "SELECT
                    b.borrowing_id,
                    b.borrow_date,
                    b.due_date,
                    b.status,
                    s.student_id,
                    s.registration_no,
                    s.student_name,
                    s.faculty
                FROM borrowings b
                INNER JOIN students s
                    ON b.student_id = s.student_id
                WHERE s.registration_no = ?
                AND b.status IN ('Active', 'Partially_Returned')
                ORDER BY b.borrowing_id DESC
                LIMIT 1";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $registration_no);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $borrowing = $result->fetch_assoc();

            $sql = "SELECT
                        bd.borrowing_detail_id,
                        bd.quantity_borrowed,
                        bd.quantity_returned,
                        bd.item_status,
                        bd.condition_borrowed,
                        e.equipment_name
                    FROM borrowing_details bd
                    INNER JOIN equipment e
                        ON bd.equipment_id = e.equipment_id
                    WHERE bd.borrowing_id = ?";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $borrowing["borrowing_id"]);
            $stmt->execute();

            $details_result = $stmt->get_result();

            while ($row = $details_result->fetch_assoc()) {
                $details[] = $row;
            }

        } else {

            $message = "No active borrowing found for this student.";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <title>Return Equipment</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 30px;
        }

        .container {
            max-width: 1000px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
        }

        input,
        select {
            width: 100%;
            padding: 10px;
            margin-top: 7px;
            margin-bottom: 18px;
        }

        button {
            padding: 11px 18px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
        }

        th,
        td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #f1f5f9;
        }

        .message {
            color: red;
            margin-top: 15px;
        }

        .student-box {
            background: #f1f5f9;
            padding: 20px;
            border-radius: 8px;
            margin-top: 25px;
        }

    </style>

</head>

<body>

<div class="container">

    <h1>Return Equipment</h1>

    <form method="POST">

        <label>Student Registration Number</label>

        <input
            type="text"
            name="registration_no"
            placeholder="Enter registration number"
            required
        >

        <button type="submit" name="search">
            Search Active Borrowing
        </button>

    </form>

    <?php if ($message !== "") { ?>

        <p class="message">
            <?php echo htmlspecialchars($message); ?>
        </p>

    <?php } ?>

    <?php if ($borrowing) { ?>

        <div class="student-box">

            <h2>Student Details</h2>

            <p>
                <strong>Student:</strong>
                <?php
                echo htmlspecialchars(
                    $borrowing["student_name"]
                );
                ?>
            </p>

            <p>
                <strong>Registration No:</strong>
                <?php
                echo htmlspecialchars(
                    $borrowing["registration_no"]
                );
                ?>
            </p>

            <p>
                <strong>Borrowing ID:</strong>
                <?php echo $borrowing["borrowing_id"]; ?>
            </p>

            <p>
                <strong>Borrow Date:</strong>
                <?php echo $borrowing["borrow_date"]; ?>
            </p>

            <p>
                <strong>Due Date:</strong>
                <?php echo $borrowing["due_date"]; ?>
            </p>

        </div>

        <form method="POST" action="process_return.php">

            <input
                type="hidden"
                name="borrowing_id"
                value="<?php echo $borrowing["borrowing_id"]; ?>"
            >

            <table>

                <tr>
                    <th>Equipment</th>
                    <th>Borrowed</th>
                    <th>Already Returned</th>
                    <th>Return Qty</th>
                    <th>Result</th>
                    <th>Condition</th>
                </tr>

                <?php foreach ($details as $item) { ?>

                    <?php
                    $remaining =
                        $item["quantity_borrowed"]
                        - $item["quantity_returned"];
                    ?>

                    <?php if ($remaining > 0) { ?>

                        <tr>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    $item["equipment_name"]
                                );
                                ?>
                            </td>

                            <td>
                                <?php
                                echo $item["quantity_borrowed"];
                                ?>
                            </td>

                            <td>
                                <?php
                                echo $item["quantity_returned"];
                                ?>
                            </td>

                            <td>

                                <input
                                    type="number"
                                    name="return_qty[<?php echo $item["borrowing_detail_id"]; ?>]"
                                    min="0"
                                    max="<?php echo $remaining; ?>"
                                    value="<?php echo $remaining; ?>"
                                >

                            </td>

                            <td>

                                <select
                                    name="item_status[<?php echo $item["borrowing_detail_id"]; ?>]"
                                >

                                    <option value="Returned">
                                        Returned
                                    </option>

                                    <option value="Lost">
                                        Lost
                                    </option>

                                    <option value="Damaged">
                                        Damaged
                                    </option>

                                </select>

                            </td>

                            <td>

                                <select
                                    name="condition_returned[<?php echo $item["borrowing_detail_id"]; ?>]"
                                >

                                    <option value="Good">
                                        Good
                                    </option>

                                    <option value="Fair">
                                        Fair
                                    </option>

                                    <option value="Poor">
                                        Poor
                                    </option>

                                    <option value="Lost">
                                        Lost
                                    </option>

                                    <option value="Damaged">
                                        Damaged
                                    </option>

                                </select>

                            </td>

                        </tr>

                    <?php } ?>

                <?php } ?>

            </table>

            <br>

            <label>Lost/Damaged Description</label>

            <input
                type="text"
                name="description"
                placeholder="Optional description"
            >

            <button type="submit">
                Complete Return
            </button>

        </form>

    <?php } ?>

    <br><br>

    <a href="dashboard.php">
        ← Back to Dashboard
    </a>

</div>

</body>

</html>