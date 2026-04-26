<?php
// ============================================================
//  modules/headmaster/students/list.php
//  Orodha ya wanafunzi wote wa shule
// ============================================================
define('ALLOWED_ROLES', ['Headmaster']);
require_once __DIR__ . '/../../../includes/auth_check.php';

$db = getDB();

// Pata wanafunzi wote na darasa lao la mwaka huu
$students = $db->query("
    SELECT s.*,
           TIMESTAMPDIFF(YEAR, s.dateOfBirth, CURDATE()) AS age,
           c.className, c.letter
    FROM Student s
    LEFT JOIN AssignStudentClass asc2 ON asc2.studentID = s.studentID
        AND asc2.academicYear = " . CURRENT_ACADEMIC_YEAR . "
    LEFT JOIN Class c ON c.classID = asc2.classID
    ORDER BY c.className, c.letter, s.fullName
")->fetchAll();

// Delete student
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $db->prepare("DELETE FROM Student WHERE studentID = ?")->execute([$_GET['delete']]);
    setFlash('success', 'Student deleted successfully.');
    redirect(BASE_URL . '/modules/headmaster/students/list.php');
}

$flash     = getFlash();
$pageTitle = 'Students';
require_once __DIR__ . '/../../../includes/page_start.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Students</h1>
        <p>All registered students — <?= count($students) ?> total for <?= CURRENT_ACADEMIC_YEAR ?></p>
    </div>
    <div class="page-header-actions">
        <a href="<?= BASE_URL ?>/modules/headmaster/students/add.php" class="btn-primary-custom">
            <i class="bi bi-person-plus"></i> Add Student
        </a>
    </div>
</div>

<?php if ($flash): ?>
<div class="alert-box <?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
    <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle-fill' : 'exclamation-circle-fill' ?>"></i>
    <div><?= clean($flash['message']) ?></div>
</div>
<?php endif; ?>

<div class="data-table-wrap">
    <div class="table-toolbar">
        <div class="table-search">
            <i class="bi bi-search"></i>
            <input type="text" placeholder="Search students...">
        </div>
        <select class="table-filter" data-col="3">
            <option value="">All Genders</option>
            <option value="male">Male</option>
            <option value="female">Female</option>
        </select>
        <span class="table-count">Showing <?= count($students) ?> records</span>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th>#</th>
                <th data-sort>Full Name</th>
                <th data-sort>Class</th>
                <th data-sort>Gender</th>
                <th data-sort>Age</th>
                <th data-sort>Address</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($students)): ?>
            <tr>
                <td colspan="7" style="text-align:center;padding:40px;color:var(--muted);">
                    <i class="bi bi-people" style="font-size:36px;display:block;margin-bottom:10px;opacity:0.3;"></i>
                    No students found. <a href="<?= BASE_URL ?>/modules/headmaster/students/add.php">Add the first student</a>
                </td>
            </tr>
            <?php else: ?>
            <?php foreach ($students as $i => $s): ?>
            <tr>
                <td style="color:var(--muted);"><?= $i + 1 ?></td>
                <td>
                    <div class="table-name-cell">
                        <div class="table-avatar" style="background:<?= $s['gender'] === 'Male' ? 'rgba(37,99,168,0.1)' : 'rgba(126,34,206,0.1)' ?>;">
                            <?= strtoupper(substr($s['fullName'], 0, 1)) ?>
                        </div>
                        <span class="t-name"><?= clean($s['fullName']) ?></span>
                    </div>
                </td>
                <td>
                    <?php if ($s['className']): ?>
                        <span class="badge-custom badge-info"><?= clean($s['className']) ?> <?= clean($s['letter']) ?></span>
                    <?php else: ?>
                        <span class="badge-custom badge-secondary">Not Assigned</span>
                    <?php endif; ?>
                </td>
                <td><?= clean($s['gender']) ?></td>
                <td><?= $s['age'] ?> yrs</td>
                <td style="color:var(--muted);font-size:0.82rem;"><?= clean($s['address'] ?? '—') ?></td>
                <td>
                    <div class="table-actions">
                        <a href="<?= BASE_URL ?>/modules/headmaster/students/list.php?delete=<?= $s['studentID'] ?>"
                           class="btn-action danger" title="Delete"
                           data-confirm-delete data-name="<?= clean($s['fullName']) ?>">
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