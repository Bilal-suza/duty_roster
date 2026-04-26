<?php
// ============================================================
//  pdf/generate_attendance.php
//  Tengeneza PDF ya attendance — muundo kama physical duty book
//  Inatumia mPDF au TCPDF kama ipo, vinginevyo HTML print view
// ============================================================
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$db = getDB();

$filterDate  = clean($_GET['date']  ?? date('Y-m-d'));
$filterClass = (int)($_GET['class'] ?? 0);

// Pata data ya attendance
$sql = "
    SELECT
        c.className, c.letter,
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
";
$params = [$filterDate];
if ($filterClass) { $sql .= " AND c.classID = ?"; $params[] = $filterClass; }
$sql .= " GROUP BY c.classID, c.className, c.letter ORDER BY c.className, c.letter";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll();

// Pata jina la TOD wa siku hiyo
$todStmt = $db->prepare("
    SELECT t.fullName FROM TeacherDutySchedule tds
    JOIN Teacher t ON t.teacherID = tds.teacherID
    WHERE ? BETWEEN tds.startDate AND tds.endDate LIMIT 1
");
$todStmt->execute([$filterDate]);
$todName = $todStmt->fetchColumn() ?: '—';

// Grand totals
$gt = ['reg'=>0,'mP'=>0,'fP'=>0,'mA'=>0,'fA'=>0,'mS'=>0,'fS'=>0,'mPerm'=>0,'fPerm'=>0];
foreach ($data as $r) {
    $gt['reg']   += $r['totalRegistered'];
    $gt['mP']    += $r['mPresent'];   $gt['fP']    += $r['fPresent'];
    $gt['mA']    += $r['mAbsent'];    $gt['fA']    += $r['fAbsent'];
    $gt['mS']    += $r['mSick'];      $gt['fS']    += $r['fSick'];
    $gt['mPerm'] += $r['mPermitted']; $gt['fPerm'] += $r['fPermitted'];
}
$totalPresent = $gt['mP'] + $gt['fP'];
$percentage   = $gt['reg'] > 0 ? round(($totalPresent / $gt['reg']) * 100, 1) : 0;

// Pata school name kutoka settings au tumia default
$schoolName = 'SECONDARY SCHOOL';
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Attendance Report — <?= date('d/m/Y', strtotime($filterDate)) ?></title>
<style>
    /* Print styles — zinaonekana vizuri ukiprint au ku-save PDF */
    @page { margin: 15mm; size: A4 landscape; }

    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
        font-family: Arial, sans-serif;
        font-size: 11px;
        color: #000;
        background: white;
    }

    .no-print {
        background: #1a3c5e;
        color: white;
        padding: 12px 20px;
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 20px;
    }

    .no-print button {
        background: #f0a500;
        color: #1a3c5e;
        border: none;
        padding: 8px 20px;
        border-radius: 6px;
        font-weight: 700;
        cursor: pointer;
        font-size: 13px;
    }

    .no-print a {
        color: rgba(255,255,255,0.7);
        text-decoration: none;
        font-size: 13px;
    }

    @media print { .no-print { display: none !important; } }

    .report-wrap { padding: 10px 20px; }

    /* Header ya report */
    .report-header { text-align: center; margin-bottom: 16px; }
    .report-header h2 { font-size: 15px; font-weight: 900; text-transform: uppercase; letter-spacing: 0.05em; }
    .report-header h3 { font-size: 13px; font-weight: 700; margin: 3px 0; }
    .report-header .day-line { font-size: 12px; margin-top: 6px; }

    /* Main attendance table */
    .att-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 16px;
        font-size: 10px;
    }

    .att-table th, .att-table td {
        border: 1px solid #333;
        padding: 4px 3px;
        text-align: center;
        vertical-align: middle;
    }

    .att-table thead th {
        background: #1a3c5e;
        color: white;
        font-weight: 700;
        font-size: 9px;
        text-transform: uppercase;
    }

    .att-table .class-cell {
        text-align: left;
        font-weight: 700;
        padding-left: 6px;
        background: #f8f9fa;
    }

    .att-table tfoot td {
        background: #1a3c5e;
        color: white;
        font-weight: 700;
    }

    .att-table .total-row td {
        background: #f0a500;
        color: #1a3c5e;
        font-weight: 900;
        font-size: 11px;
    }

    .att-table .present-col { color: #059669; }
    .att-table tfoot .present-col { color: #90ee90; }
    .att-table .absent-col  { color: #dc2626; }
    .att-table tfoot .absent-col { color: #ffaaaa; }
    .att-table .sick-col    { color: #d97706; }
    .att-table tfoot .sick-col { color: #ffd700; }
    .att-table .perm-col    { color: #0891b2; }
    .att-table tfoot .perm-col { color: #add8e6; }

    /* Section ya maelezo chini ya table */
    .report-fields { margin-top: 16px; }

    .field-row {
        display: flex;
        align-items: flex-start;
        margin-bottom: 10px;
        gap: 8px;
    }

    .field-label {
        font-weight: 700;
        font-size: 11px;
        min-width: 160px;
        flex-shrink: 0;
    }

    .field-line {
        flex: 1;
        border-bottom: 1px solid #333;
        min-height: 18px;
        font-size: 11px;
        padding-bottom: 2px;
    }

    /* Signature section */
    .sig-section {
        display: flex;
        gap: 40px;
        margin-top: 20px;
        padding-top: 16px;
        border-top: 1px solid #ccc;
    }

    .sig-block { flex: 1; }
    .sig-block .sig-label { font-size: 10px; color: #666; margin-bottom: 4px; }
    .sig-block .sig-name  { font-weight: 700; font-size: 12px; border-bottom: 1px solid #333; padding-bottom: 2px; margin-bottom: 4px; }
    .sig-block .sig-line  { font-size: 10px; color: #666; }
</style>
</head>
<body>

<!-- Print/Back buttons — hazionekani kwenye print -->
<div class="no-print">
    <button onclick="window.print()">🖨️ Print / Save as PDF</button>
    <a href="javascript:history.back()">← Back</a>
    <span style="margin-left:auto;font-size:13px;">
        Attendance Report — <?= date('l, F j, Y', strtotime($filterDate)) ?>
    </span>
</div>

<div class="report-wrap">

    <!-- Kichwa cha report — kama physical duty book -->
    <div class="report-header">
        <h2><?= htmlspecialchars($schoolName) ?></h2>
        <h3>TEACHER'S DUTY REPORT BOOK</h3>
        <div class="day-line">
            DAY: <strong><?= strtoupper(date('l', strtotime($filterDate))) ?></strong>
            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
            DATE: <strong><?= date('d/m/Y', strtotime($filterDate)) ?></strong>
        </div>
    </div>

    <!-- Attendance table -->
    <table class="att-table">
        <thead>
            <tr>
                <th rowspan="2" style="width:80px;">CLASS / STREAM</th>
                <th rowspan="2" style="width:60px;">REGISTERED</th>
                <th colspan="3" style="background:#1a5e3a;">ATTENDED (PRESENT)</th>
                <th colspan="3" style="background:#8b0000;">ABSENT</th>
                <th colspan="3" style="background:#7a5000;">PERMITTED</th>
                <th colspan="3" style="background:#005a70;">SICK</th>
            </tr>
            <tr>
                <!-- Present -->
                <th style="background:#1a5e3a;">BOYS</th>
                <th style="background:#1a5e3a;">GIRLS</th>
                <th style="background:#1a5e3a;">TOTAL</th>
                <!-- Absent -->
                <th style="background:#8b0000;">BOYS</th>
                <th style="background:#8b0000;">GIRLS</th>
                <th style="background:#8b0000;">TOTAL</th>
                <!-- Permitted -->
                <th style="background:#7a5000;">BOYS</th>
                <th style="background:#7a5000;">GIRLS</th>
                <th style="background:#7a5000;">TOTAL</th>
                <!-- Sick -->
                <th style="background:#005a70;">BOYS</th>
                <th style="background:#005a70;">GIRLS</th>
                <th style="background:#005a70;">TOTAL</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($data)): ?>
            <tr>
                <td colspan="14" style="padding:20px;color:#666;">
                    No attendance data recorded for <?= date('d/m/Y', strtotime($filterDate)) ?>
                </td>
            </tr>
            <?php else: ?>
            <?php foreach ($data as $r):
                $rPresent = $r['mPresent']   + $r['fPresent'];
                $rAbsent  = $r['mAbsent']    + $r['fAbsent'];
                $rPerm    = $r['mPermitted'] + $r['fPermitted'];
                $rSick    = $r['mSick']      + $r['fSick'];
            ?>
            <tr>
                <td class="class-cell"><?= htmlspecialchars($r['className']) ?> <?= htmlspecialchars($r['letter']) ?></td>
                <td><strong><?= $r['totalRegistered'] ?></strong></td>
                <td class="present-col"><?= $r['mPresent'] ?></td>
                <td class="present-col"><?= $r['fPresent'] ?></td>
                <td class="present-col"><strong><?= $rPresent ?></strong></td>
                <td class="absent-col"><?= $r['mAbsent'] ?></td>
                <td class="absent-col"><?= $r['fAbsent'] ?></td>
                <td class="absent-col"><strong><?= $rAbsent ?></strong></td>
                <td class="perm-col"><?= $r['mPermitted'] ?></td>
                <td class="perm-col"><?= $r['fPermitted'] ?></td>
                <td class="perm-col"><strong><?= $rPerm ?></strong></td>
                <td class="sick-col"><?= $r['mSick'] ?></td>
                <td class="sick-col"><?= $r['fSick'] ?></td>
                <td class="sick-col"><strong><?= $rSick ?></strong></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr>
                <td style="text-align:left;padding-left:6px;font-weight:700;">GRAND TOTAL</td>
                <td><?= $gt['reg'] ?></td>
                <td class="present-col"><?= $gt['mP'] ?></td>
                <td class="present-col"><?= $gt['fP'] ?></td>
                <td class="present-col"><?= $totalPresent ?></td>
                <td class="absent-col"><?= $gt['mA'] ?></td>
                <td class="absent-col"><?= $gt['fA'] ?></td>
                <td class="absent-col"><?= $gt['mA'] + $gt['fA'] ?></td>
                <td class="perm-col"><?= $gt['mPerm'] ?></td>
                <td class="perm-col"><?= $gt['fPerm'] ?></td>
                <td class="perm-col"><?= $gt['mPerm'] + $gt['fPerm'] ?></td>
                <td class="sick-col"><?= $gt['mS'] ?></td>
                <td class="sick-col"><?= $gt['fS'] ?></td>
                <td class="sick-col"><?= $gt['mS'] + $gt['fS'] ?></td>
            </tr>
            <tr class="total-row">
                <td colspan="14" style="text-align:right;padding-right:10px;font-size:12px;">
                    ATTENDANCE: <?= $totalPresent ?> &nbsp;|&nbsp;
                    ATTENDANCE IN PERCENTAGE: <?= $percentage ?>%
                </td>
            </tr>
        </tfoot>
    </table>

    <!-- Section ya maelezo — kama physical duty book -->
    <div class="report-fields">
        <div class="field-row">
            <span class="field-label">1. TOD'S NAME</span>
            <span class="field-line">1. <?= htmlspecialchars($todName) ?></span>
        </div>
        <div class="field-row">
            <span class="field-label">2. ATTENDANCE:</span>
            <span class="field-line"><?= $totalPresent ?> &nbsp;&nbsp;&nbsp; (i) Students attendance in percentage: <?= $percentage ?>%</span>
        </div>
        <div class="field-row">
            <span class="field-label">3. General cleanliness:</span>
            <span class="field-line"><?= htmlspecialchars($_GET['cleanliness'] ?? '') ?></span>
        </div>
        <div class="field-row">
            <span class="field-label">4. Special Events:</span>
            <span class="field-line"><?= htmlspecialchars($_GET['events'] ?? '') ?></span>
        </div>
        <div class="field-row">
            <span class="field-label">5. School Activities</span>
            <span class="field-line"><?= htmlspecialchars($_GET['activities'] ?? '') ?></span>
        </div>
        <div class="field-row">
            <span class="field-label">6. School Security:</span>
            <span class="field-line"><?= htmlspecialchars($_GET['security'] ?? '') ?></span>
        </div>
        <div class="field-row">
            <span class="field-label">7. T.O.D Comments:</span>
            <span class="field-line"><?= htmlspecialchars($_GET['comments'] ?? '') ?></span>
        </div>
    </div>

    <!-- Signature section -->
    <div class="sig-section">
        <div class="sig-block">
            <div class="sig-label">TOD Name</div>
            <div class="sig-name"><?= htmlspecialchars($todName) ?></div>
            <div style="display:flex;gap:20px;margin-top:8px;">
                <div>
                    <div class="sig-label">SIGNATURE</div>
                    <div style="border-bottom:1px solid #333;width:120px;height:24px;"></div>
                </div>
                <div>
                    <div class="sig-label">DATE</div>
                    <div style="border-bottom:1px solid #333;width:100px;height:24px;padding-bottom:2px;">
                        <?= date('jS F Y', strtotime($filterDate)) ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="sig-block">
            <div class="sig-label">H.O.S Comment</div>
            <div style="border:1px solid #ccc;min-height:40px;padding:4px 8px;border-radius:4px;font-size:11px;">
                <?= htmlspecialchars($_GET['hos_comment'] ?? '') ?>
            </div>
            <div style="display:flex;gap:20px;margin-top:8px;">
                <div>
                    <div class="sig-label">NAME</div>
                    <div style="border-bottom:1px solid #333;width:120px;height:24px;"></div>
                </div>
                <div>
                    <div class="sig-label">SIGNATURE</div>
                    <div style="border-bottom:1px solid #333;width:80px;height:24px;"></div>
                </div>
                <div>
                    <div class="sig-label">DATE</div>
                    <div style="border-bottom:1px solid #333;width:80px;height:24px;"></div>
                </div>
            </div>
        </div>
    </div>

</div><!-- end report-wrap -->

</body>
</html>