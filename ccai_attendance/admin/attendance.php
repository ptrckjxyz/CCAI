<?php
session_start();
include '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

/* ==========================================
   ATTENDANCE LOGS
========================================== */

$query = "
SELECT
    attendance_logs.id,
    attendance_logs.log_type,
    attendance_logs.log_time,
    attendance_logs.sync_status,
    users.full_name,
    teachers.teacher_id_number,
    teachers.department
FROM attendance_logs
INNER JOIN teachers
    ON attendance_logs.teacher_id = teachers.id
INNER JOIN users
    ON teachers.user_id = users.id
ORDER BY attendance_logs.log_time DESC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die(mysqli_error($conn));
}

$logs = mysqli_fetch_all($result, MYSQLI_ASSOC);

/* ==========================================
   TIMING CUTOFFS
   Adjust these to match the school's actual schedule.
   A 15-minute grace window applies on both ends.
========================================== */

$startOfDay = '08:00:00';
$endOfDay   = '17:00:00';
$graceSeconds = 15 * 60;

/**
 * Classifies a single log row's timing status. Only Time In
 * and Time Out rows get a status — On Time/Late compares a
 * Time In against $startOfDay, Undertime/Overtime compares a
 * Time Out against $endOfDay. Breaks return null (none of
 * these labels conceptually apply to a break).
 */
function classify_timing(string $logType, string $logTime, string $startOfDay, string $endOfDay, int $grace): ?array {

    $type = strtolower(trim($logType));
    $ts   = strtotime($logTime);
    $day  = date('Y-m-d', $ts);

    if ($type === 'time in') {

        $cutoff = strtotime("$day $startOfDay");

        return ($ts > $cutoff)
            ? ['label' => 'Late',    'class' => 'badge-late']
            : ['label' => 'On Time', 'class' => 'badge-ontime'];

    }

    if ($type === 'time out') {

        $cutoff = strtotime("$day $endOfDay");

        if ($ts < $cutoff - $grace) {
            return ['label' => 'Undertime', 'class' => 'badge-undertime'];
        }

        if ($ts > $cutoff + $grace) {
            return ['label' => 'Overtime', 'class' => 'badge-overtime'];
        }

        return ['label' => 'On Time', 'class' => 'badge-ontime'];

    }

    return null;

}

/* ==========================================
   DASHBOARD STATISTICS
========================================== */

$totalLogs = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM attendance_logs")
)['total'];

