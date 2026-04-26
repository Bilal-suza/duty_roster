<?php
// ============================================================
//  modules/headmaster/schedule/list.php
//  Angalia na simamia ratiba ya TOD — Term 1 na Term 2
// ============================================================
define('ALLOWED_ROLES', ['Headmaster']);
require_once __DIR__ . '/../../../includes/auth_check.php';

$db = getDB();

// Filter kwa term
$filterTerm = clean($_GET['term'] ?? '');
$filterYear = (int)($_GET['year'] ?? CURRENT_ACADEMIC_YEAR);

$sql = "
    SELECT tds.*, t.fullName, t.empNo,
           (SELECT COUNT(*) FROM AssignLeader al
            WHERE al.dutyScheduleID = tds.dutyScheduleID AND al.status = 'active') AS leadersAssigned,
           (SELECT COUNT(*) FROM TODDailyReport tdr
            WHERE tdr.dutyScheduleID = tds.dutyScheduleID
              AND tdr.headmasterApproval = 'pending') AS pendingReports
    FROM TeacherDutySchedule tds
    JOIN Teacher t ON t.teacherID = tds.teacherID
    WHERE tds.academicYear = ?
";
$params = [$filterYear];

if ($filterTerm) {
    $sql    .= " AND tds.term = ?";
    $params[] = $filterTerm;
}
$sql .= " ORDER BY tds.startDate ASC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$schedules = $stmt->fetchAll();

// Delete schedule
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    // Angalia kama ina data
    $deps = $db->prepare("SELECT COUNT(*) FROM AssignLeader WHERE dutyScheduleID = ?");
    $deps->execute([$_GET['delete']]);
    if ($deps->fetchColumn() > 0) {
        setFlash('error', 'Cannot delete — this schedule has leaders assigned to it.');
    } else {
        $db->prepare("DELETE FROM TeacherDutySchedule WHERE dutyScheduleID = ?")
           ->execute([$_GET['delete']]);
        setFlash('success', 'Schedule deleted successfully.');
    }
    redirect(BASE_URL . '/modules/headmaster/schedule/list.php');
}

$flash     = getFlash();
$pageTitle = 'TOD Schedule';
require_once __DIR__ . '/../../../includes/page_start.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>TOD Schedule</h1>
        <p>Teacher on Duty rotation schedule — <?= $filterYear ?></p>
    </div>
    <div class="page-header-actions">
        <a href="<?= BASE_URL ?>/modules/headmaster/schedule/create.php" class="btn-primary-custom">
            <i class="bi bi-calendar-plus"></i> Create Schedule
        </a>
    </div>
</div>

<?php if ($flash): ?>
<div class="alert-box <?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
    <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle-fill' : 'exclamation-circle-fill' ?>"></i>
    <div><?= clean($flash['message']) ?></div>
</div>
<?php endif; ?>

<!-- Filters -->
<div style="display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap;">
    <a href="?year=<?= $filterYear ?>"
       class="btn-outline-custom <?= !$filterTerm ? 'btn-primary-custom' : '' ?>" style="font-size:0.82rem;padding:7px 14px;">
        All Terms
    </a>
    <a href="?year=<?= $filterYear ?>&term=Term+1"
       class="btn-outline-custom <?= $filterTerm === 'Term 1' ? 'btn-primary-custom' : '' ?>" style="font-size:0.82rem;padding:7px 14px;">
        Term 1
    </a>
    <a href="?year=<?= $filterYear ?>&term=Term+2"
       class="btn-outline-custom <?= $filterTerm === 'Term 2' ? 'btn-primary-custom' : '' ?>" style="font-size:0.82rem;padding:7px 14px;">
        Term 2
    </a>
</div>

<!-- Schedule table -->
<div class="data-table-wrap">
    <div class="table-toolbar">
        <div class="table-search">
            <i class="bi bi-search"></i>
            <input type="text" placeholder="Search teachers...">
        </div>
        <span class="table-count">Showing <?= count($schedules) ?> records</span>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>#</th>
                <th data-sort>Teacher</th>
                <th data-sort>Term</th>
                <th data-sort>Start Date</th>
                <th data-sort>End Date</th>
                <th>Leaders</th>
                <th>Pending Reports</th>
                <th data-sort>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($schedules)): ?>
            <tr>
                <td colspan="9" style="text-align:center;padding:40px;color:var(--muted);">
                    <i class="bi bi-calendar-x" style="font-size:36px;display:block;margin-bottom:10px;opacity:0.3;"></i>
                    No schedules found.
                    <a href="<?= BASE_URL ?>/modules/headmaster/schedule/create.php">Create the first schedule</a>
                </td>
            </tr>
            <?php else: ?>
            <?php foreach ($schedules as $i => $s):
                $isCurrent = (strtotime($s['startDate']) <= time() && time() <= strtotime($s['endDate']));
            ?>
            <tr <?= $isCurrent ? 'style="background:rgba(37,99,168,0.04);"' : '' ?>>
                <td style="color:var(--muted);"><?= $i + 1 ?></td>
                <td>
                    <div class="table-name-cell">
                        <div class="table-avatar"><?= strtoupper(substr($s['fullName'], 0, 1)) ?></div>
                        <div>
                            <span class="t-name"><?= clean($s['fullName']) ?></span>
                            <span class="t-sub"><?= clean($s['empNo']) ?></span>
                        </div>
                    </div>
                </td>
                <td><span class="badge-custom badge-primary"><?= clean($s['term']) ?></span></td>
                <td><?= formatDate($s['startDate']) ?></td>
                <td><?= formatDate($s['endDate']) ?></td>
                <td>
                    <?php if ($s['leadersAssigned'] > 0): ?>
                        <span class="badge-custom badge-success"><?= $s['leadersAssigned'] ?> assigned</span>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/modules/headmaster/schedule/assign_leader.php?id=<?= $s['dutyScheduleID'] ?>"
                           style="font-size:0.78rem;color:var(--accent);">Assign now →</a>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($s['pendingReports'] > 0): ?>
                        <span class="badge-custom badge-warning"><?= $s['pendingReports'] ?> pending</span>
                    <?php else: ?>
                        <span style="color:var(--muted);font-size:0.78rem;">None</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($isCurrent): ?>
                        <span class="badge-custom badge-success">Current TOD</span>
                    <?php else: ?>
                        <?= statusBadge($s['status']) ?>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="table-actions">
                        <a href="<?= BASE_URL ?>/modules/headmaster/schedule/assign_leader.php?id=<?= $s['dutyScheduleID'] ?>"
                           class="btn-action" title="Assign Leaders">
                            <i class="bi bi-people"></i>
                        </a>
                        <a href="?delete=<?= $s['dutyScheduleID'] ?>"
                           class="btn-action danger" title="Delete"
                           data-confirm-delete data-name="<?= clean($s['fullName']) ?>'s schedule">
                            <i class="bi bi-trash"></i>
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../../../includes/page_end.php'; ?>