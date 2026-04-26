<?php
// ============================================================
//  includes/header.php
//  Header ya mfumo — collapse button, notifications, user menu
//  Notifications zinaonyesha pending reports kwa HM
// ============================================================

// Pata initials za mtumiaji kwa avatar
$fullName  = currentFullName();
$nameParts = explode(' ', trim($fullName));
$initials  = strtoupper(
    substr($nameParts[0], 0, 1) .
    (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : '')
);

$role = currentRole();

// Jina zuri la role kwa display
$roleLabel = match($role) {
    'Headmaster'    => 'Head Teacher',
    'Teacher'       => 'Teacher',
    'StudentLeader' => 'Student Leader',
    'Admin'         => 'Administrator',
    default         => $role
};

// Pata notifications — pending reports kwa Headmaster tu
$notifications  = [];
$notifCount     = 0;

if ($role === 'Headmaster') {
    $db = getDB();

    // Ripoti zinazongoja idhini
    $pendingStmt = $db->query("
        SELECT tdr.reportID, tdr.date, t.fullName AS todName
        FROM TODDailyReport tdr
        JOIN TeacherDutySchedule tds ON tds.dutyScheduleID = tdr.dutyScheduleID
        JOIN Teacher t ON t.teacherID = tds.teacherID
        WHERE tdr.headmasterApproval = 'pending' AND tdr.todSigned = 1
        ORDER BY tdr.date DESC
        LIMIT 5
    ");
    $pendingReports = $pendingStmt->fetchAll();

    foreach ($pendingReports as $r) {
        $notifications[] = [
            'icon'  => 'bi-journal-check',
            'color' => '#f0a500',
            'text'  => clean($r['todName']) . "'s report pending",
            'sub'   => formatDate($r['date']),
            'url'   => BASE_URL . '/modules/headmaster/reports/approve_report.php?id=' . $r['reportID'],
        ];
    }
    $notifCount = count($notifications);
}

// Kwa Teacher — angalia kama TOD report yake imekataliwa
if ($role === 'Teacher') {
    $db = getDB();
    $rejStmt = $db->prepare("
        SELECT tdr.reportID, tdr.date, tdr.headmasterComment
        FROM TODDailyReport tdr
        JOIN TeacherDutySchedule tds ON tds.dutyScheduleID = tdr.dutyScheduleID
        WHERE tds.teacherID = ?
          AND tdr.headmasterApproval = 'rejected'
          AND tdr.todSigned = 0
        ORDER BY tdr.date DESC
        LIMIT 3
    ");
    $rejStmt->execute([currentRefID()]);
    $rejectedReports = $rejStmt->fetchAll();

    foreach ($rejectedReports as $r) {
        $notifications[] = [
            'icon'  => 'bi-x-circle',
            'color' => '#dc2626',
            'text'  => 'Report rejected — needs revision',
            'sub'   => formatDate($r['date']),
            'url'   => BASE_URL . '/modules/teacher/tod/daily_report.php?id=' . $r['reportID'],
        ];
    }
    $notifCount = count($notifications);
}
?>

<!-- ========== HEADER ========== -->
<header class="app-header">

    <!-- Kitufe cha kufunga/kufungua sidebar — kiko header -->
    <button class="btn-collapse" id="btnCollapse" title="Toggle Sidebar">
        <i class="bi bi-list"></i>
    </button>

    <!-- Search bar -->
    <div class="header-search">
        <i class="bi bi-search"></i>
        <input type="text" placeholder="Search...">
    </div>

    <!-- Vipengele vya kulia vya header -->
    <div class="header-right">

        <!-- Notifications dropdown -->
        <div class="dropdown">
            <button class="header-icon-btn" title="Notifications"
                    data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-bell"></i>
                <!-- Badge inaonyesha idadi ya notifications mpya -->
                <?php if ($notifCount > 0): ?>
                <span class="notif-badge"><?= $notifCount ?></span>
                <?php endif; ?>
            </button>

            <!-- Notifications dropdown -->
            <ul class="dropdown-menu dropdown-menu-end"
                style="min-width:300px;border:1px solid var(--border);border-radius:14px;box-shadow:var(--shadow-md);padding:8px;">
                <li>
                    <div style="padding:10px 14px 6px;display:flex;justify-content:space-between;align-items:center;">
                        <span style="font-family:'Sora',sans-serif;font-size:0.9rem;font-weight:700;color:var(--text);">Notifications</span>
                        <?php if ($notifCount > 0): ?>
                        <span style="background:#ef4444;color:white;border-radius:20px;padding:1px 8px;font-size:0.65rem;font-weight:700;"><?= $notifCount ?> new</span>
                        <?php endif; ?>
                    </div>
                </li>
                <li><hr class="dropdown-divider" style="margin:4px 0;"></li>

                <?php if (empty($notifications)): ?>
                <li>
                    <div style="padding:24px 14px;text-align:center;color:var(--muted);font-size:0.85rem;">
                        <i class="bi bi-bell-slash" style="font-size:28px;display:block;margin-bottom:8px;opacity:0.3;"></i>
                        No new notifications
                    </div>
                </li>
                <?php else: ?>
                <?php foreach ($notifications as $n): ?>
                <li>
                    <a href="<?= $n['url'] ?>" class="dropdown-item"
                       style="border-radius:8px;padding:10px 12px;display:flex;gap:12px;align-items:flex-start;">
                        <div style="width:34px;height:34px;background:<?= $n['color'] ?>20;border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="bi <?= $n['icon'] ?>" style="color:<?= $n['color'] ?>;font-size:15px;"></i>
                        </div>
                        <div style="flex:1;overflow:hidden;">
                            <div style="font-size:0.82rem;font-weight:600;color:var(--text);white-space:normal;line-height:1.3;"><?= $n['text'] ?></div>
                            <div style="font-size:0.72rem;color:var(--muted);margin-top:2px;"><?= $n['sub'] ?></div>
                        </div>
                    </a>
                </li>
                <?php endforeach; ?>

                <li><hr class="dropdown-divider" style="margin:4px 0;"></li>
                <li>
                    <?php if ($role === 'Headmaster'): ?>
                    <a href="<?= BASE_URL ?>/modules/headmaster/reports/approve_report.php"
                       class="dropdown-item" style="font-size:0.8rem;text-align:center;color:var(--primary-light);border-radius:8px;">
                        View all pending reports →
                    </a>
                    <?php endif; ?>
                </li>
                <?php endif; ?>
            </ul>
        </div>

        <!-- Kigawanyo -->
        <div class="header-divider"></div>

        <!-- User dropdown — profile, change password, logout -->
        <div class="dropdown">
            <div class="header-user" data-bs-toggle="dropdown" aria-expanded="false">
                <div class="header-user-avatar"><?= $initials ?></div>
                <div class="header-user-info">
                    <span class="h-user-name"><?= clean($fullName) ?></span>
                    <span class="h-user-role"><?= $roleLabel ?></span>
                </div>
                <i class="bi bi-chevron-down" style="font-size:12px;color:var(--muted);margin-left:4px;"></i>
            </div>

            <ul class="dropdown-menu dropdown-menu-end"
                style="min-width:210px;border:1px solid var(--border);border-radius:14px;box-shadow:var(--shadow-md);padding:8px;">
                <li>
                    <span class="dropdown-item-text" style="font-size:0.75rem;color:var(--muted);padding:6px 14px;">
                        Signed in as <strong><?= clean($_SESSION[SESS_USERNAME] ?? '') ?></strong>
                    </span>
                </li>
                <li><hr class="dropdown-divider" style="margin:4px 0;"></li>

                <!-- My Profile link -->
                <li>
                    <a class="dropdown-item" href="<?= BASE_URL ?>/auth/my_profile.php"
                       style="font-size:0.875rem;border-radius:8px;padding:9px 14px;">
                        <i class="bi bi-person-circle me-2"></i> My Profile
                    </a>
                </li>

                <!-- Change Password link -->
                <li>
                    <a class="dropdown-item" href="<?= BASE_URL ?>/auth/change_password.php"
                       style="font-size:0.875rem;border-radius:8px;padding:9px 14px;">
                        <i class="bi bi-lock me-2"></i> Change Password
                    </a>
                </li>

                <li><hr class="dropdown-divider" style="margin:4px 0;"></li>

                <!-- Logout -->
                <li>
                    <a class="dropdown-item text-danger" href="<?= BASE_URL ?>/auth/logout.php"
                       style="font-size:0.875rem;border-radius:8px;padding:9px 14px;">
                        <i class="bi bi-box-arrow-left me-2"></i> Logout
                    </a>
                </li>
            </ul>
        </div>

    </div><!-- end header-right -->

</header><!-- end app-header -->