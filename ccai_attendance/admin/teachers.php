<?php
session_start();
include '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

/* ==========================
   GET TEACHERS
========================== */

$query = "
SELECT
    teachers.id,
    teachers.teacher_id_number,
    teachers.department,
    teachers.status,
    users.full_name,
    users.email
FROM teachers
INNER JOIN users
    ON teachers.user_id = users.id
ORDER BY teachers.id DESC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die(mysqli_error($conn));
}

$teachers = mysqli_fetch_all($result, MYSQLI_ASSOC);

$totalCount    = count($teachers);
$activeCount   = count(array_filter($teachers, fn($t) => strtolower($t['status']) === 'active'));
$inactiveCount = $totalCount - $activeCount;
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Teachers | CCAI Attendance</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="../assets/css/dashboard.css">
<link rel="stylesheet" href="../assets/css/teachers.css">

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

            <a class="active" href="teachers.php">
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

        <div class="page-header">

            <div>

                <span class="eyebrow">Faculty Directory</span>

                <h1>Teachers</h1>

                <p>Manage faculty accounts and information</p>

                <span class="accent-bar"></span>

            </div>

        </div>

        <!-- MINI STATS (same color language as the dashboard cards) -->

        <section class="mini-stats">

            <div class="mini-stat">
                <span class="mini-stat-value stat-total"><?= $totalCount ?></span>
                <span class="mini-stat-label">Total Teachers</span>
            </div>

            <div class="mini-stat">
                <span class="mini-stat-value stat-present"><?= $activeCount ?></span>
                <span class="mini-stat-label">Active</span>
            </div>

            <div class="mini-stat">
                <span class="mini-stat-value stat-inactive"><?= $inactiveCount ?></span>
                <span class="mini-stat-label">Inactive</span>
            </div>

        </section>

        <div class="toolbar">

            <div class="search-wrap">

                <svg class="search-icon" width="19" height="19" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/>
                    <path d="M21 21l-4.3-4.3" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>

                <input
                    type="text"
                    id="searchInput"
                    placeholder="Search teacher..."
                >

            </div>

        </div>

        <div class="table-container">

            <table id="teacherTable">

                <thead>

                    <tr>

                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Teacher ID</th>
                        <th>Department</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Action</th>

                    </tr>

                </thead>

                <tbody>

                <?php if (empty($teachers)) { ?>

                    <tr class="empty-row">
                        <td colspan="7" class="empty">No teachers registered yet.</td>
                    </tr>

                <?php } else { foreach ($teachers as $row) { ?>

                    <tr>

                        <td><?= htmlspecialchars($row['id']) ?></td>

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

                        <td><?= htmlspecialchars($row['email']) ?></td>

                        <td>

                            <span class="status <?= strtolower($row['status']) ?>">

                                <?= htmlspecialchars($row['status']) ?>

                            </span>

                        </td>

                        <td>

                            <a
                                class="delete-btn"
                                href="delete_teacher.php?id=<?= $row['id'] ?>"
                                onclick="return confirm('Delete this teacher?')"
                            >

                                <svg class="icon" viewBox="0 0 24 24" fill="none">

                                    <path
                                        d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />

                                </svg>

                                Delete

                            </a>

                        </td>

                    </tr>

                <?php } } ?>

                </tbody>

            </table>

        </div>

    </main>

</div>

<script src="../assets/js/dashboard.js"></script>
<script src="../assets/js/teachers.js"></script>

</body>
</html>