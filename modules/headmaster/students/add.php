<?php
// ============================================================
//  modules/headmaster/students/add.php
//  Sajili mwanafunzi mpya na umweke kwenye darasa
// ============================================================
define('ALLOWED_ROLES', ['Headmaster']);
require_once __DIR__ . '/../../../includes/auth_check.php';

$db     = getDB();
$errors = [];
$data   = [];

// Pata madarasa yanayofanya kazi
$classes = $db->query("
    SELECT classID, className, letter FROM Class
    WHERE status = 'active' ORDER BY className, letter
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request.';
    } else {
        $data = [
            'fullName'    => clean($_POST['fullName']    ?? ''),
            'gender'      => clean($_POST['gender']      ?? ''),
            'dateOfBirth' => clean($_POST['dateOfBirth'] ?? ''),
            'address'     => clean($_POST['address']     ?? ''),
            'classID'     => (int)($_POST['classID']     ?? 0),
        ];

        if (empty($data['fullName']))    $errors[] = 'Full name is required.';
        if (empty($data['gender']))      $errors[] = 'Gender is required.';
        if (empty($data['dateOfBirth'])) $errors[] = 'Date of birth is required.';
        if (!$data['classID'])           $errors[] = 'Please select a class.';

        if (empty($errors)) {
            try {
                $db->beginTransaction();

                // Hifadhi mwanafunzi
                $db->prepare("
                    INSERT INTO Student (fullName, gender, dateOfBirth, address)
                    VALUES (?, ?, ?, ?)
                ")->execute([$data['fullName'], $data['gender'], $data['dateOfBirth'], $data['address']]);

                $studentID = $db->lastInsertId();

                // Assign kwenye darasa
                $db->prepare("
                    INSERT INTO AssignStudentClass (studentID, classID, academicYear)
                    VALUES (?, ?, ?)
                ")->execute([$studentID, $data['classID'], CURRENT_ACADEMIC_YEAR]);

                $db->commit();
                setFlash('success', "Student '{$data['fullName']}' registered and assigned to class successfully.");
                redirect(BASE_URL . '/modules/headmaster/students/list.php');

            } catch (Exception $e) {
                $db->rollBack();
                $errors[] = 'An error occurred. Please try again.';
            }
        }
    }
}

$csrf      = generateCSRF();
$pageTitle = 'Add Student';
require_once __DIR__ . '/../../../includes/page_start.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Add Student</h1>
        <p>Register a new student and assign them to a class</p>
    </div>
    <div class="page-header-actions">
        <a href="<?= BASE_URL ?>/modules/headmaster/students/list.php" class="btn-outline-custom">
            <i class="bi bi-arrow-left"></i> Back to List
        </a>
    </div>
</div>

<?php if (!empty($errors)): ?>
<div class="alert-box error">
    <i class="bi bi-exclamation-circle-fill"></i>
    <div>
        <strong>Please fix the following:</strong>
        <ul style="margin:6px 0 0;padding-left:16px;">
            <?php foreach ($errors as $e): ?><li><?= clean($e) ?></li><?php endforeach; ?>
        </ul>
    </div>
</div>
<?php endif; ?>

<form method="POST">
    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
    <div class="form-card">
        <div class="form-card-header">
            <div class="form-card-icon"><i class="bi bi-people"></i></div>
            <div><h4>Student Registration</h4><p>Academic Year: <?= CURRENT_ACADEMIC_YEAR ?></p></div>
        </div>
        <div class="form-card-body">

            <div class="form-section-title">Student Information</div>

            <div class="form-row">
                <div class="fg">
                    <label>Full Name <span class="req">*</span></label>
                    <input type="text" name="fullName" value="<?= $data['fullName'] ?? '' ?>"
                           placeholder="e.g. Mary John Doe" required>
                </div>
                <div class="fg">
                    <label>Gender <span class="req">*</span></label>
                    <select name="gender" required>
                        <option value="">-- Select --</option>
                        <option value="Male"   <?= ($data['gender'] ?? '') === 'Male'   ? 'selected' : '' ?>>Male</option>
                        <option value="Female" <?= ($data['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="fg">
                    <label>Date of Birth <span class="req">*</span></label>
                    <input type="date" name="dateOfBirth" value="<?= $data['dateOfBirth'] ?? '' ?>" required>
                </div>
                <div class="fg">
                    <label>Address</label>
                    <input type="text" name="address" value="<?= $data['address'] ?? '' ?>"
                           placeholder="e.g. Kasulu, Kigoma">
                </div>
            </div>

            <hr class="form-divider">
            <div class="form-section-title">Class Assignment</div>

            <div class="form-row single">
                <div class="fg">
                    <label>Assign to Class <span class="req">*</span></label>
                    <select name="classID" required>
                        <option value="">-- Select Class --</option>
                        <?php foreach ($classes as $c): ?>
                        <option value="<?= $c['classID'] ?>"
                            <?= ($data['classID'] ?? 0) == $c['classID'] ? 'selected' : '' ?>>
                            <?= clean($c['className']) ?> <?= clean($c['letter']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

        </div>
        <div class="form-card-footer">
            <a href="<?= BASE_URL ?>/modules/headmaster/students/list.php" class="btn-outline-custom">Cancel</a>
            <button type="submit" class="btn-primary-custom">
                <i class="bi bi-check-lg"></i> Save Student
            </button>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/../../../includes/page_end.php'; ?>