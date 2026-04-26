<?php
// ============================================================
//  auth/login.php
//  Login Page — Duty Roster Management System
// ============================================================
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';




// Redirect if already logged in
if (isLoggedIn()) {
    redirect(getDashboardURL(currentRole()));
}

$error = '';

// -------------------------------------------------------
//  POST — Handle Login
// -------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $username = clean($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            $error = 'Please enter your username and password.';
        } else {
            $db   = getDB();
            $stmt = $db->prepare("
                SELECT u.*,
                       CASE
                           WHEN u.role IN ('Headmaster','Teacher','Admin')
                               THEN (SELECT t.fullName FROM Teacher t WHERE t.teacherID = u.referenceID)
                           WHEN u.role = 'StudentLeader'
                               THEN (SELECT s.fullName FROM Student s
                                     JOIN StudentLeader sl ON sl.studentID = s.studentID
                                     WHERE sl.leaderID = u.referenceID)
                       END AS fullName
                FROM Users u
                WHERE u.username = ? AND u.status = 'active'
                LIMIT 1
            ");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            

            if ($user && verifyPassword($password, $user['password'])) {
                session_regenerate_id(true);

                $_SESSION[SESS_LOGGED_IN]  = true;
                $_SESSION[SESS_USER_ID]    = $user['userID'];
                $_SESSION[SESS_USERNAME]   = $user['username'];
                $_SESSION[SESS_ROLE]       = $user['role'];
                $_SESSION[SESS_REF_ID]     = $user['referenceID'];
                $_SESSION[SESS_FULL_NAME]  = $user['fullName'];

                $db->prepare("UPDATE Users SET lastLogin = NOW() WHERE userID = ?")
                   ->execute([$user['userID']]);

                redirect(getDashboardURL($user['role']));
            } else {
                $error = 'Incorrect username or password. Please try again.';
            }
        }
    }
}

$csrf  = generateCSRF();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= APP_NAME ?></title>
    <!-- Weka hapa juu kabla ya links nyingine -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Login CSS -->
    <link rel="stylesheet" href="../assets/css/login.css">
</head>
<body>

<div class="login-card">

    <!-- Header -->
    <div class="card-header-section">
        
        <h2>Sign In</h2>
        <p>Select your account type and enter your credentials</p>
    </div>

    <!-- Role Tabs -->
    <div class="role-tabs">
        <button class="role-tab active" onclick="switchRole('headmaster', this)">
            <i class="bi bi-person-badge"></i>
            Head Teacher
        </button>
        <button class="role-tab" onclick="switchRole('teacher', this)">
            <i class="bi bi-person-workspace"></i>
            Teacher
        </button>
        <button class="role-tab" onclick="switchRole('leader', this)">
            <i class="bi bi-person-raised-hand"></i>
            Student Leader
        </button>
    </div>

    <!-- Error Message -->
    <?php if ($error): ?>
        <div class="alert-custom alert-danger-c">
            <i class="bi bi-exclamation-circle-fill"></i>
            <?= clean($error) ?>
        </div>
    <?php endif; ?>

    <!-- Flash Success Message -->
    <?php if ($flash && $flash['type'] === 'success'): ?>
        <div class="alert-custom alert-success-c">
            <i class="bi bi-check-circle-fill"></i>
            <?= clean($flash['message']) ?>
        </div>


        
    <?php endif; ?>


    

    <!-- Login Form -->
    <form method="POST" onsubmit="return handleSubmit(this)">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

        <!-- Username -->
        <div class="form-group">
            <label class="form-label" for="username">Username</label>
            <div class="input-wrap">
                <i class="bi bi-person icon-left"></i>
                <input
                    type="text"
                    id="username"
                    name="username"
                    class="form-control"
                    placeholder="Enter your employee number"
                    value="<?= clean($_POST['username'] ?? '') ?>"
                    autocomplete="username"
                    required
                >
            </div>
            <divv class="hint-text" id="hint-text">
                Student leaders: use format <strong>SG/001/2026</strong>
            </divv>
        </div>

        <!-- Password -->
        <div class="form-group">
            <label class="form-label" for="password">Password</label>
            <div class="input-wrap">
                <i class="bi bi-lock icon-left"></i>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    placeholder="••••••••"
                    autocomplete="current-password"
                    required
                >
                <button type="button" class="toggle-pw" onclick="togglePassword()" tabindex="-1">
                    <i class="bi bi-eye" id="pw-icon"></i>
                </button>
            </div>
        </div>

        <!-- Submit Button -->
        <button type="submit" class="btn-login" id="loginBtn">
            <span class="btn-text">
                <i class="bi bi-box-arrow-in-right"></i>
                Sign In
            </span>
            <div class="spinner"></div>
        </button>

        <!-- Forgot Password — below login button -->
        <div class="forgot-link">
            Forgot your password? <a href="#">Contact the administrator</a>
        </div>

    </form>

    <!-- Footer -->
    <div class="login-footer">
        &copy; <?= date('Y') ?> <?= APP_NAME ?> &mdash; Version <?= APP_VERSION ?>
    </div>

</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Login JS -->
<script src="../assets/js/login.js"></script>

</body>
</html>