<?php
session_start();
include '../config/database.php';

$error = "";

// Check database connection
if (!$conn) {
    die("Database Connection Failed: " . mysqli_connect_error());
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST['username']);
    $password = md5(trim($_POST['password']));

    // Escape input
    $username = mysqli_real_escape_string($conn, $username);

    $query = "SELECT * FROM users
              WHERE username='$username'
              AND password='$password'
              AND role='admin'";

    $result = mysqli_query($conn, $query);

    if (!$result) {
        die("SQL Error: " . mysqli_error($conn));
    }

    if (mysqli_num_rows($result) > 0) {

        $user = mysqli_fetch_assoc($result);

        $_SESSION['admin_id'] = $user['id'];
        $_SESSION['admin_name'] = $user['full_name'];

        // Debug (Remove after testing)
        // echo "Login Successful!";
        // exit();

        header("Location: dashboard.php");
        exit();

    } else {

        $error = "Invalid username or password.";

    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>CCAI Attendance | Admin Login</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="../assets/css/login.css">

</head>

<body>

<div class="background">
    <div class="blob blob1"></div>
    <div class="blob blob2"></div>
    <div class="blob blob3"></div>
</div>

<div class="login-container">

    <div class="left-panel">

        <img src="../assets/img/ccai_logo.png" class="logo">

        <h1>Cavite Community Academy, Inc.</h1>

        <h2>Management System</h2>

        <p>Admin Portal</p>

        <div class="line"></div>

        <span>
            Secure Attendance Monitoring<br>
            QR Code Management<br>
            Teacher Scheduling<br>
            Reports & Analytics
        </span>

    </div>

    <div class="login-card">

        <div class="login-header">
            <h2>Welcome Back</h2>
            <p>Sign in to continue</p>
        </div>

        <?php if($error != "") { ?>
            <div class="alert">
                <?php echo $error; ?>
            </div>
        <?php } ?>

        <form action="" method="POST" autocomplete="off">

            <div class="input-group">
                <label>Username</label>
                <input
                    type="text"
                    name="username"
                    placeholder="Enter username"
                    required>
            </div>

            <div class="input-group">

                <label>Password</label>

                <div class="password-box">

                    <input
                        id="password"
                        type="password"
                        name="password"
                        placeholder="Enter password"
                        required>

                    <button
                        type="button"
                        id="togglePassword">👁</button>

                </div>

            </div>

            <div class="remember">
                <label>
                    <input type="checkbox">
                    Remember Me
                </label>
            </div>

            <button
                class="login-btn"
                type="submit"
                name="login">
                LOGIN
            </button>

        </form>

        <div class="footer">
            © 2026 Cavite Community Academy, Inc.
        </div>

    </div>

</div>

<script src="../assets/js/login.js"></script>

</body>
</html>