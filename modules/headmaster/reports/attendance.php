<?php
// ============================================================
//  modules/headmaster/reports/attendance.php
//  Ripoti ya attendance — filter kwa siku, mwezi, au mwaka
// ============================================================
define('ALLOWED_ROLES', ['Headmaster']);
require_once __DIR__ . '/../../../includes/auth_check.php';

$db = getDB();

// -------------------------------------------------------
//  Filters
// -------------------------------------------------------
$filterType  = clean($_GET['type']  ?? 'day');   // day | month | year
$filterDate  = clean($_GET['date']  ?? date('Y-m-d'));
$filterMonth = clean($_GET['month'] ?? date('Y-m'));
$filterYear  = clean($_GET['year']  ?? date('Y'));
$filterClass = (int)($_GET['class'] ?? 0);

// Pata madarasa yote kwa filter dropdown
$classes = $db->query("
    SELECT classID, className, letter FROM Class
    WHERE status = 'active' ORDER BY className, letter
")->fetchAll();

// -------------------------------------------------------
//  Jenga WHERE clause kulingana na filter type
// -------------------------------------------------------
$params = [];

if ($filterType === 'day') {
    $dateWhere   = "sa.date = ?";
    $params[]    = $filterDate;
    $periodLabel = date('l, F j, Y', strtotime($filterDate));

} elseif ($filterType === 'month') {
    $dateWhere   = "DATE_FORMAT(sa.date, '%Y-%m') = ?";
    $params[]    = $filterMonth;
    $periodLabel = date('F Y', strtotime($filterMonth . '-01'));

} else { // year
    $dateWhere   = "YEAR(sa.date) = ?";
    $params[]    = (int)$filterYear;
    $periodLabel = 'Year ' . $filterYear;
}

// -------------------------------------------------------
//  Main attendance query
// -------------------------------------------------------
$sql = "
    SELECT
        c.classID, c.className, c.letter,
        SUM(CASE WHEN sa.status = 'present'   AND s.gender = 'Male'   THEN 1 ELSE 0 END) AS mPresent,
        SUM(CASE WHEN sa.status = 'present'   AND s.gender = 'Female' THEN 1 ELSE 0 END) AS fPresent,
        SUM(CASE WHEN sa.status = 'absent'    AND s.gender = 'Male'   THEN 1 ELSE 0 END) AS mAbsent,
        SUM(CASE WHEN sa.status = 'absent'    AND s.gender = 'Female' THEN 1 ELSE 0 END) AS fAbsent,
        SUM(CASE WHEN sa.status = 'sick'      AND s.gender = 'Male'   THEN 1 ELSE 0 END) AS mSick,
        SUM(CASE WHEN sa.status = 'sick'      AND s.gender = 'Female' THEN 1 ELSE 0 END) AS fSick,
        SUM(CASE WHEN sa.status = 'permitted' AND s.gender = 'Male'   THEN 1 ELSE 0 END) AS mPermitted,
        SUM(CASE WHEN sa.status = 'permitted' AND s.gender = 'Female' THEN 1 ELSE 0 END) AS fPermitted,
        COUNT(DISTINCT asc2.assignStudentClassID) AS totalRegistered
    FROM StudentAttendance sa
    JOIN AssignStudentClass asc2 ON asc2.assignStudentClassID = sa.assignStudentClassID
    JOIN Student s ON s.studentID = asc2.studentID
    JOIN Class c ON c.classID = asc2.classID
    WHERE $dateWhere
";

if ($filterClass) {
    $sql     .= " AND c.classID = ?";
    $params[] = $filterClass;
}

$sql .= " GROUP BY c.classID, c.className, c.letter ORDER BY c.className, c.letter";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$attendanceData = $stmt->fetchAll();

// -------------------------------------------------------
//  Grand totals
// -------------------------------------------------------
$grandTotal = [
    'registered' => 0, 'mPresent' => 0, 'fPresent' => 0,
    'mAbsent'    => 0, 'fAbsent'  => 0, 'mSick'    => 0,
    'fSick'      => 0, 'mPermitted' => 0, 'fPermitted' => 0
];

foreach ($attendanceData as $row) {
    $grandTotal['registered']  += $row['totalRegistered'];
    $grandTotal['mPresent']    += $row['mPresent'];
    $grandTotal['fPresent']    += $row['fPresent'];
    $grandTotal['mAbsent']     += $row['mAbsent'];
    $grandTotal['fAbsent']     += $row['fAbsent'];
    $grandTotal['mSick']       += $row['mSick'];
    $grandTotal['fSick']       += $row['fSick'];
    $grandTotal['mPermitted']  += $row['mPermitted'];
    $grandTotal['fPermitted']  += $row['fPermitted'];
}

$totalPresent    = $grandTotal['mPresent']   + $grandTotal['fPresent'];
$totalAbsent     = $grandTotal['mAbsent']    + $grandTotal['fAbsent'];
$totalSick       = $grandTotal['mSick']      + $grandTotal['fSick'];
$totalPermitted  = $grandTotal['mPermitted'] + $grandTotal['fPermitted'];
$percentage      = $grandTotal['registered'] > 0
    ? round(($totalPresent / $grandTotal['registered']) * 100, 1)
    : 0;

// PDF export query string
$pdfQuery = http_build_query([
    'type'  => $filterType,
    'date'  => $filterDate,
    'month' => $filterMonth,
    'year'  => $filterYear,
    'class' => $filterClass,
]);

$pageTitle = 'Attendance Report';
require_once __DIR__ . '/../../../includes/page_start.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div class="page-header-left">
        <h1>Attendance Report</h1>
        <p>Attendance summary — <?= $periodLabel ?><?= $filterClass ? ' — ' . clean($classes[array_search($filterClass, array_column($classes, 'classID'))]['className'] ?? '') : ' — All Classes' ?></p>
    </div>
    <div class="page-header-actions">
        <a href="<?= BASE_URL ?>/pdf/generate_attendance.php?<?= $pdfQuery ?>"
           class="btn-primary-custom" target="_blank">
            <i class="bi bi-file-earmark-pdf"></i> Export PDF
        </a>
    </div>
</div>

<!-- ===== FILTERS ===== -->
<div class="card-custom" style="padding:18px 20px;margin-bottom:20px;">
    <form method="GET" id="filterForm" style="display:flex;gap:14px;align-items:flex-end;flex-wrap:wrap;">

        <!-- Filter Type Tabs -->
        <div style="display:flex;gap:0;border:1.5px solid var(--border);border-radius:var(--radius);overflow:hidden;">
            <?php foreach (['day' => 'Day', 'month' => 'Month', 'year' => 'Year'] as $val => $label): ?>
            <button type="button"
                    onclick="switchFilterType('<?= $val ?>')"
                    class="filter-type-btn <?= $filterType === $val ? 'active' : '' ?>"
                    style="padding:8px 18px;border:none;font-size:0.85rem;font-weight:600;cursor:pointer;
                           background:<?= $filterType === $val ? 'var(--primary)' : 'transparent' ?>;
                           color:<?= $filterType === $val ? 'white' : 'var(--muted)' ?>;
                           transition:all 0.2s;">
                <?= $label ?>
            </button>
            <?php endforeach; ?>
        </div>

        <input type="hidden" name="type" id="filterType" value="<?= $filterType ?>">

        <!-- Day filter -->
        <div id="wrap-day" style="display:<?= $filterType === 'day' ? 'flex' : 'none' ?>;flex-direction:column;gap:4px;">
            <label style="font-size:0.78rem;font-weight:600;color:var(--muted);">Date</label>
            <input type="date" name="date" value="<?= $filterDate ?>"
                   max="<?= date('Y-m-d') ?>"
                   style="padding:9px 12px;border:1.5px solid var(--border);border-radius:var(--radius);font-size:0.875rem;">
        </div>

        <!-- Month filter -->
        <div id="wrap-month" style="display:<?= $filterType === 'month' ? 'flex' : 'none' ?>;flex-direction:column;gap:4px;">
            <label style="font-size:0.78rem;font-weight:600;color:var(--muted);">Month</label>
            <input type="month" name="month" value="<?= $filterMonth ?>"
                   max="<?= date('Y-m') ?>"
                   style="padding:9px 12px;border:1.5px solid var(--border);border-radius:var(--radius);font-size:0.875rem;">
        </div>

        <!-- Year filter -->
        <div id="wrap-year" style="display:<?= $filterType === 'year' ? 'flex' : 'none' ?>;flex-direction:column;gap:4px;">
            <label style="font-size:0.78rem;font-weight:600;color:var(--muted);">Year</label>
            <select name="year" style="padding:9px 12px;border:1.5px solid var(--border);border-radius:var(--radius);font-size:0.875rem;">
                <?php for ($y = date('Y'); $y >= 2020; $y--): ?>
                <option value="<?= $y ?>" <?= $filterYear == $y ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </div>

        <!-- Class filter — inaonekana wakati wote -->
        <div style="display:flex;flex-direction:column;gap:4px;">
            <label style="font-size:0.78rem;font-weight:600;color:var(--muted);">Class</label>
            <select name="class" style="padding:9px 12px;border:1.5px solid var(--border);border-radius:var(--radius);font-size:0.875rem;">
                <option value="">All Classes</option>
                <?php foreach ($classes as $c): ?>
                <option value="<?= $c['classID'] ?>" <?= $filterClass == $c['classID'] ? 'selected' : '' ?>>
                    <?= clean($c['className']) ?> <?= clean($c['letter']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="display:flex;gap:8px;align-items:flex-end;">
            <button type="submit" class="btn-primary-custom">
                <i class="bi bi-search"></i> Filter
            </button>
            <a href="?" class="btn-outline-custom">Reset</a>
        </div>

    </form>
</div>

<!-- ===== SUMMARY CARDS — sasa na Permitted ===== -->
 
<div class="att-summary-grid" style="display:grid;grid-template-columns:repeat(6,1fr);gap:14px;margin-bottom:20px;">

    <div class="stat-card" style="cursor:default;">
        <div class="stat-icon blue" style="background:rgba(37,99,168,0.12);"><i class="bi bi-people" style="color:#2563a8;"></i></div>
        <div class="stat-info">
            <div class="stat-label">Registered</div>
            <div class="stat-value" style="font-size:1.4rem;"><?= $grandTotal['registered'] ?></div>
        </div>
    </div>

    <div class="stat-card" style="cursor:default;">
        <div class="stat-icon green" style="background:rgba(5,150,105,0.12);"><i class="bi bi-check2-all" style="color:#059669;"></i></div>
        <div class="stat-info">
            <div class="stat-label">Present</div>
            <div class="stat-value" style="font-size:1.4rem;"><?= $totalPresent ?></div>
        </div>
    </div>

    <div class="stat-card" style="cursor:default;">
        <div class="stat-icon red" style="background:rgba(220,38,38,0.12);"><i class="bi bi-x-circle" style="color:#dc2626;"></i></div>
        <div class="stat-info">
            <div class="stat-label">Absent</div>
            <div class="stat-value" style="font-size:1.4rem;"><?= $totalAbsent ?></div>
        </div>
    </div>

    <div class="stat-card" style="cursor:default;">
        <div class="stat-icon orange" style="background:rgba(240,165,0,0.12);"><i class="bi bi-thermometer-half" style="color:#f0a500;"></i></div>
        <div class="stat-info">
            <div class="stat-label">Sick</div>
            <div class="stat-value" style="font-size:1.4rem;"><?= $totalSick ?></div>
        </div>
    </div>

    <div class="stat-card" style="cursor:default;">
        <div class="stat-icon teal" style="background:rgba(8,145,178,0.12);"><i class="bi bi-pass" style="color:#0891b2;"></i></div>
        <div class="stat-info">
            <div class="stat-label">Permitted</div>
            <div class="stat-value" style="font-size:1.4rem;"><?= $totalPermitted ?></div>
        </div>
    </div>

    <div class="stat-card" style="cursor:default;">
        <div class="stat-icon purple" style="background:rgba(124,58,237,0.12);"><i class="bi bi-graph-up" style="color:#7c3aed;"></i></div>
        <div class="stat-info">
            <div class="stat-label">Attendance Rate</div>
            <div class="stat-value" style="font-size:1.4rem;"><?= $percentage ?>%</div>
        </div>
    </div>

</div>

<!-- ===== ATTENDANCE TABLE ===== -->
<div class="data-table-wrap">
    <div class="table-toolbar">
        <h5 style="margin:0;font-size:0.95rem;font-weight:700;">
            <i class="bi bi-table me-2" style="color:var(--primary-light);"></i>
            Attendance — <?= $periodLabel ?>
        </h5>
    </div>

    <?php if (empty($attendanceData)): ?>
    <div style="text-align:center;padding:48px;color:var(--muted);">
        <i class="bi bi-clipboard-x" style="font-size:40px;display:block;margin-bottom:12px;opacity:0.3;"></i>
        No attendance recorded for <?= $periodLabel ?>
    </div>
    <?php else: ?>
    <div style="overflow-x:auto;-webkit-overflow-scrolling:touch;">
        <table class="data-table" style="min-width:1000px;">
            <thead>
                <tr>
                    <th rowspan="2" style="vertical-align:middle;">Class</th>
                    <th rowspan="2" style="text-align:center;vertical-align:middle;">Registered</th>
                    <th colspan="3" style="text-align:center;border-left:2px solid var(--border);background:rgba(5,150,105,0.08);color:#059669;">Present</th>
                    <th colspan="3" style="text-align:center;border-left:2px solid var(--border);background:rgba(220,38,38,0.08);color:#dc2626;">Absent</th>
                    <th colspan="3" style="text-align:center;border-left:2px solid var(--border);background:rgba(217,119,6,0.08);color:#d97706;">Sick</th>
                    <th colspan="3" style="text-align:center;border-left:2px solid var(--border);background:rgba(8,145,178,0.08);color:#0891b2;">Permitted</th>
                </tr>
                <tr>
                    <th style="text-align:center;border-left:2px solid var(--border);">Boys</th>
                    <th style="text-align:center;">Girls</th>
                    <th style="text-align:center;font-weight:700;">Total</th>
                    <th style="text-align:center;border-left:2px solid var(--border);">Boys</th>
                    <th style="text-align:center;">Girls</th>
                    <th style="text-align:center;font-weight:700;">Total</th>
                    <th style="text-align:center;border-left:2px solid var(--border);">Boys</th>
                    <th style="text-align:center;">Girls</th>
                    <th style="text-align:center;font-weight:700;">Total</th>
                    <th style="text-align:center;border-left:2px solid var(--border);">Boys</th>
                    <th style="text-align:center;">Girls</th>
                    <th style="text-align:center;font-weight:700;">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($attendanceData as $row):
                    $rowPresent = $row['mPresent']    + $row['fPresent'];
                    $rowAbsent  = $row['mAbsent']     + $row['fAbsent'];
                    $rowSick    = $row['mSick']        + $row['fSick'];
                    $rowPermit  = $row['mPermitted']   + $row['fPermitted'];
                    $rowRate    = $row['totalRegistered'] > 0
                        ? round(($rowPresent / $row['totalRegistered']) * 100, 1) : 0;
                ?>
                <tr>
                    <td>
                        <strong><?= clean($row['className']) ?> <?= clean($row['letter']) ?></strong>
                        <span style="font-size:0.72rem;color:var(--muted);margin-left:6px;"><?= $rowRate ?>%</span>
                    </td>
                    <td style="text-align:center;font-weight:600;"><?= $row['totalRegistered'] ?></td>

                    <td style="text-align:center;color:#059669;border-left:2px solid var(--border);"><?= $row['mPresent'] ?></td>
                    <td style="text-align:center;color:#059669;"><?= $row['fPresent'] ?></td>
                    <td style="text-align:center;color:#059669;font-weight:700;"><?= $rowPresent ?></td>

                    <td style="text-align:center;color:#dc2626;border-left:2px solid var(--border);"><?= $row['mAbsent'] ?></td>
                    <td style="text-align:center;color:#dc2626;"><?= $row['fAbsent'] ?></td>
                    <td style="text-align:center;color:#dc2626;font-weight:700;"><?= $rowAbsent ?></td>

                    <td style="text-align:center;color:#d97706;border-left:2px solid var(--border);"><?= $row['mSick'] ?></td>
                    <td style="text-align:center;color:#d97706;"><?= $row['fSick'] ?></td>
                    <td style="text-align:center;color:#d97706;font-weight:700;"><?= $rowSick ?></td>

                    <td style="text-align:center;color:#0891b2;border-left:2px solid var(--border);"><?= $row['mPermitted'] ?></td>
                    <td style="text-align:center;color:#0891b2;"><?= $row['fPermitted'] ?></td>
                    <td style="text-align:center;color:#0891b2;font-weight:700;"><?= $rowPermit ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>

            <!-- Grand Total -->
            <tfoot>
                <tr style="background:#1a3c5e;color:white;font-weight:700;">
                    <td>GRAND TOTAL</td>
                    <td style="text-align:center;"><?= $grandTotal['registered'] ?></td>

                    <td style="text-align:center;border-left:2px solid rgba(255,255,255,0.2);"><?= $grandTotal['mPresent'] ?></td>
                    <td style="text-align:center;"><?= $grandTotal['fPresent'] ?></td>
                    <td style="text-align:center;"><?= $totalPresent ?></td>

                    <td style="text-align:center;border-left:2px solid rgba(255,255,255,0.2);"><?= $grandTotal['mAbsent'] ?></td>
                    <td style="text-align:center;"><?= $grandTotal['fAbsent'] ?></td>
                    <td style="text-align:center;"><?= $totalAbsent ?></td>

                    <td style="text-align:center;border-left:2px solid rgba(255,255,255,0.2);"><?= $grandTotal['mSick'] ?></td>
                    <td style="text-align:center;"><?= $grandTotal['fSick'] ?></td>
                    <td style="text-align:center;"><?= $totalSick ?></td>

                    <td style="text-align:center;border-left:2px solid rgba(255,255,255,0.2);"><?= $grandTotal['mPermitted'] ?></td>
                    <td style="text-align:center;"><?= $grandTotal['fPermitted'] ?></td>
                    <td style="text-align:center;"><?= $totalPermitted ?></td>
                </tr>
                <tr style="background:var(--accent);color:var(--primary);">
                    <td colspan="14" style="text-align:right;font-weight:700;font-size:0.9rem;padding:10px 18px;">
                        Attendance Rate: <?= $percentage ?>%
                        &nbsp;|&nbsp; Present: <?= $totalPresent ?>
                        &nbsp;|&nbsp; Absent: <?= $totalAbsent ?>
                        &nbsp;|&nbsp; Sick: <?= $totalSick ?>
                        &nbsp;|&nbsp; Permitted: <?= $totalPermitted ?>
                        &nbsp;|&nbsp; Total: <?= $grandTotal['registered'] ?>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
    <?php endif; ?>
</div>

<script>
// Badilisha filter type (day/month/year)
function switchFilterType(type) {
    document.getElementById('filterType').value = type;

    // Ficha wote kwanza
    ['day', 'month', 'year'].forEach(function(t) {
        document.getElementById('wrap-' + t).style.display = 'none';
    });

    // Onyesha ule uliochaguliwa
    document.getElementById('wrap-' + type).style.display = 'flex';

    // Badilisha rangi ya buttons
    document.querySelectorAll('.filter-type-btn').forEach(function(btn) {
        const isActive = btn.textContent.trim().toLowerCase() === type ||
                         (type === 'day' && btn.textContent.trim() === 'Day') ||
                         (type === 'month' && btn.textContent.trim() === 'Month') ||
                         (type === 'year' && btn.textContent.trim() === 'Year');
        btn.style.background = isActive ? 'var(--primary)' : 'transparent';
        btn.style.color      = isActive ? 'white' : 'var(--muted)';
    });
}

// Summary grid — responsive kwenye mobile
(function() {
    const grid = document.querySelector('.att-summary-grid');
    if (!grid) return;
    if (window.innerWidth <= 480) {
        grid.style.gridTemplateColumns = 'repeat(2, 1fr)';
    } else if (window.innerWidth <= 768) {
        grid.style.gridTemplateColumns = 'repeat(3, 1fr)';
    }
})();
</script>

<?php require_once __DIR__ . '/../../../includes/page_start.php'; ?>