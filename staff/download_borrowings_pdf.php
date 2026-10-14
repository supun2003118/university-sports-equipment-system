<?php
session_start();

if (
    !isset($_SESSION["user_id"]) ||
    !in_array($_SESSION["role"] ?? null, ["counter_staff", "admin"], true)
) {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";
require_once __DIR__ . "/../includes/borrowing_records.php";

$autoloadPath = dirname(__DIR__) . "/vendor/autoload.php";
if (!is_file($autoloadPath)) {
    http_response_code(500);
    exit("PDF export is not configured. Install the project dependency with Composer.");
}
require_once $autoloadPath;

$result = getBorrowingRecords($conn);
if (!$result) {
    http_response_code(500);
    exit("Unable to retrieve borrowing records for the PDF report.");
}

$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
};

$tableRows = "";
if ($result->num_rows === 0) {
    $tableRows = '<tr><td class="empty" colspan="8">No borrowing records found.</td></tr>';
} else {
    while ($row = $result->fetch_assoc()) {
        $returnDate = $row["return_date"] === null || $row["return_date"] === ""
            ? "-"
            : $row["return_date"];

        $tableRows .= "<tr>"
            . "<td>" . $escape($row["borrowing_id"]) . "</td>"
            . "<td>" . $escape($row["registration_no"]) . "</td>"
            . "<td>" . $escape($row["student_name"]) . "</td>"
            . "<td>" . $escape($row["borrow_date"]) . "</td>"
            . "<td>" . $escape($row["due_date"]) . "</td>"
            . "<td>" . $escape($returnDate) . "</td>"
            . "<td>" . $escape($row["status"]) . "</td>"
            . "<td>" . $escape($row["issued_by"]) . "</td>"
            . "</tr>";
    }
}

$generatedAt = date("F j, Y g:i A");
$recordCount = $result->num_rows;
$html = '<html><head><style>
    body { font-family: sans-serif; color: #243447; font-size: 9pt; }
    h1 { margin: 0 0 5px; color: #17324d; font-size: 18pt; }
    .meta { margin-bottom: 15px; color: #526579; font-size: 9pt; }
    table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    th { background: #17324d; color: #fff; font-weight: bold; text-align: left; }
    th, td { border: 1px solid #cbd5df; padding: 7px 6px; vertical-align: top; word-wrap: break-word; }
    tr:nth-child(even) td { background: #f2f6f9; }
    .empty { text-align: center; color: #64748b; padding: 18px; }
</style></head><body>
    <h1>Student Borrowing List</h1>
    <div class="meta">Generated: ' . $escape($generatedAt) . ' &nbsp; | &nbsp; Records: ' . $recordCount . '</div>
    <table>
        <thead><tr>
            <th style="width: 6%">ID</th>
            <th style="width: 13%">Reg No</th>
            <th style="width: 18%">Student</th>
            <th style="width: 14%">Borrow Date</th>
            <th style="width: 11%">Due Date</th>
            <th style="width: 14%">Return Date</th>
            <th style="width: 12%">Status</th>
            <th style="width: 12%">Issued By</th>
        </tr></thead>
        <tbody>' . $tableRows . '</tbody>
    </table>
</body></html>';

$mpdf = new \Mpdf\Mpdf([
    "mode" => "utf-8",
    "format" => "A4-L",
    "margin_left" => 10,
    "margin_right" => 10,
    "margin_top" => 12,
    "margin_bottom" => 16,
    "margin_footer" => 7,
]);
$mpdf->SetTitle("Student Borrowing List");
$mpdf->SetHTMLFooter('<div style="text-align: right; color: #64748b; font-size: 8pt;">Page {PAGENO} of {nbpg}</div>');
$mpdf->WriteHTML($html);

$downloadDestination = "D";
if (class_exists("Mpdf\\Output\\Destination")) {
    $downloadDestination = \Mpdf\Output\Destination::DOWNLOAD;
}

$mpdf->Output("student-borrowing-list-" . date("Y-m-d") . ".pdf", $downloadDestination);