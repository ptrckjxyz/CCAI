<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include "../config/database.php";

$date = isset($_GET['date'])
    ? $_GET['date']
    : date('Y-m-d');

/* Validate the date strictly (YYYY-MM-DD) — this also closes off
   the SQL injection that existed here before, since $date was
   previously concatenated straight into the query string. */
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date)) {
    $date = date('Y-m-d');
}

/* ==========================================================
   DEFAULTS FOR THE EXPORT PANEL
   (start of current month -> today, shown pre-filled so the
   admin can just hit "Export" for a quick month-to-date pull)
========================================================== */

$exportStart = date('Y-m-01');
$exportEnd   = date('Y-m-d');

/* ==========================================================
   ATTENDANCE REPORT QUERY (prepared statement)
========================================================== */

$query = "

    SELECT

        teachers.id AS teacher_id,

        users.full_name,

        teachers.teacher_id_number,

        teachers.department,


        MIN(
            CASE
                WHEN attendance_logs.log_type = 'TIME_IN'
                THEN attendance_logs.log_time
            END
        ) AS time_in,


        MIN(
            CASE
                WHEN attendance_logs.log_type = 'BREAK_OUT'
                THEN attendance_logs.log_time
            END
        ) AS break_out,


        MAX(
            CASE
                WHEN attendance_logs.log_type = 'BREAK_IN'
                THEN attendance_logs.log_time
            END
        ) AS break_in,


        MAX(
            CASE
                WHEN attendance_logs.log_type = 'TIME_OUT'
                THEN attendance_logs.log_time
            END
        ) AS time_out


    FROM teachers


    INNER JOIN users

        ON teachers.user_id = users.id


    LEFT JOIN attendance_logs

        ON attendance_logs.teacher_id = teachers.id

        AND DATE(attendance_logs.log_time) = ?


    WHERE teachers.status = 'active'


    GROUP BY teachers.id


    ORDER BY users.full_name ASC

";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "s", $date);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$rows = [];

$presentCount    = 0;
$absentCount     = 0;
$incompleteCount = 0;

while ($row = mysqli_fetch_assoc($result)) {

    $time_in   = $row['time_in'];
    $break_out = $row['break_out'];
    $break_in  = $row['break_in'];
    $time_out  = $row['time_out'];

    $status       = "Incomplete";
    $status_class = "incomplete";
    $total_hours  = "0 hr";

    if ($time_in == null) {

        $status = "Absent";
        $status_class = "absent";
        $absentCount++;

    } elseif ($time_in != null && $time_out != null) {

        $start = strtotime($time_in);
        $end   = strtotime($time_out);

        $total_seconds = $end - $start;

        if ($break_out != null && $break_in != null) {

            $break_seconds = strtotime($break_in) - strtotime($break_out);
            $total_seconds -= $break_seconds;

        }

        $hours   = floor($total_seconds / 3600);
        $minutes = floor(($total_seconds % 3600) / 60);

        $total_hours = $hours . " hr " . $minutes . " min";

        $status = "Present";
        $status_class = "present";
        $presentCount++;

    } else {

        $incompleteCount++;

    }

    $row['status']       = $status;
    $row['status_class'] = $status_class;
    $row['total_hours']  = $total_hours;

    $rows[] = $row;

}

