<?php
// ============================================================
//  modules/headmaster/reports/duties.php
//  Ripoti ya duty performance — jinsi duties zilivyotekelezwa
// ============================================================
define('ALLOWED_ROLES', ['Headmaster']);
require_once __DIR__ . '/../../../includes/auth_check.php';

$db = getDB();

// Filters
$filterTerm = clean($_GET['term'] ?? '');
$filterYear = (int)($_GET['year'] ?? CURRENT_ACADEMIC_YEAR);

// Pata muhtasari wa duties kwa kila TOD
$sql = "
    SELECT
        t.fullName AS todName,
        t.empNo,
        tds.term,
        tds.startDate,
        tds.endDate,
        tds.dutyScheduleID,
        COUNT(DISTINCT tdr.reportID) AS totalReports,
        SUM(CASE WHEN tdr.headmasterApproval = 'approved'  THEN 1 ELSE 0 END) AS approved,
        SUM(CASE WHEN tdr.headmasterApproval = 'rejected'  THEN 1 ELSE 0 END) AS rejected,
        SUM(CASE WHEN tdr.headmasterApproval = 'pending'   THEN 1 ELSE 0 END) AS pending,
        COUNT(DISTINCT ald.assignLeaderDutyID) AS totalDuties,
        SUM(CASE WHEN dp.progressStatus = 'completed' THEN 1 ELSE 0 END) AS completedDuties,
        SUM(CASE WHEN dp.progressStatus = 'pending'   THEN 1 ELSE 0 END) AS pendingDuties
    FROM TeacherDutySchedule tds
    JOIN Teacher t ON t.teacherID = tds.teacherID
    LEFT JOIN TODDailyReport tdr ON tdr.dutyScheduleID = tds.dutyScheduleID
    LEFT JOIN AssignLeader al ON al.dutyScheduleID = tds.dutyScheduleID
    LEFT JOIN AssignLeaderDuty ald ON ald.assignLeaderID = al.assignLeaderID
    LEFT JOIN DutyProgress dp ON dp.assignLeaderDutyID = ald.assignLeaderDutyID
    WHERE tds.academicYear = ?
";
$params = [$filterYear];

if ($filterTerm) {
    $sql     .= " AND tds.term = ?";
    $params[] = $filterTerm;
}

$sql .= " GROUP BY tds.dutyScheduleID ORDER BY tds.startDate ASC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$performanceData = $stmt->fetchAll();

