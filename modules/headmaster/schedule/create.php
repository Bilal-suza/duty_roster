<?php
// ============================================================
//  modules/headmaster/schedule/create.php
//  Panga ratiba ya TOD — na overlap check na eligibility check
// ============================================================
define('ALLOWED_ROLES', ['Headmaster']);
require_once __DIR__ . '/../../../includes/auth_check.php';

$db     = getDB();
$errors = [];
$data   = [];

// Pata walimu wanaostahili kupangiwa duty
$allTeachers = $db->query("
    SELECT teacherID, fullName, empNo, dateOfBirth, retirementDate, gender
    FROM Teacher WHERE status = 'active'
    ORDER BY fullName
")->fetchAll();

// Chuja walimu wanaostahili (chini ya miaka 60 na bado miezi 6+)
$eligibleTeachers = array_filter($allTeachers, function($t) {
    return checkTeacherEligibility($t)['eligible'];
});

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request.';
    } else {
        $data = [
            'teacherID' => (int)($_POST['teacherID'] ?? 0),
            'startDate' => clean($_POST['startDate'] ?? ''),
            'endDate'   => clean($_POST['endDate']   ?? ''),
            'term'      => clean($_POST['term']       ?? ''),
        ];

        if (!$data['teacherID'])    $errors[] = 'Please select a teacher.';
        if (empty($data['startDate'])) $errors[] = 'Start date is required.';
        if (empty($data['endDate']))   $errors[] = 'End date is required.';
        if (empty($data['term']))      $errors[] = 'Please select a term.';

        // Angalia startDate ni Jumatatu
        if (!empty($data['startDate']) && date('N', strtotime($data['startDate'])) != 1) {
            $errors[] = 'Start date must be a Monday (TOD schedule starts on Monday).';
        }

        // Angalia endDate ni Jumapili au Ijumaa
        if (!empty($data['endDate']) && !empty($data['startDate'])) {
            $start = strtotime($data['startDate']);
            $end   = strtotime($data['endDate']);
            if ($end <= $start) {
                $errors[] = 'End date must be after start date.';
            }
        }

        // Thibitisha teacher anastahili
        if ($data['teacherID'] && empty($errors)) {
            $t = $db->prepare("SELECT * FROM Teacher WHERE teacherID = ?");
            $t->execute([$data['teacherID']]);
            $tData = $t->fetch();
            $elig  = checkTeacherEligibility($tData);
            if (!$elig['eligible']) {
                $errors[] = 'This teacher is not eligible for duty: ' . $elig['reason'];
            }
        }

        // Angalia overlap na ratiba zilizopo
        if (empty($errors)) {
            if (hasScheduleOverlap($data['startDate'], $data['endDate'], $db)) {
                $errors[] = 'This date range overlaps with an existing TOD schedule. Each week must have only one TOD.';
            }
        }

        // Angalia mwalimu huyo hakupangiwa term hiyo mwaka huu
        if (empty($errors)) {
            $dupCheck = $db->prepare("
                SELECT COUNT(*) FROM TeacherDutySchedule
                WHERE teacherID = ? AND term = ? AND academicYear = ?
            ");
            $dupCheck->execute([$data['teacherID'], $data['term'], CURRENT_ACADEMIC_YEAR]);
            if ($dupCheck->fetchColumn() > 0) {
                $errors[] = 'This teacher already has a schedule for ' . $data['term'] . ' ' . CURRENT_ACADEMIC_YEAR . '.';
            }
        }

        // Hifadhi schedule
        if (empty($errors)) {
            $db->prepare("
                INSERT INTO TeacherDutySchedule
                    (teacherID, startDate, endDate, term, academicYear, status, createdBy)
                VALUES (?, ?, ?, ?, ?, 'pending', ?)
            ")->execute([
                $data['teacherID'],
                $data['startDate'],
                $data['endDate'],
                $data['term'],
                CURRENT_ACADEMIC_YEAR,
                currentRefID()
            ]);

            setFlash('success', 'TOD schedule created successfully.');
            redirect(BASE_URL . '/modules/headmaster/schedule/list.php');
        }
    }
}

$csrf      = generateCSRF();
$pageTitle = 'Create TOD Schedule';
require_once __DIR__ . '/../../../includes/page_start.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Create TOD Schedule</h1>
        <p>Assign a teacher as Teacher on Duty for a specific week</p>
    </div>
    <div class="page-header-actions">
        <a href="<?= BASE_URL ?>/modules/headmaster/schedule/list.php" class="btn-outline-custom">
            <i class="bi bi-arrow-left"></i> Back to Schedule
        </a>
    </div>
