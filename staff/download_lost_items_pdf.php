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

$autoloadPath = dirname(__DIR__) . "/vendor/autoload.php";
if (!is_file($autoloadPath)) {
    http_response_code(500);
    exit("PDF export is not configured. The project Composer autoloader was not found.");
}
require_once $autoloadPath;

$sql = "SELECT
            l.loss_id,
            b.borrowing_id,
            s.registration_no,
            s.student_name,
            e.equipment_name,
            l.lost_quantity,
            l.reported_date,
            l.description,
            l.status
        FROM loss_records l
        INNER JOIN borrowing_details bd
            ON l.borrowing_detail_id = bd.borrowing_detail_id
        INNER JOIN borrowings b
            ON bd.borrowing_id = b.borrowing_id
        INNER JOIN students s
            ON b.student_id = s.student_id
        INNER JOIN equipment e
            ON bd.equipment_id = e.equipment_id
        ORDER BY l.loss_id DESC";

$result = $conn->query($sql);
if (!$result) {
    http_response_code(500);
    exit("Unable to retrieve lost-item records for the PDF report.");
}

$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
};

$tableRows = "";
if ($result->num_rows === 0) {
    $tableRows = '<tr><td class="empty" colspan="9">No lost items recorded.</td></tr>';
} else {
    while ($row = $result->fetch_assoc()) {
        $description = $row["description"] === null || $row["description"] === ""
            ? "-"
            : $row["description"];

        $tableRows .= "<tr>"
            . "<td>#" . $escape($row["loss_id"]) . "</td>"
            . "<td>#" . $escape($row["borrowing_id"]) . "</td>"
            . "<td>" . $escape($row["registration_no"]) . "</td>"
            . "<td>" . $escape($row["student_name"]) . "</td>"
            . "<td>" . $escape($row["equipment_name"]) . "</td>"
            . "<td>" . $escape($row["lost_quantity"]) . "</td>"
            . "<td>" . $escape($row["reported_date"]) . "</td>"
            . "<td>" . $escape($description) . "</td>"
            . "<td>" . $escape($row["status"]) . "</td>"
            . "</tr>";
    }
}

$generatedAt = date("F j, Y g:i A");
$recordCount = $result->num_rows;
$html = '<html><head><style>
    body { font-family: sans-serif; color: #243447; font-size: 8pt; }
    h1 { margin: 0 0 5px; color: #17324d; font-size: 18pt; }
    .meta { margin-bottom: 15px; color: #526579; font-size: 9pt; }
    table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    th { background: #17324d; color: #fff; font-weight: bold; text-align: left; }
    th, td { border: 1px solid #cbd5df; padding: 6px 5px; vertical-align: top; word-wrap: break-word; }
    tr:nth-child(even) td { background: #f2f6f9; }
    .empty { text-align: center; color: #64748b; padding: 18px; }
</style></head><body>
    <h1>Lost Items Report</h1>
    <div class="meta">Generated: ' . $escape($generatedAt) . ' &nbsp; | &nbsp; Records: ' . $recordCount . '</div>
    <table>
        <thead><tr>
            <th style="width: 7%">Loss ID</th>
            <th style="width: 8%">Borrowing ID</th>
            <th style="width: 12%">Registration No</th>
            <th style="width: 15%">Student Name</th>
            <th style="width: 14%">Equipment</th>
            <th style="width: 7%">Lost Qty</th>
            <th style="width: 14%">Reported Date</th>
            <th style="width: 15%">Description</th>
            <th style="width: 8%">Status</th>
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
$mpdf->SetTitle("Lost Items Report");
$mpdf->SetHTMLFooter('<div style="text-align: right; color: #64748b; font-size: 8pt;">Page {PAGENO} of {nbpg}</div>');
$mpdf->WriteHTML($html);

$downloadDestination = "D";
if (class_exists("Mpdf\\Output\\Destination")) {
    $downloadDestination = \Mpdf\Output\Destination::DOWNLOAD;
}

$mpdf->Output("lost-items-report-" . date("Y-m-d") . ".pdf", $downloadDestination);