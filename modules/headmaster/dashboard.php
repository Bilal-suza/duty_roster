<?php
// ============================================================
//  modules/headmaster/dashboard.php
//  Headmaster Dashboard — ukurasa mkuu wa mwalimu mkuu
// ============================================================
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Thibitisha login na role ya Headmaster
requireRole(['Headmaster']);

$db = getDB();

// -------------------------------------------------------
//  Pata takwimu za jumla za mfumo
// -------------------------------------------------------

// Idadi ya walimu wote wanaofanya kazi
$totalTeachers = $db->query("
    SELECT COUNT(*) FROM Teacher WHERE status = 'active'
")->fetchColumn();

// Idadi ya wanafunzi wote waliopo mwaka huu
$totalStudents = $db->query("
    SELECT COUNT(DISTINCT studentID) FROM AssignStudentClass
    WHERE academicYear = " . CURRENT_ACADEMIC_YEAR
)->fetchColumn();

// Idadi ya viongozi wanaofanya kazi mwaka huu
$totalLeaders = $db->query("
    SELECT COUNT(*) FROM StudentLeader
    WHERE status = 'active' AND academicYear = " . CURRENT_ACADEMIC_YEAR
)->fetchColumn();

// Idadi ya madarasa yanayofanya kazi
$totalClasses = $db->query("
    SELECT COUNT(*) FROM Class WHERE status = 'active'
")->fetchColumn();

// -------------------------------------------------------
//  Pata TOD wa wiki hii
// -------------------------------------------------------
$todStmt = $db->query("
    SELECT t.fullName, t.empNo, tds.startDate, tds.endDate, tds.status
    FROM TeacherDutySchedule tds
    JOIN Teacher t ON t.teacherID = tds.teacherID
    WHERE CURDATE() BETWEEN tds.startDate AND tds.endDate
    LIMIT 1
");
$currentTOD = $todStmt->fetch();

// -------------------------------------------------------
//  Takwimu za attendance ya leo
// -------------------------------------------------------
$attendanceToday = $db->query("
    SELECT
        COUNT(*) as total,
        SUM(CASE WHEN sa.status = 'present'   THEN 1 ELSE 0 END) as present,
        SUM(CASE WHEN sa.status = 'absent'    THEN 1 ELSE 0 END) as absent,
        SUM(CASE WHEN sa.status = 'sick'      THEN 1 ELSE 0 END) as sick,
        SUM(CASE WHEN sa.status = 'permitted' THEN 1 ELSE 0 END) as permitted
    FROM StudentAttendance sa
    WHERE sa.date = CURDATE()
")->fetch();

// Hesabu asilimia ya attendance
$attendancePercent = 0;
if ($attendanceToday['total'] > 0) {
    $attendancePercent = round(
        ($attendanceToday['present'] / $attendanceToday['total']) * 100, 1
    );
}

// -------------------------------------------------------
//  Ripoti zinazongoja idhini ya headmaster
// -------------------------------------------------------
$pendingReports = $db->query("
    SELECT COUNT(*) FROM TODDailyReport
    WHERE headmasterApproval = 'pending' AND todSigned = 1
")->fetchColumn();

// -------------------------------------------------------
//  Ratiba ya wiki zijazo 5 za TOD
// -------------------------------------------------------
$upcomingSchedule = $db->query("
    SELECT tds.*, t.fullName, tds.startDate, tds.endDate, tds.status
    FROM TeacherDutySchedule tds
    JOIN Teacher t ON t.teacherID = tds.teacherID
    WHERE tds.endDate >= CURDATE()
    ORDER BY tds.startDate ASC
    LIMIT 5
")->fetchAll();

// -------------------------------------------------------
//  Ripoti 5 za hivi karibuni zinazongoja
// -------------------------------------------------------
$pendingReportsList = $db->query("
    SELECT tdr.*, t.fullName, tdr.date
    FROM TODDailyReport tdr
    JOIN TeacherDutySchedule tds ON tds.dutyScheduleID = tdr.dutyScheduleID
    JOIN Teacher t ON t.teacherID = tds.teacherID
    WHERE tdr.headmasterApproval = 'pending' AND tdr.todSigned = 1
    ORDER BY tdr.date DESC
    LIMIT 5
")->fetchAll();

// -------------------------------------------------------
//  Walimu 5 wa hivi karibuni walioongezwa
// -------------------------------------------------------
$recentTeachers = $db->query("
    SELECT fullName, empNo, gender, status, createdAt
    FROM Teacher
    ORDER BY createdAt DESC
    LIMIT 5
")->fetchAll();

// Flash message kama ipo
$flash = getFlash();

// Scripts za ziada kwa dashboard hii
$extraScripts = ['dashboard.js'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — <?= APP_NAME ?></title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Chart.js kwa grafu -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <!-- Layout CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/layout.css">
    <!-- Dashboard CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/dashboard.css">
</head>
<body>

<div class="app-wrapper">

    <!-- Sidebar -->
    <?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">

        <!-- Header -->
        <?php require_once __DIR__ . '/../../includes/header.php'; ?>

        <!-- Page Content -->
        <div class="page-content">

            <!-- Flash message kama ipo -->
            <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show mb-4" role="alert" style="border-radius:10px;border:none;">
                    <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle' : 'exclamation-circle' ?> me-2"></i>
                    <?= clean($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Kichwa cha ukurasa -->
            <div class="page-header">
                <div class="page-header-left">
                    <h1>Dashboard</h1>
                    <p>Welcome back, <?= clean(explode(' ', currentFullName())[0]) ?>. Here's what's happening today.</p>
                </div>
                <div class="page-header-actions">
                    <a href="<?= BASE_URL ?>/modules/headmaster/schedule/create.php" class="btn-outline-custom">
                        <i class="bi bi-calendar-plus"></i>
                        New Schedule
                    </a>
                    <a href="<?= BASE_URL ?>/modules/headmaster/teachers/add.php" class="btn-primary-custom">
                        <i class="bi bi-person-plus"></i>
                        Add Teacher
                    </a>
                </div>
            </div>

            <!-- ===== STAT CARDS ===== -->
            <div class="stats-grid">

                <!-- Walimu wote -->
                <a href="<?= BASE_URL ?>/modules/headmaster/teachers/list.php" class="stat-card">
                    <div class="stat-icon blue">
                        <i class="bi bi-person-badge"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-label">Total Teachers</div>
                        <div class="stat-value" data-value="<?= $totalTeachers ?>"><?= $totalTeachers ?></div>
                        <span class="stat-trend neutral">
                            <i class="bi bi-people"></i> Active staff
                        </span>
                    </div>
                </a>

                <!-- Wanafunzi wote -->
                <a href="<?= BASE_URL ?>/modules/headmaster/students/list.php" class="stat-card">
                    <div class="stat-icon green">
                        <i class="bi bi-people"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-label">Total Students</div>
                        <div class="stat-value" data-value="<?= $totalStudents ?>"><?= $totalStudents ?></div>
                        <span class="stat-trend neutral">
                            <i class="bi bi-calendar"></i> <?= CURRENT_ACADEMIC_YEAR ?> academic year
                        </span>
                    </div>
                </a>

                <!-- Attendance leo -->
                <div class="stat-card">
                    <div class="stat-icon orange">
                        <i class="bi bi-check2-all"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-label">Today's Attendance</div>
                        <div class="stat-value" data-value="<?= $attendancePercent ?>"><?= $attendancePercent ?>%</div>
                        <span class="stat-trend <?= $attendancePercent >= 80 ? 'up' : 'down' ?>">
                            <i class="bi bi-<?= $attendancePercent >= 80 ? 'arrow-up' : 'arrow-down' ?>"></i>
                            <?= $attendanceToday['present'] ?? 0 ?> present today
                        </span>
                    </div>
                </div>

                <!-- Ripoti zinazongoja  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-->
                <a href="<?= BASE_URL ?>/modules/headmaster/reports/approve_report.php" class="stat-card">
                    <div class="stat-icon purple">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-label">Pending Approvals</div>
                        <div class="stat-value" data-value="<?= $pendingReports ?>"><?= $pendingReports ?></div>
                        <span class="stat-trend <?= $pendingReports > 0 ? 'down' : 'up' ?>">
                            <i class="bi bi-<?= $pendingReports > 0 ? 'exclamation-circle' : 'check-circle' ?>"></i>
                            <?= $pendingReports > 0 ? 'Needs your review' : 'All reports reviewed' ?>
                        </span>
                    </div>
                </a>

            </div><!-- end stats-grid -->

            <!-- ===== QUICK ACTIONS ===== -->
            <div class="quick-actions">
                <a href="<?= BASE_URL ?>/modules/headmaster/schedule/create.php" class="quick-btn">
                    <i class="bi bi-calendar2-plus"></i>
                    <span>Create TOD Schedule</span>
                </a>
                <a href="<?= BASE_URL ?>/modules/headmaster/schedule/assign_leader.php" class="quick-btn">
                    <i class="bi bi-person-check"></i>
                    <span>Assign Leaders</span>
                </a>
                <a href="<?= BASE_URL ?>/modules/headmaster/reports/approve_report.php" class="quick-btn">
                    <i class="bi bi-check2-square"></i>
                    <span>Review Reports</span>
                </a>
                <a href="<?= BASE_URL ?>/modules/headmaster/teachers/add.php" class="quick-btn">
                    <i class="bi bi-person-plus"></i>
                    <span>Add Teacher</span>
                </a>
                <a href="<?= BASE_URL ?>/modules/headmaster/students/add.php" class="quick-btn">
                    <i class="bi bi-people"></i>
                    <span>Add Student</span>
                </a>
                <a href="<?= BASE_URL ?>/pdf/generate_schedule.php" class="quick-btn">
                    <i class="bi bi-file-earmark-pdf"></i>
                    <span>Export PDF</span>
                </a>
            </div>

            <!-- ===== CHARTS ROW ===== -->
            <div class="charts-row">

                <!-- Grafu ya attendance ya wiki hii -->
                <div class="card-custom">
                    <div class="card-header-custom">
                        <h5><i class="bi bi-graph-up me-2" style="color:var(--primary-light)"></i>Attendance Overview — This Week</h5>
                        <div class="d-flex gap-2">
                            <a href="<?= BASE_URL ?>/pdf/generate_attendance.php" class="btn-outline-custom" style="font-size:0.78rem;padding:6px 12px;">
                                <i class="bi bi-file-earmark-pdf"></i> Export
                            </a>
                        </div>
                    </div>
                    <div class="card-body-custom">
                        <!-- Canvas ya Chart.js -->
                        <div style="height: 280px; position:relative;">
                            <canvas id="attendanceChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Hali ya leo — TOD na takwimu -->
                <div class="today-card">
                    <div class="today-title">Today's Status</div>
                    <div class="today-date"><?= date('l, F j, Y') ?></div>

                    <!-- TOD wa leo -->
                    <div class="tod-today">
                        <div class="tod-label">Teacher on Duty</div>
                        <?php if ($currentTOD): ?>
                            <div class="tod-name"><?= clean($currentTOD['fullName']) ?></div>
                            <div class="tod-week">
                                <?= formatDate($currentTOD['startDate']) ?> — <?= formatDate($currentTOD['endDate']) ?>
                            </div>
                        <?php else: ?>
                            <div class="tod-name" style="color:rgba(255,255,255,0.5)">No TOD assigned</div>
                            <div class="tod-week">
                                <a href="<?= BASE_URL ?>/modules/headmaster/schedule/create.php"
                                   style="color:var(--accent);font-size:0.75rem;">Assign now →</a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Takwimu za leo -->
                    <div class="today-stats">
                        <div class="today-stat-item">
                            <span class="t-value"><?= $attendanceToday['present'] ?? 0 ?></span>
                            <div class="t-label">Present</div>
                        </div>
                        <div class="today-stat-item">
                            <span class="t-value"><?= $attendanceToday['absent'] ?? 0 ?></span>
                            <div class="t-label">Absent</div>
                        </div>
                        <div class="today-stat-item">
                            <span class="t-value"><?= $attendanceToday['sick'] ?? 0 ?></span>
                            <div class="t-label">Sick</div>
                        </div>
                        <div class="today-stat-item">
                            <span class="t-value"><?= $attendanceToday['permitted'] ?? 0 ?></span>
                            <div class="t-label">Permitted</div>
                        </div>
                    </div>

                    <!-- Attendance percentage bar -->
                    <div class="attendance-bar-wrap">
                        <div class="bar-label">
                            <span>Attendance Rate</span>
                            <span><?= $attendancePercent ?>%</span>
                        </div>
                        <div class="att-bar">
                            <div class="att-bar-fill" data-percentage="<?= $attendancePercent ?>" style="width:0%"></div>
                        </div>
                    </div>

                </div><!-- end today-card -->

            </div><!-- end charts-row -->

            <!-- ===== BOTTOM ROW ===== -->
            <div class="bottom-row">

                <!-- Ratiba ya TOD zijazo -->
                <div class="card-custom">
                    <div class="card-header-custom">
                        <h5><i class="bi bi-calendar2-week me-2" style="color:var(--primary-light)"></i>Upcoming TOD Schedule</h5>
                        <a href="<?= BASE_URL ?>/modules/headmaster/schedule/list.php" class="btn-outline-custom" style="font-size:0.78rem;padding:6px 12px;">
                            View All
                        </a>
                    </div>
                    <div class="card-body-custom">
                        <div class="schedule-list">
                            <?php if (empty($upcomingSchedule)): ?>
                                <div style="text-align:center;padding:24px;color:var(--muted);font-size:0.875rem;">
                                    <i class="bi bi-calendar-x" style="font-size:32px;display:block;margin-bottom:8px;opacity:0.4;"></i>
                                    No schedule created yet
                                </div>
                            <?php else: ?>
                                <?php foreach ($upcomingSchedule as $i => $sch):
                                    $isCurrent = (strtotime($sch['startDate']) <= time() && time() <= strtotime($sch['endDate']));
                                ?>
                                <div class="schedule-item <?= $isCurrent ? 'current' : '' ?>">
                                    <div class="schedule-week <?= $isCurrent ? 'current' : '' ?>">
                                        W<?= $i + 1 ?>
                                    </div>
                                    <div class="schedule-info">
                                        <div class="s-name"><?= clean($sch['fullName']) ?></div>
                                        <div class="s-date">
                                            <?= date('M j', strtotime($sch['startDate'])) ?> —
                                            <?= date('M j, Y', strtotime($sch['endDate'])) ?>
                                        </div>
                                    </div>
                                    <?= statusBadge($sch['status']) ?>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Ripoti zinazongoja idhini -->
                <div class="card-custom">
                    <div class="card-header-custom">
                        <h5>
                            <i class="bi bi-hourglass-split me-2" style="color:var(--accent)"></i>
                            Pending Reports
                            <?php if ($pendingReports > 0): ?>
                                <span class="badge-custom badge-warning ms-2"><?= $pendingReports ?> pending</span>
                            <?php endif; ?>
                        </h5>
                        <a href="<?= BASE_URL ?>/modules/headmaster/reports/approve_report.php" class="btn-outline-custom" style="font-size:0.78rem;padding:6px 12px;">
                            View All
                        </a>
                    </div>
                    <div class="card-body-custom">
                        <div class="pending-list">
                            <?php if (empty($pendingReportsList)): ?>
                                <div style="text-align:center;padding:24px;color:var(--muted);font-size:0.875rem;">
                                    <i class="bi bi-check-circle" style="font-size:32px;display:block;margin-bottom:8px;color:#059669;opacity:0.6;"></i>
                                    All reports have been reviewed
                                </div>
                            <?php else: ?>
                                <?php foreach ($pendingReportsList as $report): ?>
                                <div class="pending-item">
                                    <div class="pending-dot"></div>
                                    <div class="pending-info">
                                        <div class="p-title"><?= clean($report['fullName']) ?>'s Report</div>
                                        <div class="p-sub"><?= formatDate($report['date']) ?></div>
                                    </div>
                                    <a href="<?= BASE_URL ?>/modules/headmaster/reports/approve_report.php?id=<?= $report['reportID'] ?>"
                                       class="btn-review">Review</a>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            </div><!-- end bottom-row -->

            <!-- ===== RECENTLY ADDED TEACHERS ===== -->
            <div class="card-custom">
                <div class="card-header-custom">
                    <h5><i class="bi bi-person-badge me-2" style="color:var(--primary-light)"></i>Recently Added Teachers</h5>
                    <a href="<?= BASE_URL ?>/modules/headmaster/teachers/list.php" class="btn-outline-custom" style="font-size:0.78rem;padding:6px 12px;">
                        View All
                    </a>
                </div>
                <div class="card-body-custom" style="padding:0;">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>Full Name</th>
                                <th>Emp. No</th>
                                <th>Gender</th>
                                <th>Date Added</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentTeachers)): ?>
                                <tr>
                                    <td colspan="5" style="text-align:center;padding:24px;color:var(--muted);">
                                        No teachers added yet
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentTeachers as $teacher): ?>
                                <tr>
                                    <td>
                                        <div style="display:flex;align-items:center;gap:10px;">
                                            <div style="width:32px;height:32px;background:var(--bg-main);border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.75rem;color:var(--primary);flex-shrink:0;">
                                                <?= strtoupper(substr($teacher['fullName'], 0, 1)) ?>
                                            </div>
                                            <span style="font-weight:600;"><?= clean($teacher['fullName']) ?></span>
                                        </div>
                                    </td>
                                    <td style="color:var(--muted);font-size:0.82rem;"><?= clean($teacher['empNo']) ?></td>
                                    <td><?= clean($teacher['gender']) ?></td>
                                    <td style="color:var(--muted);font-size:0.82rem;"><?= formatDate($teacher['createdAt']) ?></td>
                                    <td><?= statusBadge($teacher['status']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div><!-- end page-content -->

    </div><!-- end main-content -->
</div><!-- end app-wrapper -->

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/layout.js"></script>
<script src="<?= BASE_URL ?>/assets/js/dashboard.js"></script>

</body>
</html>
