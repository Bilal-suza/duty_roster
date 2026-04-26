<?php
// ============================================================
//  modules/headmaster/schedule/assign_leader.php
//  Assign student leaders kwa TOD schedule husika
//  NB: Attendance duty haipangiwa leader — ni ya class teacher
// ============================================================
define('ALLOWED_ROLES', ['Headmaster']);
require_once __DIR__ . '/../../../includes/auth_check.php';

$db = getDB();

// Pata schedule ID kutoka URL
$scheduleID = (int)($_GET['id'] ?? 0);
if (!$scheduleID) {
    setFlash('error', 'No schedule selected.');
    redirect(BASE_URL . '/modules/headmaster/schedule/list.php');
}

// Pata taarifa za schedule hii
$schedule = $db->prepare("
    SELECT tds.*, t.fullName AS todName, t.empNo
    FROM TeacherDutySchedule tds
    JOIN Teacher t ON t.teacherID = tds.teacherID
    WHERE tds.dutyScheduleID = ?
");
$schedule->execute([$scheduleID]);
$schedule = $schedule->fetch();

if (!$schedule) {
    setFlash('error', 'Schedule not found.');
    redirect(BASE_URL . '/modules/headmaster/schedule/list.php');
}

// Pata duties zote ISIPOKUWA attendance — attendance ni ya class teacher
$duties = $db->query("
    SELECT * FROM Duty
    WHERE status = 'active'
      AND LOWER(dutyName) NOT LIKE '%attendance%'
    ORDER BY dutyName
")->fetchAll();

// Pata leaders wanaofanya kazi mwaka huu
$leaders = $db->query("
    SELECT sl.leaderID, sl.loginID, sl.position, s.fullName, s.gender
    FROM StudentLeader sl
    JOIN Student s ON s.studentID = sl.studentID
    WHERE sl.status = 'active' AND sl.academicYear = " . CURRENT_ACADEMIC_YEAR . "
    ORDER BY s.fullName
")->fetchAll();

// Pata assignments zilizopo kwa schedule hii
$existingAssignments = $db->prepare("
    SELECT al.*, s.fullName AS leaderName, sl.position, sl.loginID
    FROM AssignLeader al
    JOIN StudentLeader sl ON sl.leaderID = al.leaderID
    JOIN Student s ON s.studentID = sl.studentID
    WHERE al.dutyScheduleID = ? AND al.status = 'active'
    ORDER BY s.fullName
");
$existingAssignments->execute([$scheduleID]);
$existingAssignments = $existingAssignments->fetchAll();

$errors = [];

// Handle assign leader
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'assign') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request.';
    } else {
        $leaderID = (int)($_POST['leaderID'] ?? 0);

        if (!$leaderID) {
            $errors[] = 'Please select a student leader.';
        }

        // Angalia leader huyo hayupo tayari kwenye schedule hii
        if (empty($errors)) {
            $check = $db->prepare("
                SELECT COUNT(*) FROM AssignLeader
                WHERE leaderID = ? AND dutyScheduleID = ? AND status = 'active'
            ");
            $check->execute([$leaderID, $scheduleID]);
            if ($check->fetchColumn() > 0) {
                $errors[] = 'This leader is already assigned to this schedule.';
            }
        }

        if (empty($errors)) {
            $db->prepare("
                INSERT INTO AssignLeader
                    (leaderID, dutyScheduleID, assignedBy, status)
                VALUES (?, ?, ?, 'active')
            ")->execute([$leaderID, $scheduleID, currentRefID()]);

            setFlash('success', 'Leader assigned successfully.');
            redirect(BASE_URL . '/modules/headmaster/schedule/assign_leader.php?id=' . $scheduleID);
        }
    }
}

// Handle remove leader assignment
if (isset($_GET['remove']) && is_numeric($_GET['remove'])) {
    $db->prepare("UPDATE AssignLeader SET status = 'inactive' WHERE assignLeaderID = ?")
       ->execute([$_GET['remove']]);
    setFlash('success', 'Leader assignment removed.');
    redirect(BASE_URL . '/modules/headmaster/schedule/assign_leader.php?id=' . $scheduleID);
}

$flash     = getFlash();
$csrf      = generateCSRF();
$pageTitle = 'Assign Leaders';
require_once __DIR__ . '/../../../includes/page_start.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Assign Student Leaders</h1>
        <p>TOD: <strong><?= clean($schedule['todName']) ?></strong> &mdash;
           <?= formatDate($schedule['startDate']) ?> to <?= formatDate($schedule['endDate']) ?></p>
    </div>
    <div class="page-header-actions">
        <a href="<?= BASE_URL ?>/modules/headmaster/schedule/list.php" class="btn-outline-custom">
            <i class="bi bi-arrow-left"></i> Back to Schedule
        </a>
    </div>
</div>

<!-- Maelezo ya muhimu -->
<div class="alert-box info" style="margin-bottom:20px;">
    <i class="bi bi-info-circle-fill"></i>
    <div>
        <strong>Note:</strong> Leaders assigned here will assist the TOD for this week.
        <strong>Attendance duty is handled by class teachers only</strong> and is not assigned to leaders.
        TOD will assign specific duties to each leader after they are added here.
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

<div style="display:grid;grid-template-columns:340px 1fr;gap:24px;align-items:start;">

    <!-- Fomu ya kuassign leader -->
    <div>
        <!-- Schedule info card -->
        <div class="form-card" style="margin-bottom:16px;">
            <div class="form-card-body" style="padding:20px;">
                <div class="form-section-title">Schedule Info</div>
                <div style="display:flex;flex-direction:column;gap:10px;font-size:0.875rem;">
                    <div style="display:flex;justify-content:space-between;">
                        <span style="color:var(--muted);">TOD</span>
                        <strong><?= clean($schedule['todName']) ?></strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;">
                        <span style="color:var(--muted);">Term</span>
                        <span class="badge-custom badge-primary"><?= clean($schedule['term']) ?></span>
                    </div>
                    <div style="display:flex;justify-content:space-between;">
                        <span style="color:var(--muted);">Period</span>
                        <span style="font-size:0.8rem;"><?= date('M j', strtotime($schedule['startDate'])) ?> — <?= date('M j, Y', strtotime($schedule['endDate'])) ?></span>
                    </div>
                    <div style="display:flex;justify-content:space-between;">
                        <span style="color:var(--muted);">Leaders</span>
                        <span class="badge-custom badge-<?= count($existingAssignments) > 0 ? 'success' : 'warning' ?>"><?= count($existingAssignments) ?> assigned</span>
                    </div>
                    <div style="display:flex;justify-content:space-between;">
                        <span style="color:var(--muted);">Available Duties</span>
                        <span class="badge-custom badge-info"><?= count($duties) ?> duties</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Fomu ya kuongeza leader -->
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <input type="hidden" name="action" value="assign">
            <div class="form-card">
                <div class="form-card-header">
                    <div class="form-card-icon"><i class="bi bi-person-plus"></i></div>
                    <div><h4>Add Leader</h4><p>Assign a student leader to assist this TOD</p></div>
                </div>
                <div class="form-card-body">
                    <div class="fg">
                        <label>Select Student Leader <span class="req">*</span></label>
                        <select name="leaderID" required>
                            <option value="">-- Select Leader --</option>
                            <?php foreach ($leaders as $l): ?>
                            <option value="<?= $l['leaderID'] ?>">
                                <?= clean($l['fullName']) ?> — <?= clean($l['position']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($leaders)): ?>
                        <span class="field-hint" style="color:var(--accent);">
                            No active leaders for <?= CURRENT_ACADEMIC_YEAR ?>. 
                            <a href="<?= BASE_URL ?>/modules/headmaster/leaders/list.php">Register leaders first →</a>
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="form-card-footer">
                    <button type="submit" class="btn-primary-custom" style="width:100%;justify-content:center;"
                            <?= empty($leaders) ? 'disabled' : '' ?>>
                        <i class="bi bi-person-plus"></i> Assign Leader
                    </button>
                </div>
            </div>
        </form>

        <!-- Duties zilizopo (view only — TOD ataassign) -->
        <div class="form-card" style="margin-top:16px;">
            <div class="form-card-header">
                <div class="form-card-icon" style="background:rgba(5,150,105,0.1);"><i class="bi bi-list-task" style="color:#059669;"></i></div>
                <div><h4>Available Duties</h4><p>TOD will assign these to leaders</p></div>
            </div>
            <div class="form-card-body" style="padding:16px;">
                <?php foreach ($duties as $d): ?>
                <div style="display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid var(--border);">
                    <i class="bi bi-check2-circle" style="color:#059669;font-size:16px;flex-shrink:0;"></i>
                    <span style="font-size:0.875rem;font-weight:500;"><?= clean($d['dutyName']) ?></span>
                </div>
                <?php endforeach; ?>
                <div style="display:flex;align-items:center;gap:10px;padding:8px 0;opacity:0.5;">
                    <i class="bi bi-x-circle" style="color:#dc2626;font-size:16px;flex-shrink:0;"></i>
                    <span style="font-size:0.875rem;font-weight:500;text-decoration:line-through;">Attendance</span>
                    <span style="font-size:0.7rem;color:var(--muted);">(Class Teacher only)</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Orodha ya leaders waliokuwa assigned -->
    <div class="data-table-wrap">
        <div class="table-toolbar">
            <h5 style="margin:0;font-size:0.95rem;font-weight:700;">
                Assigned Leaders — <?= count($existingAssignments) ?> total
            </h5>
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Login ID</th>
                    <th>Position</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($existingAssignments)): ?>
                <tr>
                    <td colspan="5" style="text-align:center;padding:40px;color:var(--muted);">
                        <i class="bi bi-people" style="font-size:36px;display:block;margin-bottom:10px;opacity:0.3;"></i>
                        No leaders assigned yet.<br>
                        <small>Add leaders using the form on the left.</small>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($existingAssignments as $i => $a): ?>
                <tr>
                    <td style="color:var(--muted);"><?= $i + 1 ?></td>
                    <td>
                        <div class="table-name-cell">
                            <div class="table-avatar"><?= strtoupper(substr($a['leaderName'], 0, 1)) ?></div>
                            <span class="t-name"><?= clean($a['leaderName']) ?></span>
                        </div>
                    </td>
                    <td>
                        <code style="background:#f1f5f9;padding:3px 8px;border-radius:5px;font-size:0.82rem;color:var(--primary);">
                            <?= clean($a['loginID']) ?>
                        </code>
                    </td>
                    <td style="font-size:0.85rem;"><?= clean($a['position']) ?></td>
                    <td>
                        <a href="?id=<?= $scheduleID ?>&remove=<?= $a['assignLeaderID'] ?>"
                           class="btn-action danger" title="Remove"
                           data-confirm-delete data-name="<?= clean($a['leaderName']) ?>'s assignment">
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