// Pata muhtasari wa duties per type
$dutyStats = $db->prepare("
    SELECT
        d.dutyName,
        COUNT(ald.assignLeaderDutyID) AS totalAssigned,
        SUM(CASE WHEN dp.progressStatus = 'completed' THEN 1 ELSE 0 END) AS completed,
        SUM(CASE WHEN dp.progressStatus = 'pending'   THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN dp.approvedStatus = 'accepted'  THEN 1 ELSE 0 END) AS accepted,
        SUM(CASE WHEN dp.approvedStatus = 'rejected'  THEN 1 ELSE 0 END) AS rejectedByTOD
    FROM Duty d
    LEFT JOIN AssignLeaderDuty ald ON ald.dutyID = d.dutyID
    LEFT JOIN DutyProgress dp ON dp.assignLeaderDutyID = ald.assignLeaderDutyID
    LEFT JOIN AssignLeader al ON al.assignLeaderID = ald.assignLeaderID
    LEFT JOIN TeacherDutySchedule tds ON tds.dutyScheduleID = al.dutyScheduleID
    WHERE tds.academicYear = ? OR tds.academicYear IS NULL
    GROUP BY d.dutyID
    ORDER BY totalAssigned DESC
");
$dutyStats->execute([$filterYear]);
$dutyStats = $dutyStats->fetchAll();

// Grand totals
$totalApproved  = array_sum(array_column($performanceData, 'approved'));
$totalRejected  = array_sum(array_column($performanceData, 'rejected'));
$totalPending   = array_sum(array_column($performanceData, 'pending'));
$totalReports   = array_sum(array_column($performanceData, 'totalReports'));
$totalCompleted = array_sum(array_column($performanceData, 'completedDuties'));
$totalDuties    = array_sum(array_column($performanceData, 'totalDuties'));
$approvalRate   = $totalReports > 0 ? round(($totalApproved / $totalReports) * 100, 1) : 0;
$completionRate = $totalDuties  > 0 ? round(($totalCompleted / $totalDuties)  * 100, 1) : 0;

$pageTitle    = 'Duty Performance Report';
$extraScripts = ['dashboard.js'];
$chartJS      = true;
require_once __DIR__ . '/../../../includes/page_start.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Duty Performance Report</h1>
        <p>Overview of how duties have been performed — <?= $filterYear ?></p>
    </div>
    <div class="page-header-actions">
        <a href="<?= BASE_URL ?>/pdf/generate_schedule.php?year=<?= $filterYear ?>&term=<?= urlencode($filterTerm) ?>"
           class="btn-primary-custom" target="_blank">
            <i class="bi bi-file-earmark-pdf"></i> Export PDF
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card-custom" style="padding:16px 20px;margin-bottom:20px;">
    <form method="GET" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
        <div class="fg" style="margin:0;">
            <label>Academic Year</label>
            <select name="year" style="padding:9px 12px;">
                <?php for ($y = date('Y'); $y >= date('Y') - 3; $y--): ?>
                <option value="<?= $y ?>" <?= $filterYear == $y ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="fg" style="margin:0;">
            <label>Term</label>
            <select name="term" style="padding:9px 12px;">
                <option value="">All Terms</option>
                <option value="Term 1" <?= $filterTerm === 'Term 1' ? 'selected' : '' ?>>Term 1</option>
                <option value="Term 2" <?= $filterTerm === 'Term 2' ? 'selected' : '' ?>>Term 2</option>
            </select>
        </div>
        <button type="submit" class="btn-primary-custom">
            <i class="bi bi-search"></i> Filter
        </button>
        <a href="?" class="btn-outline-custom">Reset</a>
    </form>
</div>

<!-- Summary stat cards -->
<div class="stats-grid" style="margin-bottom:24px;">
    <div class="stat-card" style="cursor:default;">
        <div class="stat-icon blue"><i class="bi bi-journal-text"></i></div>
        <div class="stat-info">
            <div class="stat-label">Total Reports</div>
            <div class="stat-value"><?= $totalReports ?></div>
            <span class="stat-trend neutral"><i class="bi bi-file-text"></i> submitted</span>
        </div>
    </div>
    <div class="stat-card" style="cursor:default;">
        <div class="stat-icon green"><i class="bi bi-check-circle"></i></div>
        <div class="stat-info">
            <div class="stat-label">Approved Reports</div>
            <div class="stat-value"><?= $totalApproved ?></div>
            <span class="stat-trend up"><i class="bi bi-arrow-up"></i> <?= $approvalRate ?>% approval rate</span>
        </div>
    </div>
    <div class="stat-card" style="cursor:default;">
        <div class="stat-icon orange"><i class="bi bi-list-task"></i></div>
        <div class="stat-info">
            <div class="stat-label">Duties Completed</div>
            <div class="stat-value"><?= $totalCompleted ?></div>
            <span class="stat-trend up"><i class="bi bi-arrow-up"></i> <?= $completionRate ?>% completion</span>
        </div>
    </div>
    <div class="stat-card" style="cursor:default;">
        <div class="stat-icon red"><i class="bi bi-x-circle"></i></div>
        <div class="stat-info">
            <div class="stat-label">Rejected Reports</div>
            <div class="stat-value"><?= $totalRejected ?></div>
            <span class="stat-trend <?= $totalRejected > 0 ? 'down' : 'up' ?>">
                <i class="bi bi-<?= $totalRejected > 0 ? 'exclamation-circle' : 'check-circle' ?>"></i>
                <?= $totalRejected > 0 ? 'Need attention' : 'None rejected' ?>
            </span>
        </div>
    </div>
</div>

<!-- Charts row -->
<div style="display:grid;grid-template-columns:1fr 320px;gap:20px;margin-bottom:24px;">

    <!-- Report approval chart -->
    <div class="card-custom">
        <div class="card-header-custom">
            <h5><i class="bi bi-bar-chart me-2" style="color:var(--primary-light);"></i>Reports by TOD</h5>
        </div>
        <div class="card-body-custom">
            <div style="height:260px;position:relative;">
                <canvas id="todReportsChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Duty completion doughnut -->
    <div class="card-custom">
        <div class="card-header-custom">
            <h5><i class="bi bi-pie-chart me-2" style="color:var(--primary-light);"></i>Duty Status</h5>
        </div>
        <div class="card-body-custom">
            <div style="height:200px;position:relative;">
                <canvas id="dutyStatusChart"></canvas>
            </div>
            <div style="text-align:center;margin-top:12px;">
                <div style="font-family:'Sora',sans-serif;font-size:1.5rem;font-weight:700;color:var(--primary);"><?= $completionRate ?>%</div>
                <div style="font-size:0.75rem;color:var(--muted);">Completion Rate</div>
            </div>
        </div>
    </div>

</div>

<!-- TOD Performance table -->
<div class="data-table-wrap" style="margin-bottom:24px;">
    <div class="table-toolbar">
        <h5 style="margin:0;font-size:0.95rem;font-weight:700;">
            <i class="bi bi-person-badge me-2" style="color:var(--primary-light);"></i>
            Performance by TOD
        </h5>
        <div class="table-search">
            <i class="bi bi-search"></i>
            <input type="text" placeholder="Search teacher...">
        </div>
        <span class="table-count">Showing <?= count($performanceData) ?> records</span>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>#</th>
                <th data-sort>Teacher</th>
                <th data-sort>Term</th>
                <th data-sort>Period</th>
                <th style="text-align:center;">Reports</th>
                <th style="text-align:center;">Approved</th>
                <th style="text-align:center;">Rejected</th>
                <th style="text-align:center;">Pending</th>
                <th style="text-align:center;">Duties Done</th>
                <th style="text-align:center;">Rate</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($performanceData)): ?>
            <tr>
                <td colspan="10" style="text-align:center;padding:40px;color:var(--muted);">
                    No performance data found for <?= $filterYear ?>
                    <?= $filterTerm ? "— $filterTerm" : '' ?>
                </td>
            </tr>
            <?php else: ?>
            <?php foreach ($performanceData as $i => $row):
                $rate = $row['totalReports'] > 0
                    ? round(($row['approved'] / $row['totalReports']) * 100)
                    : 0;
                $rateColor = $rate >= 80 ? '#059669' : ($rate >= 50 ? '#d97706' : '#dc2626');
            ?>
            <tr>
                <td style="color:var(--muted);"><?= $i + 1 ?></td>
                <td>
                    <div class="table-name-cell">
                        <div class="table-avatar"><?= strtoupper(substr($row['todName'], 0, 1)) ?></div>
                        <div>
                            <span class="t-name"><?= clean($row['todName']) ?></span>
                            <span class="t-sub"><?= clean($row['empNo']) ?></span>
                        </div>
                    </div>
                </td>
                <td><span class="badge-custom badge-primary"><?= clean($row['term']) ?></span></td>
                <td style="font-size:0.8rem;color:var(--muted);">
                    <?= date('M j', strtotime($row['startDate'])) ?> —
                    <?= date('M j', strtotime($row['endDate'])) ?>
                </td>
                <td style="text-align:center;font-weight:600;"><?= $row['totalReports'] ?></td>
                <td style="text-align:center;">
                    <span class="badge-custom badge-success"><?= $row['approved'] ?></span>
                </td>
                <td style="text-align:center;">
                    <?php if ($row['rejected'] > 0): ?>
                        <span class="badge-custom badge-danger"><?= $row['rejected'] ?></span>
                    <?php else: ?>
                        <span style="color:var(--muted);">0</span>
                    <?php endif; ?>
                </td>
                <td style="text-align:center;">
                    <?php if ($row['pending'] > 0): ?>
                        <span class="badge-custom badge-warning"><?= $row['pending'] ?></span>
                    <?php else: ?>
                        <span style="color:var(--muted);">0</span>
                    <?php endif; ?>
                </td>
                <td style="text-align:center;">
                    <?= $row['completedDuties'] ?> / <?= $row['totalDuties'] ?>
                </td>
                <td style="text-align:center;">
                    <div style="display:flex;align-items:center;gap:8px;justify-content:center;">
                        <div style="width:50px;height:6px;background:var(--border);border-radius:10px;overflow:hidden;">
                            <div style="width:<?= $rate ?>%;height:100%;background:<?= $rateColor ?>;border-radius:10px;"></div>
                        </div>
                        <span style="font-weight:700;color:<?= $rateColor ?>;font-size:0.8rem;"><?= $rate ?>%</span>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Duty type breakdown -->