$timeIn = mysqli_fetch_assoc(
    mysqli_query($conn,"
        SELECT COUNT(*) AS total
        FROM attendance_logs
        WHERE log_type='Time In'
    ")
)['total'];

$timeOut = mysqli_fetch_assoc(
    mysqli_query($conn,"
        SELECT COUNT(*) AS total
        FROM attendance_logs
        WHERE log_type='Time Out'
    ")
)['total'];

$pendingSync = mysqli_fetch_assoc(
    mysqli_query($conn,"
        SELECT COUNT(*) AS total
        FROM attendance_logs
        WHERE sync_status='Pending'
    ")
)['total'];

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Attendance Logs | CCAI Attendance</title>

<link rel="preconnect"
      href="https://fonts.googleapis.com">

<link rel="preconnect"
      href="https://fonts.gstatic.com"
      crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Poppins:wght@300;400;500;600;700&display=swap"
      rel="stylesheet">

<link rel="stylesheet"
      href="../assets/css/style.css">

<link rel="stylesheet"
      href="../assets/css/dashboard.css">

<link rel="stylesheet"
      href="../assets/css/attendance.css">

</head>

<body>

<div class="dashboard">

    <!-- SIDEBAR (shared shell — same on every admin page) -->

    <aside class="sidebar">

        <div class="logo-area">

            <img src="../assets/img/ccai_logo.png">

            <h2>Cavite Community Academy, Inc.</h2>

            <span>Attendance</span>

        </div>

        <nav>

            <a href="dashboard.php">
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

            <a class="active" href="attendance.php">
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

        <!-- ==========================
             HEADER
        =========================== -->

        <div class="page-header">

            <div>

                <span class="eyebrow">Daily Log</span>

                <h1>Attendance Logs</h1>

                <p>
                    Monitor all teacher attendance records.
                </p>

                <span class="accent-bar"></span>

            </div>

        </div>

        <!-- ==========================
             STATS
        =========================== -->

        <section class="stats-grid">

            <div class="stat-card">

                <h4>Total Logs</h4>

                <h2 class="stat-total"><?php echo $totalLogs; ?></h2>

                <span>Attendance Records</span>

            </div>

            <div class="stat-card">

                <h4>Time In</h4>

                <h2 class="stat-present"><?php echo $timeIn; ?></h2>

                <span>Successful Check-ins</span>

            </div>

            <div class="stat-card">

                <h4>Time Out</h4>

                <h2 class="stat-qr"><?php echo $timeOut; ?></h2>

                <span>Successful Check-outs</span>

            </div>

            <div class="stat-card">

                <h4>Pending Sync</h4>

                <h2 class="stat-late"><?php echo $pendingSync; ?></h2>

                <span>Offline Records</span>

            </div>

        </section>

        <!-- ==========================
             SEARCH
        =========================== -->

        <div class="toolbar">

            <div class="search-wrap">

                <svg class="search-icon" width="19" height="19" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/>
                    <path d="M21 21l-4.3-4.3" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>

                <input
                    type="text"
                    id="searchInput"
                    class="input"
                    placeholder="Search teacher, department, type..."
                >

            </div>

        </div>

        <!-- ==========================
             TABLE
        =========================== -->

        <div class="table-container">

            <table id="attendanceTable">

                <thead>

                    <tr>

                        <th>ID</th>

                        <th>Teacher</th>

                        <th>Teacher ID</th>

                        <th>Department</th>

                        <th>Log Type</th>

                        <th>Timing</th>

                        <th>Log Time</th>

                        <th>Sync Status</th>

                    </tr>

                </thead>

                <tbody>

<?php if (empty($logs)) { ?>

                    <tr class="empty-row">
                        <td colspan="8" class="empty">No attendance logs recorded yet.</td>
                    </tr>

<?php } else { foreach ($logs as $row) { ?>

                <tr data-log-date="<?php echo date('Y-m-d', strtotime($row['log_time'])); ?>">

                    <td>
                        <?php echo $row['id']; ?>
                    </td>

                    <td>

                        <div class="teacher-cell">

                            <span class="avatar-mini">
                                <?php echo strtoupper(substr($row['full_name'], 0, 1)); ?>
                            </span>

                            <?php echo htmlspecialchars($row['full_name']); ?>

                        </div>

                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['teacher_id_number']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['department']); ?>
                    </td>

                    <td>

                        <?php

                        $type = strtolower(trim($row['log_type']));

                        $typeClass = "badge-default";

                        if ($type == "time in") {

                            $typeClass = "badge-success";

                        } elseif ($type == "time out") {

                            $typeClass = "badge-primary";

                        } elseif ($type == "break in") {

                            $typeClass = "badge-warning";

                        } elseif ($type == "break out") {

                            $typeClass = "badge-orange";

                        }

                        ?>

                        <span class="badge <?php echo $typeClass; ?>">

                            <?php echo htmlspecialchars($row['log_type']); ?>

                        </span>

                    </td>

                    <td>

                        <?php

                        $timing = classify_timing($row['log_type'], $row['log_time'], $startOfDay, $endOfDay, $graceSeconds);

                        ?>

                        <?php if ($timing) { ?>

                            <span class="badge <?php echo $timing['class']; ?>">
                                <?php echo $timing['label']; ?>
                            </span>

                        <?php } else { ?>

                            <span class="timing-na">—</span>

                        <?php } ?>

                    </td>

                    <td>

                        <?php

                        echo date(
                            "M d, Y • h:i A",
                            strtotime($row['log_time'])
                        );

                        ?>

                    </td>

                    <td>

                        <?php

                        $sync = strtolower(trim($row['sync_status']));

                        $syncClass = "badge-warning";

                        if ($sync == "synced") {

                            $syncClass = "badge-success";

                        } elseif ($sync == "failed") {

                            $syncClass = "badge-danger";

                        }

                        ?>

                        <span class="badge <?php echo $syncClass; ?>">

                            <?php echo htmlspecialchars($row['sync_status']); ?>

                        </span>

                    </td>

                </tr>

<?php } } ?>

                </tbody>

            </table>

        </div>

    </main>

</div>

<script src="../assets/js/dashboard.js"></script>
<script src="../assets/js/attendance.js"></script>

</body>

</html>