$totalCount = count($rows);

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">


    <title>Attendance Reports | CCAI Attendance</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Poppins:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/reports.css">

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

            <a class="active" href="reports.php">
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

        <!-- ======================
             PAGE HEADER
        ====================== -->

        <div class="page-header">

            <div>

                <span class="eyebrow">Attendance Ledger</span>

                <h1>
                    Attendance Reports
                </h1>

                <p>
                    View and generate teacher attendance summaries.
                </p>

                <span class="accent-bar"></span>

            </div>

            <div>

                <button
                    type="button"
                    class="add-btn"
                    onclick="window.print()">

                    Print Report

                </button>

            </div>

        </div>

        <!-- ======================
             DATE FILTER
        ====================== -->

        <div class="filter-card">

            <form method="GET">

                <div class="filter-group">

                    <label>
                        Select Date
                    </label>

                    <input
                        type="date"
                        name="date"
                        value="<?php echo htmlspecialchars($date); ?>">

                </div>

                <button
                    type="submit"
                    class="add-btn">

                    Filter Report

                </button>

            </form>

        </div>

        <!-- ======================
             EXCEL EXPORT (date range)
        ====================== -->

        <div class="filter-card export-card">

            <form method="GET" action="export_report.php" id="exportForm">

                <div class="filter-group">

                    <label>
                        From
                    </label>

                    <input
                        type="date"
                        name="start_date"
                        id="exportStart"
                        value="<?php echo htmlspecialchars($exportStart); ?>">

                </div>

                <div class="filter-group">

                    <label>
                        To
                    </label>

                    <input
                        type="date"
                        name="end_date"
                        id="exportEnd"
                        value="<?php echo htmlspecialchars($exportEnd); ?>">

                </div>

                <button
                    type="submit"
                    class="add-btn export-btn">

                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true" style="width:16px;height:16px;">
                        <path d="M12 3v12M12 15l-4-4M12 15l4-4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                    Export to Excel
                </button>

            </form>

            <p class="export-hint">
                Downloads a spreadsheet (.csv) with every teacher's daily time in / out for the selected range — pick a week or a full month.
            </p>

        </div>

        <!-- ======================
             MINI STATS
        ====================== -->

        <section class="mini-stats">

            <div class="mini-stat">
                <span class="mini-stat-value stat-total"><?= $totalCount ?></span>
                <span class="mini-stat-label">Total Teachers</span>
            </div>

            <div class="mini-stat">
                <span class="mini-stat-value stat-present"><?= $presentCount ?></span>
                <span class="mini-stat-label">Present</span>
            </div>

            <div class="mini-stat">
                <span class="mini-stat-value stat-absent"><?= $absentCount ?></span>
                <span class="mini-stat-label">Absent</span>
            </div>

            <div class="mini-stat">
                <span class="mini-stat-value stat-late"><?= $incompleteCount ?></span>
                <span class="mini-stat-label">Incomplete</span>
            </div>

        </section>

        <!-- ======================
             SEARCH
        ====================== -->

        <div class="toolbar">

            <div class="search-wrap">

                <svg class="search-icon" width="19" height="19" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/>
                    <path d="M21 21l-4.3-4.3" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>

                <input
                    type="text"
                    id="searchInput"
                    placeholder="Search teacher, department..."
                >

            </div>

        </div>

        <!-- ======================
             REPORT TABLE
        ====================== -->

        <div class="table-container">

            <table id="reportTable">

                <thead>

                    <tr>

                        <th>Teacher Name</th>
                        <th>Teacher ID</th>
                        <th>Department</th>
                        <th>Date</th>
                        <th>Time In</th>
                        <th>Break Out</th>
                        <th>Break In</th>
                        <th>Time Out</th>
                        <th>Total Hours</th>
                        <th>Status</th>

                    </tr>

                </thead>

                <tbody>

                <?php if (empty($rows)) { ?>

                    <tr class="empty-row">
                        <td colspan="10" class="empty">No teachers found.</td>
                    </tr>

                <?php } else { foreach ($rows as $row) { ?>

                    <tr>

                        <td>

                            <div class="teacher-cell">

                                <span class="avatar-mini">
                                    <?= strtoupper(substr($row['full_name'], 0, 1)) ?>
                                </span>

                                <?= htmlspecialchars($row['full_name']) ?>

                            </div>

                        </td>

                        <td><?= htmlspecialchars($row['teacher_id_number']) ?></td>

                        <td><?= htmlspecialchars($row['department']) ?></td>

                        <td><?= date("M d, Y", strtotime($date)) ?></td>

                        <td><?= $row['time_in']   ? date("h:i A", strtotime($row['time_in']))   : "-" ?></td>
                        <td><?= $row['break_out'] ? date("h:i A", strtotime($row['break_out'])) : "-" ?></td>
                        <td><?= $row['break_in']  ? date("h:i A", strtotime($row['break_in']))  : "-" ?></td>
                        <td><?= $row['time_out']  ? date("h:i A", strtotime($row['time_out']))  : "-" ?></td>

                        <td><?= $row['total_hours'] ?></td>

                        <td>

                            <span class="status <?= $row['status_class'] ?>">
                                <?= $row['status'] ?>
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
<script src="../assets/js/reports.js"></script>

</body>

</html>