<div class="data-table-wrap">
    <div class="table-toolbar">
        <h5 style="margin:0;font-size:0.95rem;font-weight:700;">
            <i class="bi bi-list-task me-2" style="color:var(--primary-light);"></i>
            Performance by Duty Type
        </h5>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>#</th>
                <th data-sort>Duty Name</th>
                <th style="text-align:center;">Total Assigned</th>
                <th style="text-align:center;">Completed</th>
                <th style="text-align:center;">Pending</th>
                <th style="text-align:center;">Accepted by TOD</th>
                <th style="text-align:center;">Completion Rate</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($dutyStats)): ?>
            <tr>
                <td colspan="7" style="text-align:center;padding:32px;color:var(--muted);">No duty data available</td>
            </tr>
            <?php else: ?>
            <?php foreach ($dutyStats as $i => $d):
                $dRate = $d['totalAssigned'] > 0
                    ? round(($d['completed'] / $d['totalAssigned']) * 100)
                    : 0;
            ?>
            <tr>
                <td style="color:var(--muted);"><?= $i + 1 ?></td>
                <td style="font-weight:600;"><?= clean($d['dutyName']) ?></td>
                <td style="text-align:center;"><?= $d['totalAssigned'] ?: '—' ?></td>
                <td style="text-align:center;">
                    <span class="badge-custom badge-success"><?= $d['completed'] ?: 0 ?></span>
                </td>
                <td style="text-align:center;">
                    <?php if ($d['pending'] > 0): ?>
                        <span class="badge-custom badge-warning"><?= $d['pending'] ?></span>
                    <?php else: ?>
                        <span style="color:var(--muted);">0</span>
                    <?php endif; ?>
                </td>
                <td style="text-align:center;">
                    <span class="badge-custom badge-info"><?= $d['accepted'] ?: 0 ?></span>
                </td>
                <td style="text-align:center;">
                    <div style="display:flex;align-items:center;gap:8px;justify-content:center;">
                        <div style="width:60px;height:6px;background:var(--border);border-radius:10px;overflow:hidden;">
                            <div style="width:<?= $dRate ?>%;height:100%;background:<?= $dRate >= 80 ? '#059669' : ($dRate >= 50 ? '#d97706' : '#94a3b8') ?>;border-radius:10px;"></div>
                        </div>
                        <span style="font-weight:700;font-size:0.8rem;color:var(--muted);"><?= $dRate ?>%</span>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