</div>

<!-- Onyo kama kuna walimu wasiostaili -->
<?php
$ineligible = array_filter($allTeachers, fn($t) => !checkTeacherEligibility($t)['eligible']);
if (!empty($ineligible)): ?>
<div class="alert-box warning">
    <i class="bi bi-exclamation-triangle-fill"></i>
    <div>
        <strong><?= count($ineligible) ?> teacher(s) excluded from selection</strong> — they are near retirement age or have reached 60 years.
        Only eligible teachers appear in the selection below.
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

<form method="POST">
    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
    <div class="form-card">
        <div class="form-card-header">
            <div class="form-card-icon"><i class="bi bi-calendar2-week"></i></div>
            <div>
                <h4>New TOD Assignment</h4>
                <p>Academic Year: <?= CURRENT_ACADEMIC_YEAR ?> — One teacher per week, no overlapping dates</p>
            </div>
        </div>
        <div class="form-card-body">

            <div class="form-section-title">Schedule Details</div>

            <div class="form-row single">
                <div class="fg">
                    <label>Select Teacher <span class="req">*</span></label>
                    <select name="teacherID" required>
                        <option value="">-- Select Eligible Teacher --</option>
                        <?php foreach ($eligibleTeachers as $t): ?>
                        <option value="<?= $t['teacherID'] ?>"
                            <?= ($data['teacherID'] ?? 0) == $t['teacherID'] ? 'selected' : '' ?>>
                            <?= clean($t['fullName']) ?> (<?= clean($t['empNo']) ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="field-hint">Only teachers under 60 years with 6+ months to retirement are shown</span>
                </div>
            </div>

            <div class="form-row">
                <div class="fg">
                    <label>Term <span class="req">*</span></label>
                    <select name="term" required>
                        <option value="">-- Select Term --</option>
                        <option value="Term 1" <?= ($data['term'] ?? '') === 'Term 1' ? 'selected' : '' ?>>Term 1</option>
                        <option value="Term 2" <?= ($data['term'] ?? '') === 'Term 2' ? 'selected' : '' ?>>Term 2</option>
                    </select>
                </div>
                <div class="fg">
                    <!-- Spacer -->
                </div>
            </div>

            <div class="form-row">
                <div class="fg">
                    <label>Start Date <span class="req">*</span></label>
                    <input type="date" name="startDate" value="<?= $data['startDate'] ?? '' ?>"
                           min="<?= date('Y-m-d') ?>" required>
                    <span class="field-hint">Must be a Monday — TOD week starts on Monday</span>
                </div>
                <div class="fg">
                    <label>End Date <span class="req">*</span></label>
                    <input type="date" name="endDate" value="<?= $data['endDate'] ?? '' ?>"
                           min="<?= date('Y-m-d') ?>" required>
                    <span class="field-hint">Typically the following Sunday or Friday</span>
                </div>
            </div>

            <!-- Onyo la rules -->
            <div class="alert-box info" style="margin-top:8px;">
                <i class="bi bi-info-circle-fill"></i>
                <div>
                    <strong>Rules:</strong>
                    Only one teacher per week — no overlapping dates allowed.
                    The system will automatically activate TOD permissions when their week begins.
                </div>
            </div>

        </div>
        <div class="form-card-footer">
            <a href="<?= BASE_URL ?>/modules/headmaster/schedule/list.php" class="btn-outline-custom">Cancel</a>
            <button type="submit" class="btn-primary-custom">
                <i class="bi bi-check-lg"></i> Create Schedule
            </button>
        </div>
    </div>
</form>

<!-- JS ya kuvalidate Jumatatu na auto-set end date -->
<?php $inlineScript = <<<'JS'
document.addEventListener('DOMContentLoaded', function () {
    const startInput = document.querySelector('input[name="startDate"]');
    const endInput   = document.querySelector('input[name="endDate"]');

    startInput.addEventListener('change', function () {
        const d   = new Date(this.value);
        const day = d.getDay(); // 0=Sun, 1=Mon

        // Angalia ni Jumatatu
        if (day !== 1) {
            alert('Start date must be a Monday. Please select a Monday.');
            this.value = '';
            endInput.value = '';
            return;
        }

        // Auto-set end date kwa Jumapili (siku 6 mbele)
        const end = new Date(d);
        end.setDate(d.getDate() + 6);
        endInput.value = end.toISOString().split('T')[0];
        endInput.min   = this.value;
    });
});
JS;
?>
<?php require_once __DIR__ . '/../../../includes/page_end.php'; ?>