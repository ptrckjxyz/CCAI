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

$query = "
    SELECT * FROM attendance
    WHERE teacher_id='$teacher_id'
    AND attendance_date='$date_today'
    LIMIT 1
";

$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 1) {
    echo json_encode([
        "success" => true,
        "attendance" => mysqli_fetch_assoc($result)
    ]);
} else {
    echo json_encode([
        "success" => true,
        "attendance" => null
    ]);
}
?>