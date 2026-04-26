<?php
// ============================================================
//  config/session.php
//  Session Start, Security & Helper Functions
// ============================================================

require_once __DIR__ . '/constants.php';

// Anzisha session kwa usalama
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_samesite', 'Strict');
    session_start();
}

// -------------------------------------------------------
//  Je, mtumiaji ameingia?
// -------------------------------------------------------
function isLoggedIn(): bool {
    return isset($_SESSION[SESS_LOGGED_IN]) && $_SESSION[SESS_LOGGED_IN] === true;
}

// -------------------------------------------------------
//  Pata role ya mtumiaji wa sasa
// -------------------------------------------------------
function currentRole(): string {
    return $_SESSION[SESS_ROLE] ?? '';
}

function currentUserID(): int {
    return (int)($_SESSION[SESS_USER_ID] ?? 0);
}

function currentRefID(): int {
    return (int)($_SESSION[SESS_REF_ID] ?? 0);
}

function currentFullName(): string {
    return $_SESSION[SESS_FULL_NAME] ?? '';
}

// -------------------------------------------------------
//  Redirect kwa login kama hajaingai
// -------------------------------------------------------
function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }
}

// -------------------------------------------------------
//  Thibitisha role — redirect kama role haifai
// -------------------------------------------------------
function requireRole(array $allowedRoles): void {
    requireLogin();
    if (!in_array(currentRole(), $allowedRoles, true)) {
        header('Location: ' . BASE_URL . '/index.php?error=unauthorized');
        exit;
    }
}

// -------------------------------------------------------
//  Je, mwalimu ni Class Teacher wa mwaka husika?
// -------------------------------------------------------
function isClassTeacher(int $teacherID, ?int $year = null): bool {
    require_once __DIR__ . '/database.php';
    $year = $year ?? (int)date('Y');
    $db   = getDB();
    $stmt = $db->prepare("
        SELECT COUNT(*) FROM AssignTeacherClass
        WHERE teacherID = ? AND academicYear = ? AND status = 'active'
    ");
    $stmt->execute([$teacherID, $year]);
    return $stmt->fetchColumn() > 0;
}

// -------------------------------------------------------
//  Je, mwalimu ni TOD wiki hii?
// -------------------------------------------------------
function isCurrentTOD(int $teacherID): bool {
    require_once __DIR__ . '/database.php';
    $db   = getDB();
    $stmt = $db->prepare("
        SELECT COUNT(*) FROM TeacherDutySchedule
        WHERE teacherID = ?
          AND status = 'on_progress'
          AND CURDATE() BETWEEN startDate AND endDate
    ");
    $stmt->execute([$teacherID]);
    return $stmt->fetchColumn() > 0;
}

// -------------------------------------------------------
//  Set Flash Message (inaonekana mara moja tu)
// -------------------------------------------------------
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// -------------------------------------------------------
//  CSRF Protection
// -------------------------------------------------------
function generateCSRF(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRF(string $token): bool {
    return isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

// -------------------------------------------------------
//  Pata dashboard URL kulingana na role
// -------------------------------------------------------
function getDashboardURL(string $role): string {
    return match($role) {
        ROLE_ADMIN          => BASE_URL . '/modules/admin/dashboard.php',
        ROLE_HEADMASTER     => BASE_URL . '/modules/headmaster/dashboard.php',
        ROLE_TEACHER        => BASE_URL . '/modules/teacher/dashboard.php',
        ROLE_STUDENT_LEADER => BASE_URL . '/modules/student_leader/dashboard.php',
        default             => BASE_URL . '/auth/login.php',
    };
}
