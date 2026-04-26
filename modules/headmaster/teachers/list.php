<?php
// ============================================================
//  modules/headmaster/teachers/list.php
//  Orodha ya walimu wote — Headmaster anapata list kamili
// ============================================================



ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// ... sehemu nyingine ya code yako chini hapa
define('ALLOWED_ROLES', ['Headmaster']);
require_once __DIR__ . '/../../../includes/auth_check.php';

$db = getDB();

// Pata walimu wote kutoka database
$teachers = $db->query("
    SELECT t.*,
           TIMESTAMPDIFF(YEAR, t.dateOfBirth, CURDATE()) AS age,
           TIMESTAMPDIFF(MONTH, CURDATE(), t.retirementDate) AS monthsLeft,
           (SELECT COUNT(*) FROM AssignTeacherClass atc
            WHERE atc.teacherID = t.teacherID
              AND atc.academicYear = " . CURRENT_ACADEMIC_YEAR . "
              AND atc.status = 'active') AS hasClass,
           (SELECT COUNT(*) FROM TeacherDutySchedule tds
            WHERE tds.teacherID = t.teacherID
              AND CURDATE() BETWEEN tds.startDate AND tds.endDate) AS isTOD
    FROM Teacher t
    ORDER BY t.fullName ASC
")->fetchAll();

// Handle delete request
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    // Angalia kama mwalimu ana dependencies
    $depCheck = $db->prepare("
        SELECT
            (SELECT COUNT(*) FROM TeacherDutySchedule WHERE teacherID = ?) +
            (SELECT COUNT(*) FROM AssignTeacherClass WHERE teacherID = ?) as total
    ");
    $depCheck->execute([$_GET['delete'], $_GET['delete']]);
    $deps = $depCheck->fetchColumn();

    if ($deps > 0) {
        setFlash('error', 'Cannot delete this teacher — they have assigned duties or classes.');
    } else {
        // Futa user account kwanza kisha teacher
        $db->prepare("DELETE FROM Users WHERE referenceID = ? AND role IN ('Teacher','Headmaster')")
           ->execute([$_GET['delete']]);
        $db->prepare("DELETE FROM Teacher WHERE teacherID = ?")
           ->execute([$_GET['delete']]);
        setFlash('success', 'Teacher deleted successfully.');
    }
    redirect(BASE_URL . '/modules/headmaster/teachers/list.php');
}

// Handle toggle status
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $t = $db->prepare("SELECT status FROM Teacher WHERE teacherID = ?");
    $t->execute([$_GET['toggle']]);
    $current   = $t->fetchColumn();
    $newStatus = $current === 'active' ? 'inactive' : 'active';
    $db->prepare("UPDATE Teacher SET status = ? WHERE teacherID = ?")
       ->execute([$newStatus, $_GET['toggle']]);
    setFlash('success', 'Teacher status updated successfully.');
    redirect(BASE_URL . '/modules/headmaster/teachers/list.php');
}

$flash     = getFlash();
$pageTitle = 'Teachers';
require_once __DIR__ . '/../../../includes/page_start.php';
?>

<!-- Kichwa cha ukurasa -->
<div class="page-header">
    <div class="page-header-left">
        <h1>Teachers</h1>
        <p>Manage all teaching staff — <?= count($teachers) ?> total</p>
    </div>
    <div class="page-header-actions">
        <a href="<?= BASE_URL ?>/modules/headmaster/teachers/add.php" class="btn-primary-custom">
            <i class="bi bi-person-plus"></i> Add Teacher
        </a>
    </div>
</div>

<!-- Flash messages -->
<?php if ($flash): ?>
<div class="alert-box <?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
    <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle-fill' : 'exclamation-circle-fill' ?>"></i>
    <div><?= clean($flash['message']) ?></div>
</div>
<?php endif; ?>

