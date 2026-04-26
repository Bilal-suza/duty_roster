<?php
// ============================================================
//  auth/my_profile.php
//  Profile ya mtumiaji — anaweza kuhariri taarifa zake
//  isipokuwa EMP No (teachers) na loginID (student leaders)
// ============================================================
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$db     = getDB();
$errors = [];
$role   = currentRole();
$refID  = currentRefID();

// Pata taarifa za mtumiaji kulingana na role
if (in_array($role, ['Headmaster', 'Teacher'])) {
    $stmt = $db->prepare("SELECT * FROM Teacher WHERE teacherID = ?");
    $stmt->execute([$refID]);
    $profile = $stmt->fetch();
    $type    = 'teacher';
} else {
    // Student Leader
    $stmt = $db->prepare("
        SELECT sl.*, s.fullName, s.gender, s.dateOfBirth, s.address
        FROM StudentLeader sl
        JOIN Student s ON s.studentID = sl.studentID
        WHERE sl.leaderID = ?
    ");
    $stmt->execute([$refID]);
    $profile = $stmt->fetch();
    $type    = 'leader';
}

if (!$profile) {
    setFlash('error', 'Profile not found.');
    redirect(getDashboardURL($role));
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request.';
    } else {
        if ($type === 'teacher') {
            $data = [
                'fullName'    => clean($_POST['fullName']    ?? ''),
                'phoneNumber' => clean($_POST['phoneNumber'] ?? ''),
                'email'       => clean($_POST['email']       ?? ''),
                'address'     => clean($_POST['address']     ?? ''),
            ];

            if (empty($data['fullName']))    $errors[] = 'Full name is required.';
            if (empty($data['phoneNumber'])) $errors[] = 'Phone number is required.';
            if (empty($data['email']))       $errors[] = 'Email is required.';

            // Angalia email haigongani
            if (empty($errors)) {
                $check = $db->prepare("SELECT COUNT(*) FROM Teacher WHERE email = ? AND teacherID != ?");
                $check->execute([$data['email'], $refID]);
                if ($check->fetchColumn() > 0) $errors[] = 'Email already used by another teacher.';
            }

            if (empty($errors)) {
                $db->prepare("
                    UPDATE Teacher SET fullName=?, phoneNumber=?, email=?, address=?
                    WHERE teacherID=?
                ")->execute([$data['fullName'], $data['phoneNumber'], $data['email'], $data['address'], $refID]);

                // Update session name
                $_SESSION[SESS_FULL_NAME] = $data['fullName'];
                $profile['fullName']      = $data['fullName'];

                setFlash('success', 'Profile updated successfully.');
                redirect(BASE_URL . '/auth/my_profile.php');
            }

        } else {
            // Student leader — anaweza kuhariri address tu
            $address = clean($_POST['address'] ?? '');
            $db->prepare("UPDATE Student SET address=? WHERE studentID=?")
               ->execute([$address, $profile['studentID']]);
            setFlash('success', 'Profile updated successfully.');
            redirect(BASE_URL . '/auth/my_profile.php');
        }
    }
}

$flash     = getFlash();
$csrf      = generateCSRF();
$pageTitle = 'My Profile';
require_once __DIR__ . '/../includes/page_start.php';

// Avatar initials
$nameParts = explode(' ', trim($profile['fullName']));
$initials  = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>My Profile</h1>
        <p>View and update your personal information</p>
    </div>
    <div class="page-header-actions">
        <a href="<?= BASE_URL ?>/auth/change_password.php" class="btn-outline-custom">
            <i class="bi bi-lock"></i> Change Password
        </a>
        <a href="<?= getDashboardURL($role) ?>" class="btn-outline-custom">
            <i class="bi bi-arrow-left"></i> Dashboard
        </a>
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
    <div>
        <?php foreach ($errors as $e) echo clean($e) . '<br>'; ?>
    </div>
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:260px 1fr;gap:24px;align-items:start;">

    <!-- Profile card upande wa kushoto -->
    <div class="card-custom" style="text-align:center;padding:32px 20px;">
        <!-- Avatar kubwa -->
        <div style="width:80px;height:80px;background:var(--primary);border-radius:50%;display:flex;align-items:center;justify-content:center;font-family:'Sora',sans-serif;font-size:1.6rem;font-weight:700;color:white;margin:0 auto 16px;">
            <?= $initials ?>
        </div>
        <div style="font-family:'Sora',sans-serif;font-size:1.1rem;font-weight:700;color:var(--text);margin-bottom:4px;">
            <?= clean($profile['fullName']) ?>
        </div>
        <div style="margin-bottom:16px;">
            <?php
            $roleLabel = match($role) {
                'Headmaster'    => 'Head Teacher',
                'Teacher'       => 'Teacher',
                'StudentLeader' => 'Student Leader',
                default         => $role
            };
            ?>
            <span class="badge-custom badge-primary"><?= $roleLabel ?></span>
        </div>

        <!-- Info snippets -->
        <?php if ($type === 'teacher'): ?>
        <div style="font-size:0.8rem;color:var(--muted);text-align:left;display:flex;flex-direction:column;gap:10px;border-top:1px solid var(--border);padding-top:16px;">
            <div style="display:flex;justify-content:space-between;">
                <span>Emp. No</span>
                <strong style="color:var(--primary);"><?= clean($profile['empNo']) ?></strong>
            </div>
            <div style="display:flex;justify-content:space-between;">
                <span>Gender</span>
                <strong><?= clean($profile['gender']) ?></strong>
            </div>
            <div style="display:flex;justify-content:space-between;">
                <span>Age</span>
                <strong><?= date_diff(date_create($profile['dateOfBirth']), date_create('today'))->y ?> years</strong>
            </div>
            <div style="display:flex;justify-content:space-between;">
                <span>Status</span>
                <?= statusBadge($profile['status']) ?>
            </div>
        </div>
        <?php else: ?>
        <div style="font-size:0.8rem;color:var(--muted);text-align:left;display:flex;flex-direction:column;gap:10px;border-top:1px solid var(--border);padding-top:16px;">
            <div style="display:flex;justify-content:space-between;">
                <span>Login ID</span>
                <code style="font-size:0.75rem;background:#f1f5f9;padding:2px 6px;border-radius:4px;"><?= clean($profile['loginID']) ?></code>
            </div>
            <div style="display:flex;justify-content:space-between;">
                <span>Position</span>
                <strong><?= clean($profile['position']) ?></strong>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Edit form upande wa kulia -->
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
        <div class="form-card">
            <div class="form-card-header">
                <div class="form-card-icon"><i class="bi bi-pencil-square"></i></div>
                <div>
                    <h4>Edit Profile</h4>
                    <p>
                        <?= $type === 'teacher'
                            ? 'Employee number cannot be changed'
                            : 'Login ID and position are managed by the Head Teacher' ?>
                    </p>
                </div>
            </div>
            <div class="form-card-body">

                <?php if ($type === 'teacher'): ?>

                <div class="form-section-title">Personal Information</div>

                <div class="form-row">
                    <div class="fg">
                        <label>Full Name <span class="req">*</span></label>
                        <input type="text" name="fullName" value="<?= clean($profile['fullName']) ?>" required>
                    </div>
                    <div class="fg">
                        <label>Employee Number</label>
                        <input type="text" value="<?= clean($profile['empNo']) ?>" disabled
                               style="background:#f1f5f9;color:var(--muted);cursor:not-allowed;">
                        <span class="field-hint">Cannot be changed</span>
                    </div>
                </div>

                <div class="form-row">
                    <div class="fg">
                        <label>Phone Number <span class="req">*</span></label>
                        <input type="tel" name="phoneNumber" value="<?= clean($profile['phoneNumber']) ?>" required>
                    </div>
                    <div class="fg">
                        <label>Email Address <span class="req">*</span></label>
                        <input type="email" name="email" value="<?= clean($profile['email']) ?>" required>
                    </div>
                </div>

                <div class="form-row single">
                    <div class="fg">
                        <label>Address</label>
                        <input type="text" name="address" value="<?= clean($profile['address'] ?? '') ?>">
                    </div>
                </div>

                <?php else: ?>
                <!-- Student leader — anahariri address tu -->
                <div class="alert-box info" style="margin-bottom:20px;">
                    <i class="bi bi-info-circle-fill"></i>
                    <div>Your login ID and position are assigned by the Head Teacher and cannot be changed here.</div>
                </div>

                <div class="form-row single">
                    <div class="fg">
                        <label>Full Name</label>
                        <input type="text" value="<?= clean($profile['fullName']) ?>" disabled
                               style="background:#f1f5f9;color:var(--muted);cursor:not-allowed;">
                    </div>
                </div>

                <div class="form-row single">
                    <div class="fg">
                        <label>Address</label>
                        <input type="text" name="address" value="<?= clean($profile['address'] ?? '') ?>"
                               placeholder="Your home address">
                    </div>
                </div>
                <?php endif; ?>

            </div>
            <div class="form-card-footer">
                <a href="<?= getDashboardURL($role) ?>" class="btn-outline-custom">Cancel</a>
                <button type="submit" class="btn-primary-custom">
                    <i class="bi bi-check-lg"></i> Save Changes
                </button>
            </div>
        </div>
    </form>

</div>

<?php require_once __DIR__ . '/../includes/page_end.php'; ?>