// Chart data kwa JS
$todNames    = json_encode(array_map(fn($r) => $r['todName'], $performanceData));
$approvedArr = json_encode(array_map(fn($r) => (int)$r['approved'],  $performanceData));
$rejectedArr = json_encode(array_map(fn($r) => (int)$r['rejected'],  $performanceData));
$pendingArr  = json_encode(array_map(fn($r) => (int)$r['pending'],   $performanceData));

$inlineScript = <<<JS
document.addEventListener('DOMContentLoaded', function () {

    // Bar chart ya TOD reports
    const todCtx = document.getElementById('todReportsChart');
    if (todCtx) {
        new Chart(todCtx, {
            type: 'bar',
            data: {
                labels: {$todNames},
                datasets: [
                    { label: 'Approved', data: {$approvedArr}, backgroundColor: '#059669', borderRadius: 4 },
                    { label: 'Rejected', data: {$rejectedArr}, backgroundColor: '#dc2626', borderRadius: 4 },
                    { label: 'Pending',  data: {$pendingArr},  backgroundColor: '#f0a500', borderRadius: 4 }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { font: { family: 'Plus Jakarta Sans', size: 11 }, usePointStyle: true } }
                },
                scales: {
                    x: { stacked: true, grid: { display: false }, ticks: { font: { family: 'Plus Jakarta Sans', size: 10 } } },
                    y: { stacked: true, grid: { color: 'rgba(0,0,0,0.04)' }, ticks: { font: { family: 'Plus Jakarta Sans', size: 11 } } }
                }
            }
        });
    }

    // Doughnut chart ya duty status
    const dutyCtx = document.getElementById('dutyStatusChart');
    if (dutyCtx) {
        new Chart(dutyCtx, {
            type: 'doughnut',
            data: {
                labels: ['Completed', 'Pending'],
                datasets: [{ data: [{$totalCompleted}, {$totalDuties} - {$totalCompleted}], backgroundColor: ['#059669','#e2e8f0'], borderWidth: 0 }]
            },
            options: {
                responsive: true, maintainAspectRatio: false, cutout: '75%',
                plugins: { legend: { position: 'bottom', labels: { font: { family: 'Plus Jakarta Sans', size: 11 }, usePointStyle: true } } }
            }
        });
    }
});
JS;
?>
<?php require_once __DIR__ . '/../../../includes/page_end.php'; ?>