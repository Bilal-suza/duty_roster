<?php
// ============================================================
//  modules/headmaster/teachers/edit.php
//  Hariri taarifa za mwalimu aliyepo
// ============================================================
define('ALLOWED_ROLES', ['Headmaster']);
require_once __DIR__ . '/../../../includes/auth_check.php';

$db = getDB();

// Pata ID ya mwalimu kutoka URL
$teacherID = (int)($_GET['id'] ?? 0);
if (!$teacherID) redirect(BASE_URL . '/modules/headmaster/teachers/list.php');

// Pata taarifa za mwalimu
$teacher = $db->prepare("SELECT * FROM Teacher WHERE teacherID = ?");
$teacher->execute([$teacherID]);
$teacher = $teacher->fetch();
if (!$teacher) {
    setFlash('error', 'Teacher not found.');
    redirect(BASE_URL . '/modules/headmaster/teachers/list.php');
}

$errors = [];
$data   = $teacher; // Jaza form na data iliyopo

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request.';
    } else {
        $data = [
            'fullName'       => clean($_POST['fullName']       ?? ''),
            'email'          => clean($_POST['email']          ?? ''),
            'phoneNumber'    => clean($_POST['phoneNumber']    ?? ''),
            'gender'         => clean($_POST['gender']         ?? ''),
            'dateOfBirth'    => clean($_POST['dateOfBirth']    ?? ''),
            'retirementDate' => clean($_POST['retirementDate'] ?? ''),
            'address'        => clean($_POST['address']        ?? ''),
            'status'         => clean($_POST['status']         ?? 'active'),
        ];

        if (empty($data['fullName']))       $errors[] = 'Full name is required.';
        if (empty($data['email']))          $errors[] = 'Email is required.';
        if (empty($data['phoneNumber']))    $errors[] = 'Phone number is required.';
        if (empty($data['gender']))         $errors[] = 'Gender is required.';
        if (empty($data['dateOfBirth']))    $errors[] = 'Date of birth is required.';
        if (empty($data['retirementDate'])) $errors[] = 'Retirement date is required.';

        // Angalia email haigongani na mwingine
        if (empty($errors)) {
            $checkEmail = $db->prepare("SELECT COUNT(*) FROM Teacher WHERE email = ? AND teacherID != ?");
            $checkEmail->execute([$data['email'], $teacherID]);
            if ($checkEmail->fetchColumn() > 0) {
                $errors[] = 'Email address already used by another teacher.';
            }
        }

        if (empty($errors)) {
            $db->prepare("
                UPDATE Teacher SET
                    fullName = ?, email = ?, phoneNumber = ?,
                    gender = ?, dateOfBirth = ?, retirementDate = ?,
                    address = ?, status = ?
                WHERE teacherID = ?
            ")->execute([
                $data['fullName'], $data['email'], $data['phoneNumber'],
                $data['gender'], $data['dateOfBirth'], $data['retirementDate'],
                $data['address'], $data['status'], $teacherID
            ]);

            // Sync status kwenye Users table pia
            $db->prepare("UPDATE Users SET status = ? WHERE referenceID = ? AND role IN ('Teacher','Headmaster')")
               ->execute([$data['status'], $teacherID]);

            setFlash('success', "Teacher '{$data['fullName']}' updated successfully.");
            redirect(BASE_URL . '/modules/headmaster/teachers/list.php');
        }
    }
}

$csrf      = generateCSRF();
$pageTitle = 'Edit Teacher';
require_once __DIR__ . '/../../../includes/page_start.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Edit Teacher</h1>
        <p>Update information for <?= clean($teacher['fullName']) ?></p>
    </div>
    <div class="page-header-actions">
        <a href="<?= BASE_URL ?>/modules/headmaster/teachers/list.php" class="btn-outline-custom">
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
            <div class="form-card-icon"><i class="bi bi-pencil-square"></i></div>
            <div>
                <h4>Edit: <?= clean($teacher['fullName']) ?></h4>
                <p>Employee No: <strong><?= clean($teacher['empNo']) ?></strong> (cannot be changed)</p>
            </div>
        </div>

        <div class="form-card-body">

            <div class="form-section-title">Personal Information</div>

            <div class="form-row">
                <div class="fg">
                    <label>Full Name <span class="req">*</span></label>
                    <input type="text" name="fullName" value="<?= clean($data['fullName']) ?>" required>
                </div>
                <div class="fg">
                    <label>Employee Number</label>
                    <input type="text" value="<?= clean($teacher['empNo']) ?>" disabled
                           style="background:#f1f5f9;color:var(--muted);cursor:not-allowed;">
                    <span class="field-hint">Employee number cannot be changed</span>
                </div>
            </div>

            <div class="form-row">
                <div class="fg">
                    <label>Gender <span class="req">*</span></label>
                    <select name="gender" required>
                        <option value="Male"   <?= $data['gender'] === 'Male'   ? 'selected' : '' ?>>Male</option>
                        <option value="Female" <?= $data['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
                    </select>
                </div>
                <div class="fg">
                    <label>Date of Birth <span class="req">*</span></label>
                    <input type="date" name="dateOfBirth" value="<?= clean($data['dateOfBirth']) ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="fg">
                    <label>Phone Number <span class="req">*</span></label>
                    <input type="tel" name="phoneNumber" value="<?= clean($data['phoneNumber']) ?>" required>
                </div>
                <div class="fg">
                    <label>Email Address <span class="req">*</span></label>
                    <input type="email" name="email" value="<?= clean($data['email']) ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="fg">
                    <label>Retirement Date <span class="req">*</span></label>
                    <input type="date" name="retirementDate" value="<?= clean($data['retirementDate']) ?>" required>
                </div>
                <div class="fg">
                    <label>Address</label>
                    <input type="text" name="address" value="<?= clean($data['address'] ?? '') ?>">
                </div>
            </div>

            <hr class="form-divider">
            <div class="form-section-title">Account Status</div>

            <div class="form-row single">
                <div class="fg">
                    <label>Status <span class="req">*</span></label>
                    <select name="status" required>
                        <option value="active"   <?= $data['status'] === 'active'   ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $data['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
            </div>

        </div>

        <div class="form-card-footer">
            <a href="<?= BASE_URL ?>/modules/headmaster/teachers/list.php" class="btn-outline-custom">Cancel</a>
            <button type="submit" class="btn-primary-custom">
                <i class="bi bi-check-lg"></i> Update Teacher
            </button>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/../../../includes/page_end.php'; ?>