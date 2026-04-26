<?php
// ============================================================
//  includes/functions.php
//  Global Helper Functions
// ============================================================

// -------------------------------------------------------
//  Safisha input — zuia XSS
// -------------------------------------------------------
function clean(string $val): string {
    return htmlspecialchars(strip_tags(trim($val)), ENT_QUOTES, 'UTF-8');
}

// -------------------------------------------------------
//  Auto-generate Student Leader LoginID
//  Format: SG/001/2026
// -------------------------------------------------------
function generateLeaderLoginID(int $year, PDO $db): string {
    $stmt = $db->prepare("
        SELECT loginID FROM StudentLeader
        WHERE academicYear = ?
        ORDER BY leaderID DESC LIMIT 1
    ");
    $stmt->execute([$year]);
    $last = $stmt->fetchColumn();

    if ($last) {
        // Extract number: SG/007/2026 → 7 → 8
        preg_match('/SG\/(\d+)\/\d+/', $last, $m);
        $nextNum = (int)($m[1] ?? 0) + 1;
    } else {
        $nextNum = 1;
    }

    return 'SG/' . str_pad($nextNum, 3, '0', STR_PAD_LEFT) . '/' . $year;
}

// -------------------------------------------------------
//  Check: Je, mwalimu anaweza kupangiwa duty?
//  Returns: ['eligible' => bool, 'reason' => string]
// -------------------------------------------------------
function checkTeacherEligibility(array $teacher): array {
    $dob        = new DateTime($teacher['dateOfBirth']);
    $retirement = new DateTime($teacher['retirementDate']);
    $today      = new DateTime();

    // Age check — miaka 60+
    $age = $today->diff($dob)->y;
    if ($age >= MAX_STAFF_AGE) {
        return [
            'eligible' => false,
            'reason'   => "Mwalimu ana miaka $age — amefika umri wa kustaafu (" . MAX_STAFF_AGE . " years)"
        ];
    }

    // Retirement check — miezi 6 au chini
    $monthsLeft = ($retirement->diff($today)->y * 12) + $retirement->diff($today)->m;
    if ($retirement > $today && $monthsLeft <= MIN_MONTHS_TO_RETIREMENT) {
        return [
            'eligible' => false,
            'reason'   => "Mwalimu amebakiwa miezi $monthsLeft tu kustaafu — chini ya miezi " . MIN_MONTHS_TO_RETIREMENT
        ];
    }

    // Tayari amestaafu
    if ($retirement <= $today) {
        return [
            'eligible' => false,
            'reason'   => 'Mwalimu ameshastaafu'
        ];
    }

    return ['eligible' => true, 'reason' => ''];
}

// -------------------------------------------------------
//  Check: Overlap ya dates kwenye duty schedule
//  Returns true kama kuna overlap (conflict)
// -------------------------------------------------------
function hasScheduleOverlap(string $startDate, string $endDate, PDO $db, ?int $excludeID = null): bool {
    $sql = "
        SELECT COUNT(*) FROM TeacherDutySchedule
        WHERE status != 'completed'
          AND (
            (startDate <= ? AND endDate >= ?)
            OR (startDate <= ? AND endDate >= ?)
            OR (startDate >= ? AND endDate <= ?)
          )
    ";
    $params = [$endDate, $startDate, $startDate, $startDate, $startDate, $endDate];

    if ($excludeID) {
        $sql .= " AND dutyScheduleID != ?";
        $params[] = $excludeID;
    }

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn() > 0;
}

// -------------------------------------------------------
//  Hesabu attendance percentage kwa class na date
// -------------------------------------------------------
function getAttendancePercentage(int $classID, string $date, PDO $db): float {
    $stmt = $db->prepare("
        SELECT
            COUNT(*) as total,
            SUM(CASE WHEN sa.status = 'present' THEN 1 ELSE 0 END) as present
        FROM StudentAttendance sa
        JOIN AssignStudentClass asc2 ON asc2.assignStudentClassID = sa.assignStudentClassID
        WHERE asc2.classID = ? AND sa.date = ?
    ");
    $stmt->execute([$classID, $date]);
    $row = $stmt->fetch();

    if (!$row || $row['total'] == 0) return 0.0;
    return round(($row['present'] / $row['total']) * 100, 2);
}

// -------------------------------------------------------
//  Format Date: 2026-04-14 → 14th April 2026
// -------------------------------------------------------
function formatDate(string $date): string {
    return date('jS F Y', strtotime($date));
}

// -------------------------------------------------------
//  Badge ya HTML kulingana na status
// -------------------------------------------------------
function statusBadge(string $status): string {
    $map = [
        'active'      => 'success',
        'inactive'    => 'secondary',
        'pending'     => 'warning',
        'on_progress' => 'primary',
        'completed'   => 'success',
        'accepted'    => 'success',
        'rejected'    => 'danger',
        'present'     => 'success',
        'absent'      => 'danger',
        'sick'        => 'warning',
        'permitted'   => 'info',
    ];
    $color = $map[$status] ?? 'secondary';
    $label = ucfirst(str_replace('_', ' ', $status));
    return "<span class=\"badge bg-{$color}\">{$label}</span>";
}

// -------------------------------------------------------
//  Hash Password
// -------------------------------------------------------
function hashPassword(string $password): string {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

function verifyPassword(string $password, string $hash): bool {
    return password_verify($password, $hash);
}

// -------------------------------------------------------
//  Redirect na message
// -------------------------------------------------------
function redirect(string $url, string $flashType = '', string $flashMsg = ''): void {
    if ($flashType && $flashMsg) {
        setFlash($flashType, $flashMsg);
    }
    header("Location: $url");
    exit;
}