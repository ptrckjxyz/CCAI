<?php
session_start();
include '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

if (isset($_GET['id'])) {
    $teacher_id = $_GET['id'];

    $get_user = mysqli_query($conn, "SELECT user_id FROM teachers WHERE id='$teacher_id'");
    $teacher = mysqli_fetch_assoc($get_user);

    if ($teacher) {
        $user_id = $teacher['user_id'];

        mysqli_query($conn, "DELETE FROM teachers WHERE id='$teacher_id'");
        mysqli_query($conn, "DELETE FROM users WHERE id='$user_id'");
    }
}

header("Location: teachers.php");
exit();
?>