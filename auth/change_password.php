<?php
// ============================================================
//  auth/change_password.php
//  Badilisha password — inafanya kazi kwa users wote
//  (Headmaster, Teacher, Student Leader)
// ============================================================
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$db     = getDB();
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $currentPw  = $_POST['current_password']  ?? '';
        $newPw      = $_POST['new_password']       ?? '';
        $confirmPw  = $_POST['confirm_password']   ?? '';

        // Validate
        if (empty($currentPw))              $errors[] = 'Current password is required.';
        if (strlen($newPw) < 6)             $errors[] = 'New password must be at least 6 characters.';
        if ($newPw !== $confirmPw)          $errors[] = 'New passwords do not match.';
        if ($newPw === $currentPw)          $errors[] = 'New password must be different from current password.';

        if (empty($errors)) {
            // Pata password ya sasa kutoka DB
            $stmt = $db->prepare("SELECT password FROM Users WHERE userID = ?");
            $stmt->execute([currentUserID()]);
            $user = $stmt->fetch();

            if (!$user || !verifyPassword($currentPw, $user['password'])) {
                $errors[] = 'Current password is incorrect.';
            } else {
                // Update password
                $db->prepare("UPDATE Users SET password = ? WHERE userID = ?")
                   ->execute([hashPassword($newPw), currentUserID()]);
                $success = true;
            }
        }
    }
}

$csrf      = generateCSRF();
$pageTitle = 'Change Password';
require_once __DIR__ . '/../includes/page_start.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Change Password</h1>
        <p>Update your login password — use a strong password</p>
    </div>
    <div class="page-header-actions">
        <a href="<?= getDashboardURL(currentRole()) ?>" class="btn-outline-custom">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>
    </div>
</div>

<?php if ($success): ?>
<div class="alert-box success">
    <i class="bi bi-check-circle-fill"></i>
    <div>
        <strong>Password changed successfully!</strong>
        Your new password is active. Use it next time you log in.
    </div>
</div>
<?php endif; ?>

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

<form method="POST" style="max-width:480px;">
    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
    <div class="form-card">
        <div class="form-card-header">
            <div class="form-card-icon"><i class="bi bi-lock"></i></div>
            <div>
                <h4>Update Password</h4>
                <p>Signed in as: <strong><?= clean($_SESSION[SESS_USERNAME]) ?></strong></p>
            </div>
        </div>
        <div class="form-card-body">

            <div class="fg" style="margin-bottom:18px;">
                <label>Current Password <span class="req">*</span></label>
                <div style="position:relative;">
                    <input type="password" name="current_password" id="currentPw"
                           placeholder="Enter your current password" required
                           style="padding-right:44px;">
                    <button type="button" onclick="togglePw('currentPw','icon1')"
                            style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--muted);font-size:16px;">
                        <i class="bi bi-eye" id="icon1"></i>
                    </button>
                </div>
            </div>

            <div class="fg" style="margin-bottom:18px;">
                <label>New Password <span class="req">*</span></label>
                <div style="position:relative;">
                    <input type="password" name="new_password" id="newPw"
                           placeholder="Minimum 6 characters" required
                           style="padding-right:44px;" oninput="checkStrength(this.value)">
                    <button type="button" onclick="togglePw('newPw','icon2')"
                            style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--muted);font-size:16px;">
                        <i class="bi bi-eye" id="icon2"></i>
                    </button>
                </div>
                <!-- Password strength indicator -->
                <div style="margin-top:8px;">
                    <div style="height:4px;background:var(--border);border-radius:10px;overflow:hidden;">
                        <div id="strengthBar" style="height:100%;width:0%;border-radius:10px;transition:all 0.3s;"></div>
                    </div>
                    <span id="strengthLabel" style="font-size:0.72rem;color:var(--muted);margin-top:3px;display:block;"></span>
                </div>
            </div>

            <div class="fg">
                <label>Confirm New Password <span class="req">*</span></label>
                <div style="position:relative;">
                    <input type="password" name="confirm_password" id="confirmPw"
                           placeholder="Re-enter new password" required
                           style="padding-right:44px;" oninput="checkMatch()">
                    <button type="button" onclick="togglePw('confirmPw','icon3')"
                            style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--muted);font-size:16px;">
                        <i class="bi bi-eye" id="icon3"></i>
                    </button>
                </div>
                <span id="matchMsg" style="font-size:0.72rem;margin-top:3px;display:none;"></span>
            </div>

        </div>
        <div class="form-card-footer">
            <a href="<?= getDashboardURL(currentRole()) ?>" class="btn-outline-custom">Cancel</a>
            <button type="submit" class="btn-primary-custom">
                <i class="bi bi-check-lg"></i> Update Password
            </button>
        </div>
    </div>
</form>

<?php $inlineScript = <<<'JS'
// Toggle password visibility
function togglePw(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon  = document.getElementById(iconId);
    if (input.type === 'password') {
        input.type      = 'text';
        icon.className  = 'bi bi-eye-slash';
    } else {
        input.type      = 'password';
        icon.className  = 'bi bi-eye';
    }
}

// Password strength checker
function checkStrength(val) {
    const bar   = document.getElementById('strengthBar');
    const label = document.getElementById('strengthLabel');
    let score   = 0;

    if (val.length >= 6)  score++;
    if (val.length >= 10) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    const levels = [
        { pct: '20%',  color: '#dc2626', text: 'Very weak' },
        { pct: '40%',  color: '#f97316', text: 'Weak' },
        { pct: '60%',  color: '#f0a500', text: 'Fair' },
        { pct: '80%',  color: '#2563a8', text: 'Strong' },
        { pct: '100%', color: '#059669', text: 'Very strong' },
    ];

    const level     = levels[Math.max(0, score - 1)] || levels[0];
    bar.style.width      = val.length ? level.pct : '0%';
    bar.style.background = level.color;
    label.textContent    = val.length ? level.text : '';
    label.style.color    = level.color;
}

// Password match checker
function checkMatch() {
    const newPw     = document.getElementById('newPw').value;
    const confirmPw = document.getElementById('confirmPw').value;
    const msg       = document.getElementById('matchMsg');

    if (!confirmPw) { msg.style.display = 'none'; return; }

    msg.style.display = 'block';
    if (newPw === confirmPw) {
        msg.textContent  = '✓ Passwords match';
        msg.style.color  = '#059669';
    } else {
        msg.textContent  = '✗ Passwords do not match';
        msg.style.color  = '#dc2626';
    }
}
JS;
?>
<?php require_once __DIR__ . '/../includes/page_end.php'; ?>