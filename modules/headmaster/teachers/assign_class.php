<?php
// ============================================================
//  modules/headmaster/teachers/assign_class.php
//  Assign mwalimu awe class teacher wa darasa fulani
// ============================================================
define('ALLOWED_ROLES', ['Headmaster']);
require_once __DIR__ . '/../../../includes/auth_check.php';

$db     = getDB();
$errors = [];

// Pata walimu wote wanaofanya kazi
$teachers = $db->query("
    SELECT teacherID, fullName, empNo FROM Teacher
    WHERE status = 'active' ORDER BY fullName ASC
")->fetchAll();

// Pata madarasa yote yanayofanya kazi
$classes = $db->query("
    SELECT classID, className, letter FROM Class
    WHERE status = 'active' ORDER BY className, letter
")->fetchAll();

// Pata assignments zilizopo mwaka huu
$currentAssignments = $db->query("
    SELECT atc.*, t.fullName AS teacherName, c.className, c.letter
    FROM AssignTeacherClass atc
    JOIN Teacher t ON t.teacherID = atc.teacherID
    JOIN Class   c ON c.classID   = atc.classID
    WHERE atc.academicYear = " . CURRENT_ACADEMIC_YEAR . "
    ORDER BY c.className, c.letter
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request.';
    } else {
        $teacherID   = (int)($_POST['teacherID'] ?? 0);
        $classID     = (int)($_POST['classID']   ?? 0);
        $academicYear = CURRENT_ACADEMIC_YEAR;

        if (!$teacherID) $errors[] = 'Please select a teacher.';
        if (!$classID)   $errors[] = 'Please select a class.';

        if (empty($errors)) {
            // Angalia kama darasa tayari lina class teacher mwaka huu
            $check = $db->prepare("
                SELECT COUNT(*) FROM AssignTeacherClass
                WHERE classID = ? AND academicYear = ? AND status = 'active'
            ");
            $check->execute([$classID, $academicYear]);

            if ($check->fetchColumn() > 0) {
                $errors[] = 'This class already has an assigned class teacher for ' . $academicYear . '. Remove the existing assignment first.';
            }
        }

        if (empty($errors)) {
            $db->prepare("
                INSERT INTO AssignTeacherClass (teacherID, classID, academicYear, status)
                VALUES (?, ?, ?, 'active')
                ON DUPLICATE KEY UPDATE status = 'active', teacherID = VALUES(teacherID)
            ")->execute([$teacherID, $classID, $academicYear]);

            setFlash('success', 'Class teacher assigned successfully.');
            redirect(BASE_URL . '/modules/headmaster/teachers/assign_class.php');
        }
    }
}

// Handle remove assignment
if (isset($_GET['remove']) && is_numeric($_GET['remove'])) {
    $db->prepare("UPDATE AssignTeacherClass SET status = 'inactive' WHERE assignTeacherClassID = ?")
       ->execute([$_GET['remove']]);
    setFlash('success', 'Class teacher assignment removed.');
    redirect(BASE_URL . '/modules/headmaster/teachers/assign_class.php');
}

$flash     = getFlash();
$csrf      = generateCSRF();
$pageTitle = 'Assign Class Teacher';
require_once __DIR__ . '/../../../includes/page_start.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Assign Class Teacher</h1>
        <p>Assign teachers to classes for <?= CURRENT_ACADEMIC_YEAR ?> academic year</p>
    </div>
</div>

<?php if ($flash): ?>
<div class="alert-box <?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
    <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle-fill' : 'exclamation-circle-fill' ?>"></i>
    <div><?= clean($flash['message']) ?></div>
</div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
<div class="alert-box error">
    <i class="bi bi-exclamation-circle-fill"></i>
    <div><?php foreach ($errors as $e) echo clean($e) . '<br>'; ?></div>
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:380px 1fr;gap:24px;align-items:start;">

    <!-- Fomu ya kuassign -->
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
        <div class="form-card">
            <div class="form-card-header">
                <div class="form-card-icon"><i class="bi bi-person-check"></i></div>
                <div>
                    <h4>New Assignment</h4>
                    <p>Academic Year: <?= CURRENT_ACADEMIC_YEAR ?></p>
                </div>
            </div>
            <div class="form-card-body">
                <div class="fg" style="margin-bottom:16px;">
                    <label>Select Teacher <span class="req">*</span></label>
                    <select name="teacherID" required>
                        <option value="">-- Select Teacher --</option>
                        <?php foreach ($teachers as $t): ?>
                        <option value="<?= $t['teacherID'] ?>"><?= clean($t['fullName']) ?> (<?= clean($t['empNo']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="fg">
                    <label>Select Class <span class="req">*</span></label>
                    <select name="classID" required>
                        <option value="">-- Select Class --</option>
                        <?php foreach ($classes as $c): ?>
                        <option value="<?= $c['classID'] ?>"><?= clean($c['className']) ?> <?= clean($c['letter']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="field-hint">Classes with existing teachers are still shown — system will alert you</span>
                </div>
            </div>
            <div class="form-card-footer">
                <button type="submit" class="btn-primary-custom" style="width:100%;justify-content:center;">
                    <i class="bi bi-check-lg"></i> Assign Teacher
                </button>
            </div>
        </div>
    </form>

    <!-- Orodha ya assignments zilizopo -->
    <div class="data-table-wrap">
        <div class="table-toolbar">
            <div class="table-search">
                <i class="bi bi-search"></i>
                <input type="text" placeholder="Search assignments...">
            </div>
            <span class="table-count">Showing <?= count($currentAssignments) ?> records</span>
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th data-sort>Teacher</th>
                    <th data-sort>Class</th>
                    <th data-sort>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($currentAssignments)): ?>
                <tr>
                    <td colspan="5" style="text-align:center;padding:32px;color:var(--muted);">
                        No assignments yet for <?= CURRENT_ACADEMIC_YEAR ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($currentAssignments as $i => $a): ?>
                <tr>
                    <td style="color:var(--muted);"><?= $i + 1 ?></td>
                    <td>
                        <div class="table-name-cell">
                            <div class="table-avatar"><?= strtoupper(substr($a['teacherName'], 0, 1)) ?></div>
                            <span class="t-name"><?= clean($a['teacherName']) ?></span>
                        </div>
                    </td>
                    <td>
                        <span style="font-weight:600;"><?= clean($a['className']) ?> <?= clean($a['letter']) ?></span>
                    </td>
                    <td><?= statusBadge($a['status']) ?></td>
                    <td>
                        <a href="?remove=<?= $a['assignTeacherClassID'] ?>"
                           class="btn-action danger" title="Remove Assignment"
                           data-confirm-delete
                           data-name="<?= clean($a['teacherName']) ?>'s assignment to <?= clean($a['className']) ?> <?= clean($a['letter']) ?>">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/page_end.php'; ?>