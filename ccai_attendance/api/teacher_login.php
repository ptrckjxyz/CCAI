<?php
include '../config/database.php';

header("Content-Type: application/json");

$teacher_id_number = $_POST['teacher_id_number'] ?? '';
$password = $_POST['password'] ?? '';

if ($teacher_id_number == '' || $password == '') {
    echo json_encode([
        "success" => false,
        "message" => "Teacher ID and password are required."
    ]);
    exit();
}

$password = md5($password);

$query = "
    SELECT 
        users.id AS user_id,
        users.full_name,
        users.email,
        users.username,
        teachers.id AS teacher_id,
        teachers.teacher_id_number,
        teachers.department
    FROM users
    INNER JOIN teachers ON users.id = teachers.user_id
    WHERE teachers.teacher_id_number = '$teacher_id_number'
    AND users.password = '$password'
    AND users.role = 'teacher'
    AND teachers.status = 'active'
";

$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 1) {
    $teacher = mysqli_fetch_assoc($result);

    echo json_encode([
        "success" => true,
        "message" => "Login successful.",
        "teacher" => $teacher
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Invalid teacher ID or password."
    ]);
}
?>