<!-- Jedwali la walimu -->
<div class="data-table-wrap">
    <div class="table-toolbar">
        <div class="table-search">
            <i class="bi bi-search"></i>
            <input type="text" placeholder="Search teachers...">
        </div>
        <select class="table-filter" data-col="3">
            <option value="">All Genders</option>
            <option value="Male">Male</option>
            <option value="Female">Female</option>
        </select>
        <select class="table-filter" data-col="7">
            <option value="">All Status</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
        </select>
        <span class="table-count">Showing <?= count($teachers) ?> records</span>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th data-sort>#</th>
                <th data-sort>Full Name</th>
                <th data-sort>Emp. No</th>
                <th data-sort>Gender</th>
                <th data-sort>Phone</th>
                <th data-sort>Age</th>
                <th data-sort>Role</th>
                <th data-sort>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($teachers)): ?>
            <tr>
                <td colspan="9" style="text-align:center;padding:40px;color:var(--muted);">
                    <i class="bi bi-person-badge" style="font-size:36px;display:block;margin-bottom:10px;opacity:0.3;"></i>
                    No teachers found. <a href="<?= BASE_URL ?>/modules/headmaster/teachers/add.php">Add the first teacher</a>
                </td>
            </tr>
            <?php else: ?>
            <?php foreach ($teachers as $i => $t): ?>
            <tr>
                <td style="color:var(--muted);font-size:0.82rem;"><?= $i + 1 ?></td>
                <td>
                    <div class="table-name-cell">
                        <div class="table-avatar"><?= strtoupper(substr($t['fullName'], 0, 1)) ?></div>
                        <div>
                            <span class="t-name"><?= clean($t['fullName']) ?></span>
                            <span class="t-sub"><?= clean($t['email']) ?></span>
                        </div>
                    </div>
                </td>
                <td style="font-weight:600;color:var(--primary);"><?= clean($t['empNo']) ?></td>
                <td><?= clean($t['gender']) ?></td>
                <td style="color:var(--muted);"><?= clean($t['phoneNumber']) ?></td>
                <td>
                    <?php
                    // Onyesha onyo kama umri karibu au imefika
                    $ageClass = '';
                    if ($t['age'] >= 60) $ageClass = 'color:#dc2626;font-weight:600;';
                    elseif ($t['monthsLeft'] <= 6) $ageClass = 'color:#d97706;font-weight:600;';
                    ?>
                    <span style="<?= $ageClass ?>"><?= $t['age'] ?> yrs</span>
                    <?php if ($t['monthsLeft'] <= 6 && $t['monthsLeft'] > 0): ?>
                        <span class="badge-custom badge-warning ms-1" style="font-size:0.62rem;">
                            <?= $t['monthsLeft'] ?>mo left
                        </span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($t['isTOD']): ?>
                        <span class="badge-custom badge-primary">TOD</span>
                    <?php elseif ($t['hasClass']): ?>
                        <span class="badge-custom badge-info">Class Teacher</span>
                    <?php else: ?>
                        <span class="badge-custom badge-secondary">Teacher</span>
                    <?php endif; ?>
                </td>
                <td><?= statusBadge($t['status']) ?></td>
                <td>
                    <div class="table-actions">
                        <a href="<?= BASE_URL ?>/modules/headmaster/teachers/edit.php?id=<?= $t['teacherID'] ?>"
                           class="btn-action" title="Edit">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <a href="<?= BASE_URL ?>/modules/headmaster/teachers/list.php?toggle=<?= $t['teacherID'] ?>"
                           class="btn-action" title="Toggle Status">
                            <i class="bi bi-toggle-<?= $t['status'] === 'active' ? 'on text-success' : 'off' ?>"></i>
                        </a>
                        <a href="<?= BASE_URL ?>/modules/headmaster/teachers/list.php?delete=<?= $t['teacherID'] ?>"
                           class="btn-action danger" title="Delete"
                           data-confirm-delete
                           data-name="<?= clean($t['fullName']) ?>">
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