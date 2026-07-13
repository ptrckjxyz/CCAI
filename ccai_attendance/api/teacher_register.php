<?php
include '../config/database.php';

header("Content-Type: application/json");

$full_name = $_POST['full_name'] ?? '';
$teacher_id_number = $_POST['teacher_id_number'] ?? '';
$email = $_POST['email'] ?? '';
$department = $_POST['department'] ?? '';
$password = $_POST['password'] ?? '';

if (
    $full_name == '' ||
    $teacher_id_number == '' ||
    $email == '' ||
    $department == '' ||
    $password == ''
) {
    echo json_encode([
        "success" => false,
        "message" => "All fields are required."
    ]);
    exit();
}

$check = mysqli_query($conn, "
    SELECT users.id 
    FROM users 
    INNER JOIN teachers ON users.id = teachers.user_id
    WHERE teachers.teacher_id_number = '$teacher_id_number'
    OR users.email = '$email'
");

if (mysqli_num_rows($check) > 0) {
    echo json_encode([
        "success" => false,
        "message" => "Teacher ID or email already exists."
    ]);
    exit();
}

$username = $teacher_id_number;
$hashed_password = md5($password);

$user_query = "
    INSERT INTO users (full_name, email, username, password, role)
    VALUES ('$full_name', '$email', '$username', '$hashed_password', 'teacher')
";

if (mysqli_query($conn, $user_query)) {
    $user_id = mysqli_insert_id($conn);

    $teacher_query = "
        INSERT INTO teachers (
            user_id,
            teacher_id_number,
            department,
            status
        )
        VALUES (
            '$user_id',
            '$teacher_id_number',
            '$department',
            'active'
        )
    ";

    if (mysqli_query($conn, $teacher_query)) {
        echo json_encode([
            "success" => true,
            "message" => "Teacher registered successfully."
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Failed to save teacher profile."
        ]);
    }
} else {
    echo json_encode([
        "success" => false,
        "message" => "Failed to create account."
    ]);
}
?>