<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include "../config/database.php";

/* ==========================================================
   VALIDATE THE DATE RANGE
   Same strict YYYY-MM-DD check as reports.php, plus we make
   sure start <= end and cap the range so nobody can request
   a multi-year export by editing the URL.
========================================================== */

$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$endDate   = isset($_GET['end_date'])   ? $_GET['end_date']   : date('Y-m-d');

function is_valid_date($d) {
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
}

if (!is_valid_date($startDate)) {
    $startDate = date('Y-m-01');
}

if (!is_valid_date($endDate)) {
    $endDate = date('Y-m-d');
}

// If someone flips the range around, swap it back into order.
if (strtotime($startDate) > strtotime($endDate)) {
    [$startDate, $endDate] = [$endDate, $startDate];
}

// Hard cap of 1 year so a stray URL edit can't trigger a huge export.
$maxRangeSeconds = 366 * 24 * 60 * 60;
if ((strtotime($endDate) - strtotime($startDate)) > $maxRangeSeconds) {
    $endDate = date('Y-m-d', strtotime($startDate . ' +366 days'));
}

/* ==========================================================
   PER-DAY ATTENDANCE QUERY
   Same shape as reports.php's query, reused once per date in
   the range so absent days (no logs at all) still show up.
========================================================== */

$query = "

    SELECT

        users.full_name,

        teachers.teacher_id_number,

        teachers.department,

        MIN(
            CASE WHEN attendance_logs.log_type = 'TIME_IN'
            THEN attendance_logs.log_time END
        ) AS time_in,

        MIN(
            CASE WHEN attendance_logs.log_type = 'BREAK_OUT'
            THEN attendance_logs.log_time END
        ) AS break_out,

        MAX(
            CASE WHEN attendance_logs.log_type = 'BREAK_IN'
            THEN attendance_logs.log_time END
        ) AS break_in,

        MAX(
            CASE WHEN attendance_logs.log_type = 'TIME_OUT'
            THEN attendance_logs.log_time END
        ) AS time_out

    FROM teachers

    INNER JOIN users
        ON teachers.user_id = users.id

    LEFT JOIN attendance_logs
        ON attendance_logs.teacher_id = teachers.id
        AND DATE(attendance_logs.log_time) = ?

    WHERE teachers.status = 'active'

    GROUP BY teachers.id

    ORDER BY users.full_name ASC

";

$stmt = mysqli_prepare($conn, $query);

if (!$stmt) {
    http_response_code(500);
    exit('Could not prepare report query.');
}

mysqli_stmt_bind_param($stmt, "s", $currentDateParam);

/* ==========================================================
   BUILD THE FILENAME + CSV HEADERS
   text/csv opens straight into Excel/Sheets, no extra PHP
   libraries required.
========================================================== */

$filename = "attendance_report_{$startDate}_to_{$endDate}.csv";

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');

// UTF-8 BOM so Excel renders names with accents/special characters correctly.
fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, [
    'Date',
    'Teacher Name',
    'Teacher ID',
    'Department',
    'Time In',
    'Break Out',
    'Break In',
    'Time Out',
    'Total Hours',
    'Status',
]);

/* ==========================================================
   WALK EACH CALENDAR DAY IN THE RANGE
========================================================== */

$cursor = new DateTime($startDate);
$last   = new DateTime($endDate);
$last->modify('+1 day'); // make the end date inclusive

while ($cursor < $last) {

    $currentDateParam = $cursor->format('Y-m-d');

    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {

        $time_in   = $row['time_in'];
        $break_out = $row['break_out'];
        $break_in  = $row['break_in'];
        $time_out  = $row['time_out'];

        $status      = 'Incomplete';
        $total_hours = '0 hr';

        if ($time_in == null) {

            $status = 'Absent';

        } elseif ($time_in != null && $time_out != null) {

            $start = strtotime($time_in);
            $end   = strtotime($time_out);

            $total_seconds = $end - $start;

            if ($break_out != null && $break_in != null) {
                $total_seconds -= (strtotime($break_in) - strtotime($break_out));
            }

            $hours   = floor($total_seconds / 3600);
            $minutes = floor(($total_seconds % 3600) / 60);

            $total_hours = $hours . ' hr ' . $minutes . ' min';
            $status      = 'Present';

        }

        fputcsv($out, [
            date('M d, Y', strtotime($currentDateParam)),
            $row['full_name'],
            $row['teacher_id_number'],
            $row['department'],
            $time_in   ? date('h:i A', strtotime($time_in))   : '-',
            $break_out ? date('h:i A', strtotime($break_out)) : '-',
            $break_in  ? date('h:i A', strtotime($break_in))  : '-',
            $time_out  ? date('h:i A', strtotime($time_out))  : '-',
            $total_hours,
            $status,
        ]);

    }

    $cursor->modify('+1 day');

}

mysqli_stmt_close($stmt);
fclose($out);
exit();