<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include "../config/database.php";

$message  = "";
$today    = date("Y-m-d");
$adminId  = $_SESSION['admin_id'];

/* Which month is currently being viewed (defaults to this month) */
$month = (isset($_GET['month']) && preg_match('/^\d{4}-\d{2}$/', $_GET['month']))
    ? $_GET['month']
    : date('Y-m');

/* ==========================================================
   GENERATE QR CODES FOR A DAY, WEEK, OR MONTH

   Each row's expiration_datetime is set to that day's
   23:59:59. A code is only "for" the one day whose date
   matches DATE(expiration_datetime) — enforcing that at scan
   time is the scanning endpoint's job (see note below the
   table).
========================================================== */

if (isset($_POST['generate'])) {

    $period = $_POST['period'] ?? 'month';
    $dates  = [];

    if ($period === 'day') {

        $d = $_POST['gen_day'] ?? '';

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
            $dates[] = $d;
        }

    } elseif ($period === 'week') {

        $w = $_POST['gen_week'] ?? '';

        if (preg_match('/^(\d{4})-W(\d{2})$/', $w, $wm)) {

            $weekStart = new DateTime();
            $weekStart->setISODate((int)$wm[1], (int)$wm[2]);

            for ($i = 0; $i < 7; $i++) {
                $dates[] = $weekStart->format('Y-m-d');
                $weekStart->modify('+1 day');
            }

        }

    } else { // month

        $genMonth = $_POST['gen_month'] ?? date('Y-m');

        if (preg_match('/^\d{4}-\d{2}$/', $genMonth)) {

            [$y, $m] = explode('-', $genMonth);
            $daysInMonth = cal_days_in_month(CAL_GREGORIAN, (int)$m, (int)$y);

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $dates[] = sprintf('%s-%s-%02d', $y, $m, $d);
            }

        }

    }

    if (empty($dates)) {

        $message = "Please choose a valid date, week, or month.";

    } else {

        $inserted = 0;

        foreach ($dates as $date) {

            $qrToken   = "CCAI_ATTENDANCE_" . $date;
            $qrName    = "Daily Attendance - " . date("F d, Y", strtotime($date));
            $expiresAt = $date . " 23:59:59";

            // Skip any date that already has a code
            $check = mysqli_prepare($conn, "
                SELECT id FROM qr_codes WHERE DATE(expiration_datetime) = ? LIMIT 1
            ");
            mysqli_stmt_bind_param($check, "s", $date);
            mysqli_stmt_execute($check);
            mysqli_stmt_store_result($check);
            $exists = mysqli_stmt_num_rows($check) > 0;
            mysqli_stmt_close($check);

            if ($exists) {
                continue;
            }

            $insert = mysqli_prepare($conn, "
                INSERT INTO qr_codes
                    (qr_token, qr_name, qr_type, location_name, expiration_datetime, status, created_by)
                VALUES
                    (?, ?, 'DAILY_ATTENDANCE', 'Main Campus', ?, 'active', ?)
            ");
            mysqli_stmt_bind_param($insert, "sssi", $qrToken, $qrName, $expiresAt, $adminId);
            mysqli_stmt_execute($insert);
            mysqli_stmt_close($insert);

            $inserted++;

        }

        $rangeLabel = $period === 'day'
            ? date("F d, Y", strtotime($dates[0]))
            : ($period === 'week'
                ? date("M d", strtotime($dates[0])) . " – " . date("M d, Y", strtotime(end($dates)))
                : date("F Y", strtotime($dates[0])));

        $message = $inserted > 0
            ? "$inserted QR code(s) generated for $rangeLabel."
            : "All QR codes for $rangeLabel already existed — nothing new to generate.";

        // Switch the month view to wherever we just generated
        $month = date('Y-m', strtotime($dates[0]));

    }

}

/* ==========================================================
   DEACTIVATE A SINGLE DAY'S QR
   (manual safety switch — e.g. if a code gets leaked/shared)
========================================================== */

if (isset($_POST['deactivate_date'])) {

    $d = $_POST['deactivate_date'];

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {

        $stmt = mysqli_prepare($conn, "UPDATE qr_codes SET status='inactive' WHERE DATE(expiration_datetime) = ?");
        mysqli_stmt_bind_param($stmt, "s", $d);
        mysqli_stmt_execute($stmt);

        $message = "QR code for " . date("F d, Y", strtotime($d)) . " has been deactivated.";
        $month = date('Y-m', strtotime($d));

    }

}

/* ==========================================================
   REACTIVATE A SINGLE DAY'S QR
========================================================== */

if (isset($_POST['reactivate_date'])) {

    $d = $_POST['reactivate_date'];

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {

        $stmt = mysqli_prepare($conn, "UPDATE qr_codes SET status='active' WHERE DATE(expiration_datetime) = ?");
        mysqli_stmt_bind_param($stmt, "s", $d);
        mysqli_stmt_execute($stmt);

        $message = "QR code for " . date("F d, Y", strtotime($d)) . " has been reactivated.";
        $month = date('Y-m', strtotime($d));

    }

}

/* ==========================================================
   TODAY'S QR (hero card)
========================================================== */

$stmt = mysqli_prepare($conn, "SELECT * FROM qr_codes WHERE DATE(expiration_datetime) = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $today);
mysqli_stmt_execute($stmt);
$activeQR = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

/* ==========================================================
   THE SELECTED MONTH'S CODES (table)
========================================================== */

$stmt = mysqli_prepare($conn, "
    SELECT * FROM qr_codes
    WHERE DATE_FORMAT(expiration_datetime, '%Y-%m') = ?
    ORDER BY expiration_datetime ASC
");
mysqli_stmt_bind_param($stmt, "s", $month);
mysqli_stmt_execute($stmt);
$monthCodes = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$prevMonth  = date('Y-m', strtotime($month . '-01 -1 month'));
$nextMonth  = date('Y-m', strtotime($month . '-01 +1 month'));
$monthLabel = date('F Y', strtotime($month . '-01'));

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>QR Codes | CCAI Attendance</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>



    <link
        href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Poppins:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/qr_codes.css">

    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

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

            <a class="active" href="qr_codes.php">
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

        <!-- ======================
             PAGE HEADER
        ====================== -->

        <div class="page-header">

            <div>

                <span class="eyebrow">Access Credential</span>

                <h1>QR Codes</h1>

                <p>

                    Generate attendance QR codes by day, week, or month.
                    Each code is only valid for its own date — teachers
                    can't scan tomorrow's or last week's code by mistake.

                </p>

                <span class="accent-bar"></span>

            </div>

        </div>

        <!-- ======================
             GENERATOR CARD
        ====================== -->

        <div class="generator-card">

            <form method="POST" class="generate-form" id="generateForm">

                <div class="period-toggle">

                    <label>
                        <input type="radio" name="period" value="day">
                        Day
                    </label>

                    <label>
                        <input type="radio" name="period" value="week">
                        Week
                    </label>

                    <label>
                        <input type="radio" name="period" value="month" checked>
                        Month
                    </label>

                </div>

                <input
                    type="date"
                    name="gen_day"
                    class="period-input"
                    data-period="day"
                    value="<?php echo $today; ?>"
                    style="display:none;">

                <input
                    type="week"
                    name="gen_week"
                    class="period-input"
                    data-period="week"
                    style="display:none;">

                <input
                    type="month"
                    name="gen_month"
                    class="period-input"
                    data-period="month"
                    value="<?php echo htmlspecialchars($month); ?>">

                <button
                    class="add-btn"
                    type="submit"
                    name="generate">

                    Generate QR Codes

                </button>

            </form>

        </div>

        <?php if(!empty($message)){ ?>

            <div class="success-message">

                <?php echo $message; ?>

            </div>

        <?php } ?>

            <!-- ======================
             QR CARD
        ====================== -->

        <?php if($activeQR){ ?>

            <div class="qr-card">

                <!-- LEFT SIDE -->

                <div class="qr-preview">

                    <img
                        src="https://api.qrserver.com/v1/create-qr-code/?size=350x350&data=<?php echo urlencode($activeQR['qr_token']); ?>"
                        alt="Daily Attendance QR"
                        crossorigin="anonymous">

                </div>

                <!-- RIGHT SIDE -->

                <div class="qr-details">

                    <span class="badge">

                        DAILY ATTENDANCE

                    </span>

                    <h2>

                        CCAI Attendance QR

                    </h2>

                    <p>

                        This QR code is valid only for
                        <strong><?php echo date("F d, Y"); ?></strong>.
                        Every teacher scans this same QR throughout the day.
                        The attendance system automatically determines whether
                        the scan is for <strong>Time In</strong>,
                        <strong>Break Out</strong>,
                        <strong>Break In</strong>,
                        or <strong>Time Out</strong> based on the teacher's
                        attendance record.

                    </p>

                    <!-- ======================
                         INFO
                    ====================== -->

                    <div class="info-grid">

                        <div class="info-box">

                            <span>Status</span>

                            <strong class="status <?php echo strtolower($activeQR['status']); ?>">

                                <?php echo ucfirst($activeQR['status']); ?>

                            </strong>

                        </div>

                        <div class="info-box">

                            <span>QR Type</span>

                            <strong>

                                Daily Attendance

                            </strong>

                        </div>

                        <div class="info-box">

                            <span>QR Token</span>

                            <strong>

                                <?php echo htmlspecialchars($activeQR['qr_token']); ?>

                            </strong>

                        </div>

                        <div class="info-box">

                            <span>Expires</span>

                            <strong>

                                <?php echo date("F d, Y \a\\t g:i A", strtotime($activeQR['expiration_datetime'])); ?>

                            </strong>

                        </div>

                        <div class="info-box">

                            <span>Location</span>

                            <strong>

                                <?php echo htmlspecialchars($activeQR['location_name'] ?: '—'); ?>

                            </strong>

                        </div>

                    </div>

                    <!-- ======================
                         ACTION BUTTONS
                    ====================== -->

                    <div class="action-buttons">

                        <button
                            type="button"
                            id="downloadQrBtn"
                            class="secondary-btn">

                            Download QR

                        </button>

                        <button
                            type="button"
                            class="add-btn"
                            onclick="window.print()">

                            Print QR

                        </button>

                    </div>

                </div>

            </div>

                <?php } else { ?>

            <!-- ======================
                 EMPTY STATE
            ====================== -->

            <div class="qr-card">

                <div class="empty-state">

                    <h2>

                        No QR Code For Today

                    </h2>

                    <p>

                        Use the generator above to create today's
                        attendance QR code — or a whole week or month
                        at once.

                    </p>

                </div>

            </div>


        <?php } ?>


        <!-- ======================
             MONTH OVERVIEW
        ====================== -->

        <div class="month-panel">

            <div class="month-panel-header">

                <h2>Month Overview</h2>

                <div class="month-nav">

                    <a href="?month=<?php echo $prevMonth; ?>" class="month-nav-btn">&larr;</a>

                    <span><?php echo $monthLabel; ?></span>

                    <a href="?month=<?php echo $nextMonth; ?>" class="month-nav-btn">&rarr;</a>

                </div>

            </div>

            <?php if (empty($monthCodes)) { ?>

                <div class="empty">
                    No QR codes generated for <?php echo $monthLabel; ?> yet.
                </div>

            <?php } else { ?>

            <div class="table-container">

                <table>

                    <thead>

                        <tr>
                            <th>Date</th>
                            <th>Day</th>
                            <th>Preview</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($monthCodes as $row) {

                        $rowDate = date('Y-m-d', strtotime($row['expiration_datetime']));

                        if ($row['status'] === 'inactive') {
                            $label = 'Deactivated';
                            $cls   = 'deactivated';
                        } elseif ($rowDate === $today) {
                            $label = 'Active Today';
                            $cls   = 'today';
                        } elseif ($rowDate > $today) {
                            $label = 'Upcoming';
                            $cls   = 'upcoming';
                        } else {
                            $label = 'Expired';
                            $cls   = 'expired';
                        }

                    ?>

                        <tr>

                            <td><?php echo date("M d, Y", strtotime($rowDate)); ?></td>

                            <td><?php echo date("l", strtotime($rowDate)); ?></td>

                            <td>
                                <img
                                    class="qr-thumb"
                                    src="https://api.qrserver.com/v1/create-qr-code/?size=60x60&data=<?php echo urlencode($row['qr_token']); ?>"
                                    alt="QR for <?php echo htmlspecialchars($rowDate); ?>">
                            </td>

                            <td>
                                <span class="status <?php echo $cls; ?>"><?php echo $label; ?></span>
                            </td>

                            <td class="row-actions">

                                <a
                                    href="https://api.qrserver.com/v1/create-qr-code/?size=1000x1000&data=<?php echo urlencode($row['qr_token']); ?>"
                                    class="secondary-btn small"
                                    target="_blank">
                                    Download
                                </a>

                                <?php if ($row['status'] === 'inactive') { ?>

                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="reactivate_date" value="<?php echo $rowDate; ?>">
                                        <button type="submit" class="secondary-btn small">Reactivate</button>
                                    </form>

                                <?php } else { ?>

                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Deactivate the QR code for <?php echo htmlspecialchars($rowDate); ?>?');">
                                        <input type="hidden" name="deactivate_date" value="<?php echo $rowDate; ?>">
                                        <button type="submit" class="delete-btn small">Deactivate</button>
                                    </form>

                                <?php } ?>

                            </td>

                        </tr>

                    <?php } ?>

                    </tbody>

                </table>

            </div>

            <?php } ?>

        </div>


    </main>

</div>


<script>
    const CCAI_QR_DATE = "<?php echo $today; ?>";
</script>
<script src="../assets/js/dashboard.js"></script>
<script src="../assets/js/qr_codes.js"></script>


</body>

</html>