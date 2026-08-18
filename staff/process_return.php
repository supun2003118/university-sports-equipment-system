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

if (
    !isset($_POST["borrowing_id"]) ||
    !is_numeric($_POST["borrowing_id"])
) {
    header("Location: return_equipment.php");
    exit;
}

$borrowing_id = (int) $_POST["borrowing_id"];

$return_qty = $_POST["return_qty"] ?? [];
$item_status = $_POST["item_status"] ?? [];
$condition_returned = $_POST["condition_returned"] ?? [];
$description = trim($_POST["description"] ?? "");

$conn->begin_transaction();

try {

    $all_returned = true;

    foreach ($return_qty as $detail_id => $qty) {

        $detail_id = (int) $detail_id;
        $qty = (int) $qty;

        if ($qty < 0) {
            throw new Exception("Invalid return quantity.");
        }

        $status = $item_status[$detail_id] ?? "Returned";

        $condition =
            $condition_returned[$detail_id]
            ?? "Good";

        /* Get current detail */
        $sql = "SELECT
                    bd.borrowing_detail_id,
                    bd.borrowing_id,
                    bd.equipment_id,
                    bd.quantity_borrowed,
                    bd.quantity_returned,
                    e.equipment_name
                FROM borrowing_details bd
                INNER JOIN equipment e
                    ON bd.equipment_id = e.equipment_id
                WHERE bd.borrowing_detail_id = ?
                AND bd.borrowing_id = ?
                LIMIT 1";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ii",
            $detail_id,
            $borrowing_id
        );
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows !== 1) {
            throw new Exception("Invalid borrowing detail.");
        }

        $detail = $result->fetch_assoc();

        $remaining =
            $detail["quantity_borrowed"]
            - $detail["quantity_returned"];

        if ($qty > $remaining) {
            throw new Exception(
                "Returned quantity is greater than remaining quantity."
            );
        }

        /*
         * Update returned quantity.
         */
        $new_returned =
            $detail["quantity_returned"] + $qty;

        /*
         * Update item status.
         */
        if ($new_returned >= $detail["quantity_borrowed"]) {

            $new_status = $status;

        } else {

            $new_status = "Borrowed";
            $all_returned = false;
        }

        $sql = "UPDATE borrowing_details
                SET quantity_returned = ?,
                    item_status = ?,
                    condition_returned = ?
                WHERE borrowing_detail_id = ?";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param(
            "issi",
            $new_returned,
            $new_status,
            $condition,
            $detail_id
        );

        $stmt->execute();

        /*
         * Returned items go back to available quantity.
         * Lost and damaged items do not.
         */
        if ($status === "Returned" && $qty > 0) {

            $sql = "UPDATE equipment
                    SET available_quantity =
                        available_quantity + ?
                    WHERE equipment_id = ?";

            $stmt = $conn->prepare($sql);

            $stmt->bind_param(
                "ii",
                $qty,
                $detail["equipment_id"]
            );

            $stmt->execute();
        }

        /*
         * Lost record
         */
        if ($status === "Lost" && $qty > 0) {

            $sql = "INSERT INTO loss_records
                    (
                        borrowing_detail_id,
                        lost_quantity,
                        reported_date,
                        description,
                        status
                    )
                    VALUES (?, ?, NOW(), ?, 'Pending')";

            $stmt = $conn->prepare($sql);

            $stmt->bind_param(
                "iis",
                $detail_id,
                $qty,
                $description
            );

            $stmt->execute();
        }

        if ($new_returned < $detail["quantity_borrowed"]) {
            $all_returned = false;
        }
    }

    /*
     * Check if all borrowing details are completed.
     */
    $sql = "SELECT
                SUM(quantity_borrowed) AS total_borrowed,
                SUM(quantity_returned) AS total_returned
            FROM borrowing_details
            WHERE borrowing_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $borrowing_id);
    $stmt->execute();

    $result = $stmt->get_result();
    $summary = $result->fetch_assoc();

    if (
        $summary["total_borrowed"]
        == $summary["total_returned"]
    ) {

        $borrowing_status = "Returned";

    } else {

        $borrowing_status = "Partially_Returned";
    }

    /*
     * Update main borrowing.
     */
    $return_date = date("Y-m-d H:i:s");

    $sql = "UPDATE borrowings
            SET return_date = ?,
                status = ?
            WHERE borrowing_id = ?";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "ssi",
        $return_date,
        $borrowing_status,
        $borrowing_id
    );

    $stmt->execute();

    $conn->commit();

    header(
        "Location: return_success.php?id="
        . $borrowing_id
    );
    exit;

} catch (Exception $e) {

    $conn->rollback();

    die(
        "Return process failed: "
        . htmlspecialchars($e->getMessage())
    );
}
?>