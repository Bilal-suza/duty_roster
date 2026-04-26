<?php
// ============================================================
//  pdf/generate_schedule.php
//  PDF ya TOD schedule — printable view
// ============================================================
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$db          = getDB();
$filterYear  = (int)($_GET['year'] ?? CURRENT_ACADEMIC_YEAR);
$filterTerm  = clean($_GET['term'] ?? '');

$sql = "
    SELECT tds.*, t.fullName, t.empNo, t.gender,
           (SELECT COUNT(*) FROM AssignLeader al WHERE al.dutyScheduleID = tds.dutyScheduleID AND al.status='active') AS leaders
    FROM TeacherDutySchedule tds
    JOIN Teacher t ON t.teacherID = tds.teacherID
    WHERE tds.academicYear = ?
";
$params = [$filterYear];
if ($filterTerm) { $sql .= " AND tds.term = ?"; $params[] = $filterTerm; }
$sql .= " ORDER BY tds.startDate ASC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$schedules = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>TOD Schedule — <?= $filterYear ?></title>
<style>
    @page { margin: 15mm; size: A4; }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: Arial, sans-serif; font-size: 12px; background: white; color: #000; }

    .no-print {
        background: #1a3c5e; color: white; padding: 12px 20px;
        display: flex; align-items: center; gap: 12px; margin-bottom: 20px;
    }
    .no-print button {
        background: #f0a500; color: #1a3c5e; border: none;
        padding: 8px 20px; border-radius: 6px; font-weight: 700; cursor: pointer;
    }
    .no-print a { color: rgba(255,255,255,0.7); text-decoration: none; }
    @media print { .no-print { display: none !important; } }

    .wrap { padding: 20px; }

    .header { text-align: center; margin-bottom: 20px; border-bottom: 3px solid #1a3c5e; padding-bottom: 12px; }
    .header h2 { font-size: 16px; font-weight: 900; text-transform: uppercase; }
    .header h3 { font-size: 13px; font-weight: 700; margin: 4px 0; }
    .header p  { font-size: 11px; color: #555; margin-top: 4px; }

    table { width: 100%; border-collapse: collapse; margin-top: 16px; }
    th { background: #1a3c5e; color: white; padding: 8px 10px; font-size: 10px;
         text-transform: uppercase; letter-spacing: 0.05em; text-align: left; }
    td { padding: 9px 10px; border-bottom: 1px solid #e2e8f0; font-size: 11px; }
    tr:nth-child(even) td { background: #f8fafc; }
    tr.current-week td { background: #e8f4fd; border-left: 3px solid #1a3c5e; }

    .badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 9px; font-weight: 700; }
    .badge-pending     { background: #fef9c3; color: #854d0e; }
    .badge-on_progress { background: #dbeafe; color: #1e40af; }
    .badge-completed   { background: #dcfce7; color: #166534; }

    tfoot td { background: #f0f4f8; font-weight: 700; border-top: 2px solid #1a3c5e; padding: 10px; }
</style>
</head>
<body>

<div class="no-print">
    <button onclick="window.print()">🖨️ Print / Save as PDF</button>
    <a href="javascript:history.back()">← Back</a>
    <span style="margin-left:auto;">
        TOD Schedule — <?= $filterYear ?> <?= $filterTerm ? "| $filterTerm" : '' ?>
    </span>
</div>

<div class="wrap">
    <div class="header">
        <h2>Teacher on Duty (TOD) Schedule</h2>
        <h3>Academic Year: <?= $filterYear ?> <?= $filterTerm ? "— $filterTerm" : '— All Terms' ?></h3>
        <p>Generated on: <?= date('l, F j, Y \a\t H:i') ?></p>
    </div>

    <?php if (empty($schedules)): ?>
    <p style="text-align:center;padding:40px;color:#666;">No schedule data found.</p>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th style="width:30px;">#</th>
                <th>Teacher Name</th>
                <th>Emp. No</th>
                <th>Term</th>
                <th>Start Date</th>
                <th>End Date</th>
                <th>Duration</th>
                <th>Leaders</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($schedules as $i => $s):
                $isCurrent = (strtotime($s['startDate']) <= time() && time() <= strtotime($s['endDate']));
                $days = (int)((strtotime($s['endDate']) - strtotime($s['startDate'])) / 86400) + 1;
            ?>
            <tr <?= $isCurrent ? 'class="current-week"' : '' ?>>
                <td><?= $i + 1 ?></td>
                <td><strong><?= htmlspecialchars($s['fullName']) ?></strong>
                    <?php if ($isCurrent): ?><br><span style="font-size:9px;color:#1a3c5e;font-weight:700;">★ CURRENT TOD</span><?php endif; ?>
                </td>
                <td><?= htmlspecialchars($s['empNo']) ?></td>
                <td><?= htmlspecialchars($s['term']) ?></td>
                <td><?= date('d M Y', strtotime($s['startDate'])) ?></td>
                <td><?= date('d M Y', strtotime($s['endDate'])) ?></td>
                <td><?= $days ?> days</td>
                <td><?= $s['leaders'] ?> assigned</td>
                <td>
                    <span class="badge badge-<?= $s['status'] ?>">
                        <?= str_replace('_', ' ', ucfirst($s['status'])) ?>
                    </span>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="9">
                    Total: <?= count($schedules) ?> TOD assignments for <?= $filterYear ?>
                    <?= $filterTerm ? "| $filterTerm" : '' ?>
                    &nbsp;&nbsp;|&nbsp;&nbsp;
                    Printed by: <?= htmlspecialchars(currentFullName()) ?>
                    &nbsp;&nbsp;|&nbsp;&nbsp;
                    Date: <?= date('d/m/Y H:i') ?>
                </td>
            </tr>
        </tfoot>
    </table>
    <?php endif; ?>
</div>

</body>
</html>