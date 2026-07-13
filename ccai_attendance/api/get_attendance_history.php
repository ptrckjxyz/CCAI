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

$query = "
    SELECT *
    FROM attendance
    WHERE teacher_id='$teacher_id'
    ORDER BY attendance_date DESC
";

$result = mysqli_query($conn, $query);

$history = [];

while ($row = mysqli_fetch_assoc($result)) {
    $history[] = $row;
}

echo json_encode([
    "success" => true,
    "history" => $history
]);
?>