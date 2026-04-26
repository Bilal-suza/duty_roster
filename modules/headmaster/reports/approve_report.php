<?php
// ============================================================
//  modules/headmaster/reports/approve_report.php
//  HM anakagua ripoti za TOD — anakubali au anakataa na sababu
//  TOD ataona jibu na atatoa maelezo zaidi kisha atasubmit tena
// ============================================================
define('ALLOWED_ROLES', ['Headmaster']);
require_once __DIR__ . '/../../../includes/auth_check.php';

$db = getDB();

// Angalia kama kuna report maalum ya kuona
$reportID = (int)($_GET['id'] ?? 0);

// Handle approve/reject action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Invalid request.');
        redirect(BASE_URL . '/modules/headmaster/reports/approve_report.php');
    }

    $rID     = (int)($_POST['reportID'] ?? 0);
    $action  = clean($_POST['action']);
    $comment = clean($_POST['hmComment'] ?? '');

    if (!$rID) {
        setFlash('error', 'Report not found.');
        redirect(BASE_URL . '/modules/headmaster/reports/approve_report.php');
    }

    if ($action === 'approve') {
        // Kubali ripoti
        $db->prepare("
            UPDATE TODDailyReport SET
                headmasterApproval = 'approved',
                headmasterComment  = ?,
                approvedBy         = ?,
                headmasterSignedAt = NOW()
            WHERE reportID = ?
        ")->execute([$comment, currentRefID(), $rID]);

        // Ongeza comment ya HM
        if (!empty($comment)) {
            $db->prepare("
                INSERT INTO Comments (reportID, description, commentType, status, teacherID, date)
                VALUES (?, ?, 'HEADMASTER', 'accepted', ?, CURDATE())
            ")->execute([$rID, $comment, currentRefID()]);
        }

        setFlash('success', 'Report approved successfully.');

    } elseif ($action === 'reject') {
        // Kataa ripoti — comment ya sababu inahitajika
        if (empty($comment)) {
            setFlash('error', 'Please provide a reason for rejection.');
            redirect(BASE_URL . '/modules/headmaster/reports/approve_report.php?id=' . $rID);
        }

        $db->prepare("
            UPDATE TODDailyReport SET
                headmasterApproval = 'rejected',
                headmasterComment  = ?,
                approvedBy         = ?,
                headmasterSignedAt = NOW()
            WHERE reportID = ?
        ")->execute([$comment, currentRefID(), $rID]);

        // Rudisha status ili TOD aweze kujibu
        $db->prepare("
            UPDATE TODDailyReport SET todSigned = 0 WHERE reportID = ?
        ")->execute([$rID]);

        // Ongeza comment ya rejection
        $db->prepare("
            INSERT INTO Comments (reportID, description, commentType, status, teacherID, date)
            VALUES (?, ?, 'HEADMASTER', 'rejected', ?, CURDATE())
        ")->execute([$rID, $comment, currentRefID()]);

        setFlash('success', 'Report rejected. TOD has been notified and can respond.');
    }

    redirect(BASE_URL . '/modules/headmaster/reports/approve_report.php');
}

// Pata ripoti zote zinazongoja au zote kama hakuna filter
$statusFilter = clean($_GET['status'] ?? 'pending');

$reports = $db->prepare("
    SELECT tdr.*, t.fullName AS todName, t.empNo,
           tds.term, tds.startDate AS weekStart, tds.endDate AS weekEnd
    FROM TODDailyReport tdr
    JOIN TeacherDutySchedule tds ON tds.dutyScheduleID = tdr.dutyScheduleID
    JOIN Teacher t ON t.teacherID = tds.teacherID
    WHERE (:status = 'all' OR tdr.headmasterApproval = :status2)
      AND tdr.todSigned = 1
    ORDER BY tdr.date DESC
");
$reports->execute([':status' => $statusFilter, ':status2' => $statusFilter]);
$reports = $reports->fetchAll();

// Kama kuna report maalum — pata taarifa zake kamili
$selectedReport = null;
$reportComments = [];

if ($reportID) {
    $sel = $db->prepare("
        SELECT tdr.*, t.fullName AS todName, t.empNo,
               tds.term, tds.startDate AS weekStart, tds.endDate AS weekEnd
        FROM TODDailyReport tdr
        JOIN TeacherDutySchedule tds ON tds.dutyScheduleID = tdr.dutyScheduleID
        JOIN Teacher t ON t.teacherID = tds.teacherID
        WHERE tdr.reportID = ?
    ");
    $sel->execute([$reportID]);
    $selectedReport = $sel->fetch();

    // Pata comments za report hii
    $comStmt = $db->prepare("
        SELECT c.*, t.fullName AS commenterName
        FROM Comments c
        JOIN Teacher t ON t.teacherID = c.teacherID
        WHERE c.reportID = ?
        ORDER BY c.createdAt ASC
    ");
    $comStmt->execute([$reportID]);
    $reportComments = $comStmt->fetchAll();
}

// Pata attendance summary kwa report iliyochaguliwa
$attendanceSummary = [];
if ($selectedReport) {
    $attStmt = $db->prepare("
        SELECT c.className, c.letter,
               SUM(CASE WHEN sa.status = 'present'   AND s.gender = 'Male'   THEN 1 ELSE 0 END) AS mPresent,
               SUM(CASE WHEN sa.status = 'present'   AND s.gender = 'Female' THEN 1 ELSE 0 END) AS fPresent,
               SUM(CASE WHEN sa.status = 'absent'    AND s.gender = 'Male'   THEN 1 ELSE 0 END) AS mAbsent,
               SUM(CASE WHEN sa.status = 'absent'    AND s.gender = 'Female' THEN 1 ELSE 0 END) AS fAbsent,
               SUM(CASE WHEN sa.status = 'sick'      AND s.gender = 'Male'   THEN 1 ELSE 0 END) AS mSick,
               SUM(CASE WHEN sa.status = 'sick'      AND s.gender = 'Female' THEN 1 ELSE 0 END) AS fSick,
               SUM(CASE WHEN sa.status = 'permitted' AND s.gender = 'Male'   THEN 1 ELSE 0 END) AS mPermitted,
               SUM(CASE WHEN sa.status = 'permitted' AND s.gender = 'Female' THEN 1 ELSE 0 END) AS fPermitted,
               COUNT(asc2.assignStudentClassID) AS totalRegistered
        FROM StudentAttendance sa
        JOIN AssignStudentClass asc2 ON asc2.assignStudentClassID = sa.assignStudentClassID
        JOIN Student s ON s.studentID = asc2.studentID
        JOIN Class c ON c.classID = asc2.classID
        WHERE sa.date = ?
        GROUP BY c.classID, c.className, c.letter
        ORDER BY c.className, c.letter
    ");
    $attStmt->execute([$selectedReport['date']]);
    $attendanceSummary = $attStmt->fetchAll();
}

$flash     = getFlash();
$csrf      = generateCSRF();
$pageTitle = 'Approve Reports';
require_once __DIR__ . '/../../../includes/page_start.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>TOD Reports</h1>
        <p>Review and approve daily duty reports submitted by Teachers on Duty</p>
    </div>
</div>

<?php if ($flash): ?>
<div class="alert-box <?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
    <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle-fill' : 'exclamation-circle-fill' ?>"></i>
    <div><?= clean($flash['message']) ?></div>
</div>
<?php endif; ?>

<!-- Filter tabs -->
<div style="display:flex;gap:8px;margin-bottom:20px;">
    <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All Reports'] as $val => $label): ?>
    <a href="?status=<?= $val ?>"
       class="btn-outline-custom <?= $statusFilter === $val ? 'btn-primary-custom' : '' ?>"
       style="font-size:0.82rem;padding:7px 14px;">
        <?= $label ?>
        <?php if ($val === 'pending'): ?>
            <?php
            $pendingCount = $db->query("SELECT COUNT(*) FROM TODDailyReport WHERE headmasterApproval = 'pending' AND todSigned = 1")->fetchColumn();
            if ($pendingCount > 0): ?>
                <span style="background:#ef4444;color:white;border-radius:20px;padding:1px 7px;font-size:0.65rem;margin-left:4px;"><?= $pendingCount ?></span>
            <?php endif; ?>
        <?php endif; ?>
    </a>
    <?php endforeach; ?>
</div>

<div style="display:grid;grid-template-columns:360px 1fr;gap:24px;align-items:start;">

    <!-- Orodha ya ripoti upande wa kushoto -->
    <div>
        <?php if (empty($reports)): ?>
        <div class="card-custom" style="padding:32px;text-align:center;color:var(--muted);">
            <i class="bi bi-clipboard-check" style="font-size:40px;display:block;margin-bottom:12px;opacity:0.3;"></i>
            <?= $statusFilter === 'pending' ? 'No pending reports — all caught up!' : 'No reports found.' ?>
        </div>
        <?php else: ?>
        <?php foreach ($reports as $r): ?>
        <a href="?status=<?= $statusFilter ?>&id=<?= $r['reportID'] ?>"
           style="display:block;text-decoration:none;margin-bottom:10px;">
            <div class="card-custom" style="padding:16px 18px;border:2px solid <?= $reportID == $r['reportID'] ? 'var(--primary-light)' : 'transparent' ?>;transition:border-color 0.2s;">
                <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;">
                    <div style="flex:1;overflow:hidden;">
                        <div style="font-weight:700;font-size:0.9rem;color:var(--text);margin-bottom:3px;">
                            <?= clean($r['todName']) ?>
                        </div>
                        <div style="font-size:0.78rem;color:var(--muted);">
                            <?= formatDate($r['date']) ?> &mdash; <?= clean($r['term']) ?>
                        </div>
                    </div>
                    <div>
                        <?php
                        $badgeClass = match($r['headmasterApproval']) {
                            'approved' => 'badge-success',
                            'rejected' => 'badge-danger',
                            default    => 'badge-warning'
                        };
                        ?>
                        <span class="badge-custom <?= $badgeClass ?>" style="font-size:0.65rem;">
                            <?= ucfirst($r['headmasterApproval']) ?>
                        </span>
                    </div>
                </div>
                <?php if ($r['generalCleanliness']): ?>
                <div style="margin-top:8px;font-size:0.78rem;color:var(--muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                    <?= clean(substr($r['generalCleanliness'], 0, 60)) ?>...
                </div>
                <?php endif; ?>
            </div>
        </a>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Taarifa kamili ya report iliyochaguliwa -->
    <div>
        <?php if (!$selectedReport): ?>
        <div class="card-custom" style="padding:60px;text-align:center;color:var(--muted);">
            <i class="bi bi-arrow-left-circle" style="font-size:48px;display:block;margin-bottom:16px;opacity:0.2;"></i>
            <p>Select a report from the list to view details</p>
        </div>
        <?php else: ?>

        <!-- Report header -->
        <div class="card-custom" style="margin-bottom:16px;">
            <div class="card-header-custom">
                <div>
                    <h5>Report: <?= clean($selectedReport['todName']) ?></h5>
                    <div style="font-size:0.8rem;color:var(--muted);">
                        <?= formatDate($selectedReport['date']) ?> &mdash; <?= clean($selectedReport['term']) ?>
                        &mdash; Week: <?= date('M j', strtotime($selectedReport['weekStart'])) ?> to <?= date('M j', strtotime($selectedReport['weekEnd'])) ?>
                    </div>
                </div>
                <?= statusBadge($selectedReport['headmasterApproval']) ?>
            </div>

            <div class="card-body-custom">
                <!-- Attendance percentage -->
                <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:12px;margin-bottom:20px;">
                    <div style="background:var(--bg-main);border-radius:10px;padding:14px;text-align:center;">
                        <div style="font-family:'Sora',sans-serif;font-size:1.8rem;font-weight:700;color:var(--primary);">
                            <?= $selectedReport['attendancePercentage'] ?? '—' ?>%
                        </div>
                        <div style="font-size:0.75rem;color:var(--muted);">Attendance Rate</div>
                    </div>
                    <div style="background:var(--bg-main);border-radius:10px;padding:14px;text-align:center;">
                        <div style="font-family:'Sora',sans-serif;font-size:1.8rem;font-weight:700;color:#059669;">
                            <?= $selectedReport['attendanceTotal'] ?? '—' ?>
                        </div>
                        <div style="font-size:0.75rem;color:var(--muted);">Total Present</div>
                    </div>
                </div>

                <!-- Taarifa za TOD -->
                <?php
                $fields = [
                    'generalCleanliness' => ['label' => 'General Cleanliness', 'icon' => 'bi-stars'],
                    'specialEvents'      => ['label' => 'Special Events',       'icon' => 'bi-calendar-event'],
                    'schoolActivities'   => ['label' => 'School Activities',    'icon' => 'bi-activity'],
                    'schoolSecurity'     => ['label' => 'School Security',      'icon' => 'bi-shield-check'],
                    'todComments'        => ['label' => 'TOD Comments',         'icon' => 'bi-chat-text'],
                ];
                foreach ($fields as $key => $meta):
                    if (empty($selectedReport[$key])) continue;
                ?>
                <div style="margin-bottom:14px;">
                    <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:var(--muted);margin-bottom:5px;">
                        <i class="bi <?= $meta['icon'] ?> me-1"></i><?= $meta['label'] ?>
                    </div>
                    <div style="background:var(--bg-main);border-radius:8px;padding:12px;font-size:0.875rem;line-height:1.6;">
                        <?= clean($selectedReport[$key]) ?>
                    </div>
                </div>
                <?php endforeach; ?>

                <!-- Attendance table kama ipo -->
                <?php if (!empty($attendanceSummary)): ?>
                <div style="margin-bottom:16px;">
                    <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:var(--muted);margin-bottom:8px;">
                        <i class="bi bi-table me-1"></i>Attendance by Class
                    </div>
                    <div style="overflow-x:auto;">
                        <table style="width:100%;border-collapse:collapse;font-size:0.78rem;">
                            <thead>
                                <tr style="background:#f8fafc;">
                                    <th style="padding:8px;border:1px solid var(--border);text-align:left;">Class</th>
                                    <th style="padding:8px;border:1px solid var(--border);text-align:center;">Registered</th>
                                    <th style="padding:8px;border:1px solid var(--border);text-align:center;" colspan="2">Present</th>
                                    <th style="padding:8px;border:1px solid var(--border);text-align:center;" colspan="2">Absent</th>
                                    <th style="padding:8px;border:1px solid var(--border);text-align:center;" colspan="2">Sick</th>
                                    <th style="padding:8px;border:1px solid var(--border);text-align:center;" colspan="2">Permitted</th>
                                </tr>
                                <tr style="background:#f8fafc;">
                                    <th style="padding:4px 8px;border:1px solid var(--border);"></th>
                                    <th style="padding:4px 8px;border:1px solid var(--border);text-align:center;">Total</th>
                                    <th style="padding:4px 8px;border:1px solid var(--border);text-align:center;">M</th>
                                    <th style="padding:4px 8px;border:1px solid var(--border);text-align:center;">F</th>
                                    <th style="padding:4px 8px;border:1px solid var(--border);text-align:center;">M</th>
                                    <th style="padding:4px 8px;border:1px solid var(--border);text-align:center;">F</th>
                                    <th style="padding:4px 8px;border:1px solid var(--border);text-align:center;">M</th>
                                    <th style="padding:4px 8px;border:1px solid var(--border);text-align:center;">F</th>
                                    <th style="padding:4px 8px;border:1px solid var(--border);text-align:center;">M</th>
                                    <th style="padding:4px 8px;border:1px solid var(--border);text-align:center;">F</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendanceSummary as $row): ?>
                                <tr>
                                    <td style="padding:7px 8px;border:1px solid var(--border);font-weight:600;"><?= clean($row['className']) ?> <?= clean($row['letter']) ?></td>
                                    <td style="padding:7px 8px;border:1px solid var(--border);text-align:center;"><?= $row['totalRegistered'] ?></td>
                                    <td style="padding:7px 8px;border:1px solid var(--border);text-align:center;color:#059669;"><?= $row['mPresent'] ?></td>
                                    <td style="padding:7px 8px;border:1px solid var(--border);text-align:center;color:#059669;"><?= $row['fPresent'] ?></td>
                                    <td style="padding:7px 8px;border:1px solid var(--border);text-align:center;color:#dc2626;"><?= $row['mAbsent'] ?></td>
                                    <td style="padding:7px 8px;border:1px solid var(--border);text-align:center;color:#dc2626;"><?= $row['fAbsent'] ?></td>
                                    <td style="padding:7px 8px;border:1px solid var(--border);text-align:center;color:#d97706;"><?= $row['mSick'] ?></td>
                                    <td style="padding:7px 8px;border:1px solid var(--border);text-align:center;color:#d97706;"><?= $row['fSick'] ?></td>
                                    <td style="padding:7px 8px;border:1px solid var(--border);text-align:center;color:#0891b2;"><?= $row['mPermitted'] ?></td>
                                    <td style="padding:7px 8px;border:1px solid var(--border);text-align:center;color:#0891b2;"><?= $row['fPermitted'] ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Comments zilizopo -->
                <?php if (!empty($reportComments)): ?>
                <div style="margin-bottom:16px;">
                    <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:var(--muted);margin-bottom:8px;">
                        <i class="bi bi-chat-dots me-1"></i>Comments History
                    </div>
                    <?php foreach ($reportComments as $c): ?>
                    <div style="background:<?= $c['commentType'] === 'HEADMASTER' ? '#f0f4f8' : '#f0fdf4' ?>;border-radius:10px;padding:12px 14px;margin-bottom:8px;">
                        <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
                            <strong style="font-size:0.8rem;color:var(--primary);">
                                <?= $c['commentType'] === 'HEADMASTER' ? '🏫 Head Teacher' : '👨‍🏫 TOD' ?>
                                — <?= clean($c['commenterName']) ?>
                            </strong>
                            <span style="font-size:0.72rem;color:var(--muted);"><?= formatDate($c['date']) ?></span>
                        </div>
                        <div style="font-size:0.875rem;line-height:1.5;"><?= clean($c['description']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Fomu ya approve/reject — inaonekana tu kama bado haijaamuliwa -->
        <?php if ($selectedReport['headmasterApproval'] === 'pending'): ?>
        <div class="card-custom">
            <div class="card-header-custom">
                <h5><i class="bi bi-check2-square me-2"></i>Your Decision</h5>
            </div>
            <div class="card-body-custom">
                <form method="POST" id="decisionForm">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <input type="hidden" name="reportID" value="<?= $selectedReport['reportID'] ?>">
                    <input type="hidden" name="action" id="decisionAction" value="">

                    <div class="fg" style="margin-bottom:16px;">
                        <label>Comment / Reason <span id="reqLabel" style="display:none;color:#dc2626;">*</span></label>
                        <textarea name="hmComment" id="hmComment" rows="3"
                                  placeholder="Optional for approval. Required if rejecting — explain why."></textarea>
                        <span class="field-hint">If rejecting, provide a clear reason. TOD will read this and can respond.</span>
                    </div>

                    <div style="display:flex;gap:10px;">
                        <button type="button" onclick="submitDecision('approve')"
                                class="btn-primary-custom" style="flex:1;justify-content:center;background:#059669;">
                            <i class="bi bi-check-circle"></i> Approve Report
                        </button>
                        <button type="button" onclick="submitDecision('reject')"
                                class="btn-primary-custom" style="flex:1;justify-content:center;background:#dc2626;">
                            <i class="bi bi-x-circle"></i> Reject Report
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <?php elseif ($selectedReport['headmasterApproval'] === 'rejected'): ?>
        <!-- Ikiwa imekataliwa — onyesha HM comment na subiri TOD ajibu -->
        <div class="alert-box warning">
            <i class="bi bi-hourglass-split"></i>
            <div>
                <strong>Report Rejected</strong> — Waiting for TOD to respond and resubmit.
                <?php if ($selectedReport['headmasterComment']): ?>
                <div style="margin-top:6px;font-size:0.82rem;">
                    Reason given: <em><?= clean($selectedReport['headmasterComment']) ?></em>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <?php else: ?>
        <!-- Imekubaliwa -->
        <div class="alert-box success">
            <i class="bi bi-check-circle-fill"></i>
            <div>
                <strong>Report Approved</strong> on <?= $selectedReport['headmasterSignedAt'] ? formatDate(date('Y-m-d', strtotime($selectedReport['headmasterSignedAt']))) : '—' ?>
            </div>
        </div>
        <?php endif; ?>

        <?php endif; // end selectedReport ?>
    </div>
</div>

<?php $inlineScript = <<<'JS'
function submitDecision(action) {
    const comment = document.getElementById('hmComment').value.trim();

    if (action === 'reject' && !comment) {
        alert('Please provide a reason for rejection. TOD needs to know what to fix.');
        document.getElementById('hmComment').focus();
        return;
    }

    const label = action === 'approve' ? 'approve' : 'REJECT';
    if (!confirm(`Are you sure you want to ${label} this report?`)) return;

    document.getElementById('decisionAction').value = action;
    document.getElementById('decisionForm').submit();
}
JS;
?>
<?php require_once __DIR__ . '/../../../includes/page_end.php'; ?>