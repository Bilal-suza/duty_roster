<?php
// ============================================================
//  modules/headmaster/teachers/add.php
//  Sajili mwalimu mpya + tengeneza user account yake
// ============================================================
define('ALLOWED_ROLES', ['Headmaster']);
require_once __DIR__ . '/../../../includes/auth_check.php';

$db     = getDB();
$errors = [];
$data   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        // Kusanya na kusafisha data
        $data = [
            'fullName'       => clean($_POST['fullName']       ?? ''),
            'empNo'          => clean($_POST['empNo']          ?? ''),
            'email'          => clean($_POST['email']          ?? ''),
            'phoneNumber'    => clean($_POST['phoneNumber']    ?? ''),
            'gender'         => clean($_POST['gender']         ?? ''),
            'dateOfBirth'    => clean($_POST['dateOfBirth']    ?? ''),
            'retirementDate' => clean($_POST['retirementDate'] ?? ''),
            'address'        => clean($_POST['address']        ?? ''),
            'role'           => clean($_POST['role']           ?? 'Teacher'),
            'password'       => $_POST['password']             ?? '',
        ];

        // Validate fields zote muhimu
        if (empty($data['fullName']))       $errors[] = 'Full name is required.';
        if (empty($data['empNo']))          $errors[] = 'Employee number is required.';
        if (empty($data['email']))          $errors[] = 'Email is required.';
        if (empty($data['phoneNumber']))    $errors[] = 'Phone number is required.';
        if (empty($data['gender']))         $errors[] = 'Gender is required.';
        if (empty($data['dateOfBirth']))    $errors[] = 'Date of birth is required.';
        if (empty($data['retirementDate'])) $errors[] = 'Retirement date is required.';
        if (strlen($data['password']) < 6) $errors[] = 'Password must be at least 6 characters.';

        // Angalia kama empNo tayari ipo
        if (empty($errors)) {
            $check = $db->prepare("SELECT COUNT(*) FROM Teacher WHERE empNo = ?");
            $check->execute([$data['empNo']]);
            if ($check->fetchColumn() > 0) {
                $errors[] = 'Employee number already exists. Please use a unique number.';
            }

            // Angalia kama email tayari ipo
            $checkEmail = $db->prepare("SELECT COUNT(*) FROM Teacher WHERE email = ?");
            $checkEmail->execute([$data['email']]);
            if ($checkEmail->fetchColumn() > 0) {
                $errors[] = 'Email address already registered.';
            }
        }

        // Hifadhi database kama hakuna makosa
        if (empty($errors)) {
            try {
                $db->beginTransaction();

                // Ongeza teacher kwenye table ya Teacher
                $stmt = $db->prepare("
                    INSERT INTO Teacher
                        (fullName, phoneNumber, email, empNo, address, dateOfBirth, retirementDate, gender, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')
                ");
                $stmt->execute([
                    $data['fullName'],
                    $data['phoneNumber'],
                    $data['email'],
                    $data['empNo'],
                    $data['address'],
                    $data['dateOfBirth'],
                    $data['retirementDate'],
                    $data['gender'],
                ]);

                $teacherID = $db->lastInsertId();

                // Ongeza user account — username ni empNo
                $userStmt = $db->prepare("
                    INSERT INTO Users (username, password, role, referenceID, status)
                    VALUES (?, ?, ?, ?, 'active')
                ");
                $userStmt->execute([
                    $data['empNo'],
                    hashPassword($data['password']),
                    $data['role'],
                    $teacherID
                ]);

                $db->commit();
                setFlash('success', "Teacher '{$data['fullName']}' added successfully. Login: {$data['empNo']}");
                redirect(BASE_URL . '/modules/headmaster/teachers/list.php');

            } catch (Exception $e) {
                $db->rollBack();
                error_log("Add teacher error: " . $e->getMessage());
                $errors[] = 'An error occurred while saving. Please try again.';
            }
        }
    }
}

$csrf      = generateCSRF();
$pageTitle = 'Add Teacher';
require_once __DIR__ . '/../../../includes/page_start.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Add Teacher</h1>
        <p>Register a new teacher and create their login account</p>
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
        <strong>Please fix the following errors:</strong>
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
            <div class="form-card-icon"><i class="bi bi-person-badge"></i></div>
            <div>
                <h4>Teacher Information</h4>
                <p>Fill in all required fields marked with *</p>
            </div>
        </div>

        <div class="form-card-body">

            <!-- Personal Information -->
            <div class="form-section-title">Personal Information</div>

            <div class="form-row">
                <div class="fg">
                    <label>Full Name <span class="req">*</span></label>
                    <input type="text" name="fullName" value="<?= $data['fullName'] ?? '' ?>"
                           placeholder="e.g. Lemu Mohammed Ali" required>
                </div>
                <div class="fg">
                    <label>Employee Number <span class="req">*</span></label>
                    <input type="text" name="empNo" value="<?= $data['empNo'] ?? '' ?>"
                           placeholder="e.g. EMP001" required>
                    <span class="field-hint">Must be unique for each teacher</span>
                </div>
            </div>

            <div class="form-row">
                <div class="fg">
                    <label>Gender <span class="req">*</span></label>
                    <select name="gender" required>
                        <option value="">-- Select Gender --</option>
                        <option value="Male"   <?= ($data['gender'] ?? '') === 'Male'   ? 'selected' : '' ?>>Male</option>
                        <option value="Female" <?= ($data['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                    </select>
                </div>
                <div class="fg">
                    <label>Date of Birth <span class="req">*</span></label>
                    <input type="date" name="dateOfBirth" value="<?= $data['dateOfBirth'] ?? '' ?>"
                           max="<?= date('Y-m-d', strtotime('-18 years')) ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="fg">
                    <label>Phone Number <span class="req">*</span></label>
                    <input type="tel" name="phoneNumber" value="<?= $data['phoneNumber'] ?? '' ?>"
                           placeholder="e.g. 0712345678" required>
                </div>
                <div class="fg">
                    <label>Email Address <span class="req">*</span></label>
                    <input type="email" name="email" value="<?= $data['email'] ?? '' ?>"
                           placeholder="e.g. teacher@school.com" required>
                </div>
            </div>

            <div class="form-row">
                <div class="fg">
                    <label>Expected Retirement Date <span class="req">*</span></label>
                    <input type="date" name="retirementDate" value="<?= $data['retirementDate'] ?? '' ?>"
                           min="<?= date('Y-m-d') ?>" required>
                    <span class="field-hint">Used to check duty eligibility (60 yrs / 6 months rule)</span>
                </div>
                <div class="fg">
                    <label>Address</label>
                    <input type="text" name="address" value="<?= $data['address'] ?? '' ?>"
                           placeholder="e.g. Kibele, Fuoni">
                </div>
            </div>

            <hr class="form-divider">

            <!-- System Role & Login -->
            <div class="form-section-title">System Role & Login Account</div>

            <div class="form-row">
                <div class="fg">
                    <label>System Role <span class="req">*</span></label>
                    <select name="role" required>
                        <option value="Teacher"     <?= ($data['role'] ?? 'Teacher') === 'Teacher'     ? 'selected' : '' ?>>Teacher</option>
                        <option value="Headmaster"  <?= ($data['role'] ?? '')        === 'Headmaster'  ? 'selected' : '' ?>>Head Teacher (Headmaster)</option>
                    </select>
                    <span class="field-hint">Username will be their Employee Number</span>
                </div>
                <div class="fg">
                    <label>Initial Password <span class="req">*</span></label>
                    <input type="password" name="password" placeholder="Minimum 6 characters" required>
                    <span class="field-hint">Teacher should change this after first login</span>
                </div>
            </div>

        </div><!-- end form-card-body -->

        <div class="form-card-footer">
            <a href="<?= BASE_URL ?>/modules/headmaster/teachers/list.php" class="btn-outline-custom">
                Cancel
            </a>
            <button type="submit" class="btn-primary-custom">
                <i class="bi bi-check-lg"></i> Save Teacher
            </button>
        </div>
    </div><!-- end form-card -->
</form>

<?php require_once __DIR__ . '/../../../includes/page_end.php'; ?>