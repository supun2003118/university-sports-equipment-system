<?php

function getBorrowingRecords(mysqli $connection)
{
    $sql = "SELECT
                b.borrowing_id,
                s.registration_no,
                s.student_name,
                b.borrow_date,
                b.due_date,
                b.return_date,
                b.status,
                u.full_name AS issued_by
            FROM borrowings b
            INNER JOIN students s
                ON b.student_id = s.student_id
            INNER JOIN users u
                ON b.issued_by = u.user_id
            ORDER BY b.borrowing_id DESC";

    return $connection->query($sql);
}