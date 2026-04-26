<?php
// ============================================================
//  modules/headmaster/classes/list.php
//  Manage madarasa — ongeza, angalia, futa
// ============================================================
define('ALLOWED_ROLES', ['Headmaster']);
require_once __DIR__ . '/../../../includes/auth_check.php';

$db     = getDB();
$errors = [];

// Pata madarasa yote na idadi ya wanafunzi
$classes = $db->query("
    SELECT c.*,
           COUNT(DISTINCT asc2.studentID) AS studentCount,
           t.fullName AS classTeacher
    FROM Class c
    LEFT JOIN AssignStudentClass asc2 ON asc2.classID = c.classID
        AND asc2.academicYear = " . CURRENT_ACADEMIC_YEAR . "
    LEFT JOIN AssignTeacherClass atc ON atc.classID = c.classID
        AND atc.academicYear = " . CURRENT_ACADEMIC_YEAR . "
        AND atc.status = 'active'
    LEFT JOIN Teacher t ON t.teacherID = atc.teacherID
    GROUP BY c.classID
    ORDER BY c.className, c.letter
")->fetchAll();

// Handle add new class
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request.';
    } else {
        $className = clean($_POST['className'] ?? '');
        $letter    = strtoupper(clean($_POST['letter'] ?? ''));

        if (empty($className)) $errors[] = 'Class name is required.';
        if (empty($letter))    $errors[] = 'Stream letter is required.';

        if (empty($errors)) {
            $check = $db->prepare("SELECT COUNT(*) FROM Class WHERE className = ? AND letter = ?");
            $check->execute([$className, $letter]);
            if ($check->fetchColumn() > 0) {
                $errors[] = "Class '{$className} {$letter}' already exists.";
            }
        }

        if (empty($errors)) {
            $db->prepare("INSERT INTO Class (className, letter, status) VALUES (?, ?, 'active')")
               ->execute([$className, $letter]);
            setFlash('success', "Class '{$className} {$letter}' added successfully.");
            redirect(BASE_URL . '/modules/headmaster/classes/list.php');
        }
    }
}

// Toggle class status
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $c = $db->prepare("SELECT status FROM Class WHERE classID = ?");
    $c->execute([$_GET['toggle']]);
    $cur = $c->fetchColumn();
    $db->prepare("UPDATE Class SET status = ? WHERE classID = ?")
       ->execute([$cur === 'active' ? 'inactive' : 'active', $_GET['toggle']]);
    setFlash('success', 'Class status updated.');
    redirect(BASE_URL . '/modules/headmaster/classes/list.php');
}

$flash     = getFlash();
$csrf      = generateCSRF();
$pageTitle = 'Classes';
require_once __DIR__ . '/../../../includes/page_start.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Classes</h1>
        <p>Manage school classes and streams — <?= count($classes) ?> total</p>
    </div>
</div>

<?php if ($flash): ?>
<div class="alert-box <?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
    <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle-fill' : 'exclamation-circle-fill' ?>"></i>
    <div><?= clean($flash['message']) ?></div>
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:320px 1fr;gap:24px;align-items:start;">

    <!-- Fomu ya kuongeza class -->
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
        <input type="hidden" name="action" value="add">
        <div class="form-card">
            <div class="form-card-header">
                <div class="form-card-icon"><i class="bi bi-building"></i></div>
                <div><h4>Add New Class</h4><p>Form 1-6, any stream letter</p></div>
            </div>
            <div class="form-card-body">
                <?php if (!empty($errors)): ?>
                <div class="alert-box error" style="margin-bottom:16px;">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <div><?php foreach ($errors as $e) echo clean($e) . '<br>'; ?></div>
                </div>
                <?php endif; ?>
                <div class="fg" style="margin-bottom:16px;">
                    <label>Class Name <span class="req">*</span></label>
                    <select name="className" required>
                        <option value="">-- Select Form --</option>
                        <?php
                        $forms = ['Form One','Form Two','Form Three','Form Four','Form Five','Form Six'];
                        foreach ($forms as $f): ?>
                        <option value="<?= $f ?>"><?= $f ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="fg">
                    <label>Stream Letter <span class="req">*</span></label>
                    <input type="text" name="letter" maxlength="2"
                           placeholder="e.g. A, B, C, D" style="text-transform:uppercase;">
                    <span class="field-hint">One or two characters e.g. A, B, AB</span>
                </div>
            </div>
            <div class="form-card-footer">
                <button type="submit" class="btn-primary-custom" style="width:100%;justify-content:center;">
                    <i class="bi bi-plus-lg"></i> Add Class
                </button>
            </div>
        </div>
    </form>

    <!-- Orodha ya madarasa -->
    <div class="data-table-wrap">
        <div class="table-toolbar">
            <div class="table-search">
                <i class="bi bi-search"></i>
                <input type="text" placeholder="Search classes...">
            </div>
            <select class="table-filter" data-col="3">
                <option value="">All Status</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
            <span class="table-count">Showing <?= count($classes) ?> records</span>
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th data-sort>Class</th>
                    <th data-sort>Class Teacher</th>
                    <th data-sort>Students</th>
                    <th data-sort>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($classes)): ?>
                <tr>
                    <td colspan="6" style="text-align:center;padding:32px;color:var(--muted);">
                        No classes added yet
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($classes as $i => $c): ?>
                <tr>
                    <td style="color:var(--muted);"><?= $i + 1 ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div style="width:34px;height:34px;background:rgba(26,60,94,0.08);border-radius:8px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.75rem;color:var(--primary);">
                                <?= clean($c['letter']) ?>
                            </div>
                            <span style="font-weight:600;"><?= clean($c['className']) ?> <?= clean($c['letter']) ?></span>
                        </div>
                    </td>
                    <td>
                        <?php if ($c['classTeacher']): ?>
                            <span style="font-size:0.85rem;"><?= clean($c['classTeacher']) ?></span>
                        <?php else: ?>
                            <a href="<?= BASE_URL ?>/modules/headmaster/teachers/assign_class.php"
                               style="font-size:0.78rem;color:var(--accent);">Assign teacher →</a>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge-custom badge-info"><?= $c['studentCount'] ?> students</span>
                    </td>
                    <td><?= statusBadge($c['status']) ?></td>
                    <td>
                        <div class="table-actions">
                            <a href="?toggle=<?= $c['classID'] ?>" class="btn-action" title="Toggle Status">
                                <i class="bi bi-toggle-<?= $c['status'] === 'active' ? 'on text-success' : 'off' ?>"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/page_end.php'; ?>