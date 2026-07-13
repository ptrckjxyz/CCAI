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

$date_today = date('Y-m-d');
$now = date('Y-m-d H:i:s');

$check_teacher = mysqli_query($conn, "SELECT * FROM teachers WHERE id='$teacher_id' AND status='active'");

if (mysqli_num_rows($check_teacher) == 0) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid teacher account."
    ]);
    exit();
}

$query = "
    SELECT * FROM attendance
    WHERE teacher_id='$teacher_id'
    AND attendance_date='$date_today'
    LIMIT 1
";

$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    $insert = "
        INSERT INTO attendance (
            teacher_id,
            attendance_date,
            time_in,
            status
        )
        VALUES (
            '$teacher_id',
            '$date_today',
            '$now',
            'Working'
        )
    ";

    if (mysqli_query($conn, $insert)) {
        echo json_encode([
            "success" => true,
            "message" => "Time In saved successfully.",
            "action" => "TIME_IN",
            "attendance" => getAttendance($conn, $teacher_id, $date_today)
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Failed to save Time In."
        ]);
    }

    exit();
}

$attendance = mysqli_fetch_assoc($result);

if ($attendance['break_out'] == null) {
    mysqli_query($conn, "
        UPDATE attendance
        SET break_out='$now',
            status='On Break'
        WHERE id='{$attendance['id']}'
    ");

    echo json_encode([
        "success" => true,
        "message" => "Break Out saved successfully.",
        "action" => "BREAK_OUT",
        "attendance" => getAttendance($conn, $teacher_id, $date_today)
    ]);
    exit();
}

if ($attendance['break_in'] == null) {
    mysqli_query($conn, "
        UPDATE attendance
        SET break_in='$now',
            status='Working'
        WHERE id='{$attendance['id']}'
    ");

    echo json_encode([
        "success" => true,
        "message" => "Break In saved successfully.",
        "action" => "BREAK_IN",
        "attendance" => getAttendance($conn, $teacher_id, $date_today)
    ]);
    exit();
}

if ($attendance['time_out'] == null) {
    $time_in = strtotime($attendance['time_in']);
    $time_out = strtotime($now);

    $total_seconds = $time_out - $time_in;

    if ($attendance['break_out'] != null && $attendance['break_in'] != null) {
        $break_seconds = strtotime($attendance['break_in']) - strtotime($attendance['break_out']);
        $total_seconds -= $break_seconds;
    }

    $working_minutes = floor($total_seconds / 60);

    mysqli_query($conn, "
        UPDATE attendance
        SET time_out='$now',
            working_minutes='$working_minutes',
            status='Completed'
        WHERE id='{$attendance['id']}'
    ");

    echo json_encode([
        "success" => true,
        "message" => "Time Out saved successfully.",
        "action" => "TIME_OUT",
        "attendance" => getAttendance($conn, $teacher_id, $date_today)
    ]);
    exit();
}

echo json_encode([
    "success" => false,
    "message" => "Attendance already completed for today.",
    "attendance" => getAttendance($conn, $teacher_id, $date_today)
]);

function getAttendance($conn, $teacher_id, $date_today) {
    $q = mysqli_query($conn, "
        SELECT * FROM attendance
        WHERE teacher_id='$teacher_id'
        AND attendance_date='$date_today'
        LIMIT 1
    ");

    return mysqli_fetch_assoc($q);
}
?>