<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include "../config/database.php";

$adminName = $_SESSION['admin_name'];

/* ==========================
   Dashboard Statistics
========================== */

$totalTeachers = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM teachers")
)['total'];

/* Cutoff time for "late" — adjust to match the school's actual
   start time. Currently set to 8:00 AM. */
$lateCutoff = date('Y-m-d') . ' 08:00:00';

$presentToday = mysqli_fetch_assoc(
    mysqli_query($conn, "
        SELECT COUNT(DISTINCT teacher_id) AS total
        FROM attendance_logs
        WHERE log_type = 'TIME_IN' AND DATE(log_time) = CURDATE()
    ")
)['total'];

$lateToday = mysqli_fetch_assoc(
    mysqli_query($conn, "
        SELECT COUNT(*) AS total FROM (
            SELECT teacher_id, MIN(log_time) AS first_in
            FROM attendance_logs
            WHERE log_type = 'TIME_IN' AND DATE(log_time) = CURDATE()
            GROUP BY teacher_id
            HAVING first_in > '$lateCutoff'
        ) AS late_list
    ")
)['total'];

$activeQr = mysqli_fetch_assoc(
    mysqli_query($conn, "
        SELECT COUNT(*) AS total FROM qr_codes
        WHERE DATE(expiration_datetime) = CURDATE() AND status = 'active'
    ")
)['total'];

/* ==========================
   Today's Attendance Snapshot
   (replaces the old Quick Actions panel — the sidebar already
   covers navigation, so this panel shows live data instead)
========================== */

$snapshotResult = mysqli_query($conn, "
    SELECT
        users.full_name,
        teachers.department,
        MIN(CASE WHEN attendance_logs.log_type = 'TIME_IN' THEN attendance_logs.log_time END) AS time_in
    FROM attendance_logs
    INNER JOIN teachers ON attendance_logs.teacher_id = teachers.id
    INNER JOIN users ON teachers.user_id = users.id
    WHERE attendance_logs.log_type = 'TIME_IN' AND DATE(attendance_logs.log_time) = CURDATE()
    GROUP BY teachers.id
    ORDER BY time_in DESC
    LIMIT 8
");
$snapshotRows = mysqli_fetch_all($snapshotResult, MYSQLI_ASSOC);

$today = date("l, F d, Y");

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>CCAI Attendance | Dashboard</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="../assets/css/dashboard.css">

</head>

<body>

<div class="dashboard">

    <!-- SIDEBAR -->

    <aside class="sidebar">

        <div class="logo-area">

            <img src="../assets/img/ccai_logo.png">

            <h2>Cavite Community Academy, Inc.</h2>

            <span>Attendance</span>

        </div>

        <nav>

            <a class="active" href="dashboard.php">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M3 10.5L12 3l9 7.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    <path d="M5 9.5V20h14V9.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
                Dashboard
            </a>

            <a href="teachers.php">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="2"/>
                    <path d="M5 20c0-3.3 3.1-6 7-6s7 2.7 7 6" stroke="currentColor" stroke-width="2"/>
                </svg>
                Teachers
            </a>

            <a href="attendance.php">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="16" rx="2" stroke="currentColor" stroke-width="2"/>
                    <path d="M8 3v4M16 3v4M3 10h18" stroke="currentColor" stroke-width="2"/>
                </svg>
                Attendance
            </a>

            <a href="qr_codes.php">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <rect x="3" y="3" width="6" height="6" stroke="currentColor" stroke-width="2"/>
                    <rect x="15" y="3" width="6" height="6" stroke="currentColor" stroke-width="2"/>
                    <rect x="3" y="15" width="6" height="6" stroke="currentColor" stroke-width="2"/>
                    <path d="M15 15h2v2h-2zM19 15v6M15 19h4" stroke="currentColor" stroke-width="2"/>
                </svg>
                QR Codes
            </a>

            <a href="reports.php">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M5 20V10M12 20V4M19 20v-8" stroke="currentColor" stroke-width="2"/>
                </svg>
                Reports
            </a>

            <a href="logout.php" class="nav-logout">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M15 16l5-4-5-4" stroke="currentColor" stroke-width="2"/>
                    <path d="M20 12H9" stroke="currentColor" stroke-width="2"/>
                    <path d="M12 20H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h7" stroke="currentColor" stroke-width="2"/>
                </svg>
                Logout
            </a>

        </nav>

    </aside>

    <!-- MAIN -->

    <main class="content">

        <!-- GREETING BANNER (mirrors the mobile app's home header) -->

        <header class="greeting-banner">

            <div class="greeting-left">

                <img src="../assets/img/ccai_logo.png" alt="CCAI" class="greeting-logo">

                <div>
                    <h1>Good day, <?php echo htmlspecialchars($adminName); ?></h1>
                    <p>Department: <span>Administration</span></p>
                    <span class="accent-bar"></span>
                </div>

            </div>

            <div class="greeting-right">

                <span class="greeting-date"><?php echo $today; ?></span>
                <span class="greeting-time" id="liveClock"></span>

            </div>

        </header>

        <!-- STATISTICS -->

        <section class="cards">

            <div class="card">
                <h3>Total Teachers</h3>
                <h2 class="stat-total"><?php echo $totalTeachers; ?></h2>
                <span>Registered Faculty</span>
            </div>

            <div class="card">
                <h3>Present Today</h3>
                <h2 class="stat-present"><?php echo $presentToday; ?></h2>
                <span>Checked In</span>
            </div>

            <div class="card">
                <h3>Late Today</h3>
                <h2 class="stat-late"><?php echo $lateToday; ?></h2>
                <span>Late Teachers</span>
            </div>

            <div class="card">
                <h3>QR Codes</h3>
                <h2 class="stat-qr"><?php echo $activeQr; ?></h2>
                <span>Active QR Sessions</span>
            </div>

        </section>

        <section class="dashboard-grid">

            <div class="panel">

                <div class="panel-title">
                    Today's Attendance
                </div>

                <?php if (empty($snapshotRows)) { ?>

                    <div class="activity">
                        No check-ins yet today.
                    </div>

                <?php } else { ?>

                    <div class="snapshot-list">

                        <?php foreach ($snapshotRows as $row) {

                            $isLate = strtotime($row['time_in']) > strtotime($lateCutoff);

                        ?>

                            <div class="snapshot-row">

                                <span class="avatar-mini">
                                    <?php echo strtoupper(substr($row['full_name'], 0, 1)); ?>
                                </span>

                                <div class="snapshot-info">
                                    <strong><?php echo htmlspecialchars($row['full_name']); ?></strong>
                                    <span><?php echo htmlspecialchars($row['department']); ?></span>
                                </div>

                                <div class="snapshot-time">
                                    <span class="status <?php echo $isLate ? 'late' : 'present'; ?>">
                                        <?php echo $isLate ? 'Late' : 'On Time'; ?>
                                    </span>
                                    <span class="snapshot-clock">
                                        <?php echo date('h:i A', strtotime($row['time_in'])); ?>
                                    </span>
                                </div>

                            </div>

                        <?php } ?>

                    </div>

                    <a href="attendance.php" class="snapshot-viewall">
                        View full attendance log &rarr;
                    </a>

                <?php } ?>

            </div>

            <div class="panel">

                <div class="panel-title">
                    Recent Activity
                </div>

                <div class="activity">
                    No activity yet.
                </div>

            </div>

        </section>

    </main>

</div>

<script src="../assets/js/dashboard.js"></script>

</body>

</html>