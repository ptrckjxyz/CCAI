<?php
include '../config/database.php';

header("Content-Type: application/json");

$teacher_id = $_POST['teacher_id'] ?? '';

if ($teacher_id == '') {
    echo json_encode([
        "success" => false,
        "message" => "Teacher ID is required."
    ]);
    exit();
}

$month = date('m');
$year = date('Y');

$query = "
    SELECT *
    FROM attendance
    WHERE teacher_id='$teacher_id'
    AND MONTH(attendance_date)='$month'
    AND YEAR(attendance_date)='$year'
";

$result = mysqli_query($conn, $query);

$total_records = 0;
$total_minutes = 0;
$completed_days = 0;
$working_days = 0;
$on_break_days = 0;
$waiting_days = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $total_records++;
    $total_minutes += intval($row['working_minutes']);

    if ($row['status'] == 'Completed') {
        $completed_days++;
    } else if ($row['status'] == 'Working') {
        $working_days++;
    } else if ($row['status'] == 'On Break') {
        $on_break_days++;
    } else {
        $waiting_days++;
    }
}

echo json_encode([
    "success" => true,
    "month" => date('F Y'),
    "total_records" => $total_records,
    "total_minutes" => $total_minutes,
    "completed_days" => $completed_days,
    "working_days" => $working_days,
    "on_break_days" => $on_break_days,
    "waiting_days" => $waiting_days
]);
?>