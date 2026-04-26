<?php
// ============================================================
//  includes/sidebar.php
//  Sidebar ya mfumo — inabadilika kulingana na role ya mtumiaji
// ============================================================

// Pata jina la kwanza la mtumiaji kwa ajili ya avatar initials
$fullName   = currentFullName();
$nameParts  = explode(' ', trim($fullName));
$initials   = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));
$role       = currentRole();

// Pata jina la file ya sasa kujua menu gani iwe active
$currentFile = basename($_SERVER['PHP_SELF']);
$currentDir  = basename(dirname($_SERVER['PHP_SELF']));
?>

<!-- Overlay ya giza kwa mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- ========== SIDEBAR ========== -->
<nav class="sidebar" id="sidebar">

    <!-- Logo sehemu ya juu -->
    <div class="sidebar-logo">
        <div class="logo-icon">
            <i class="bi bi-shield-check"></i>
        </div>
        <div class="logo-text">
            <span>Duty Roster</span>
            <span>Management System</span>
        </div>
    </div>

    <!-- Taarifa za mtumiaji -->
    <div class="sidebar-user">
        <div class="user-avatar"><?= $initials ?></div>
        <div class="user-info">
            <span class="user-name"><?= clean($fullName) ?></span>
            <span class="user-role">
                <?php
                // Onyesha jina zuri la role
                echo match($role) {
                    'Headmaster'    => 'Head Teacher',
                    'Teacher'       => 'Teacher',
                    'StudentLeader' => 'Student Leader',
                    'Admin'         => 'Administrator',
                    default         => $role
                };
                ?>
            </span>
        </div>
    </div>

    <!-- ===== MENU YA HEADMASTER ===== -->
    <?php if ($role === 'Headmaster'): ?>
    <div class="sidebar-menu">

        <!-- Main -->
        <div class="menu-section-title">Main</div>

        <a href="<?= BASE_URL ?>/modules/headmaster/dashboard.php"
           class="menu-item <?= $currentFile === 'dashboard.php' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i>
            <span class="menu-label">Dashboard</span>
        </a>

        <!-- Staff Management -->
        <div class="menu-section-title">Staff Management</div>

        <!-- Teachers menu na submenu -->
        <a class="menu-item <?= $currentDir === 'teachers' ? 'open active' : '' ?>"
           data-toggle="submenu" data-target="submenu-teachers" href="#">
            <i class="bi bi-person-badge"></i>
            <span class="menu-label">Teachers</span>
            <i class="bi bi-chevron-down menu-arrow"></i>
        </a>
        <div class="submenu <?= $currentDir === 'teachers' ? 'open' : '' ?>" id="submenu-teachers">
            <a href="<?= BASE_URL ?>/modules/headmaster/teachers/list.php"
               class="menu-item <?= $currentFile === 'list.php' && $currentDir === 'teachers' ? 'active' : '' ?>">
                <i class="bi bi-list-ul"></i>
                <span class="menu-label">All Teachers</span>
            </a>
            <a href="<?= BASE_URL ?>/modules/headmaster/teachers/add.php"
               class="menu-item <?= $currentFile === 'add.php' && $currentDir === 'teachers' ? 'active' : '' ?>">
                <i class="bi bi-person-plus"></i>
                <span class="menu-label">Add Teacher</span>
            </a>
            <a href="<?= BASE_URL ?>/modules/headmaster/teachers/assign_class.php"
               class="menu-item <?= $currentFile === 'assign_class.php' ? 'active' : '' ?>">
                <i class="bi bi-person-check"></i>
                <span class="menu-label">Assign Class Teacher</span>
            </a>
        </div>

        <!-- Students -->
        <a class="menu-item <?= $currentDir === 'students' ? 'open active' : '' ?>"
           data-toggle="submenu" data-target="submenu-students" href="#">
            <i class="bi bi-people"></i>
            <span class="menu-label">Students</span>
            <i class="bi bi-chevron-down menu-arrow"></i>
        </a>
        <div class="submenu <?= $currentDir === 'students' ? 'open' : '' ?>" id="submenu-students">
            <a href="<?= BASE_URL ?>/modules/headmaster/students/list.php"
               class="menu-item <?= $currentFile === 'list.php' && $currentDir === 'students' ? 'active' : '' ?>">
                <i class="bi bi-list-ul"></i>
                <span class="menu-label">All Students</span>
            </a>
            <a href="<?= BASE_URL ?>/modules/headmaster/students/add.php"
               class="menu-item <?= $currentFile === 'add.php' && $currentDir === 'students' ? 'active' : '' ?>">
                <i class="bi bi-person-plus"></i>
                <span class="menu-label">Add Student</span>
            </a>
        </div>

        <!-- Student Leaders -->
        <a class="menu-item <?= $currentDir === 'leaders' ? 'open active' : '' ?>"
           data-toggle="submenu" data-target="submenu-leaders" href="#">
            <i class="bi bi-person-raised-hand"></i>
            <span class="menu-label">Student Leaders</span>
            <i class="bi bi-chevron-down menu-arrow"></i>
        </a>
        <div class="submenu <?= $currentDir === 'leaders' ? 'open' : '' ?>" id="submenu-leaders">
            <a href="<?= BASE_URL ?>/modules/headmaster/leaders/list.php"
               class="menu-item <?= $currentFile === 'list.php' && $currentDir === 'leaders' ? 'active' : '' ?>">
                <i class="bi bi-list-ul"></i>
                <span class="menu-label">All Leaders</span>
            </a>
            <a href="<?= BASE_URL ?>/modules/headmaster/leaders/add.php"
               class="menu-item <?= $currentFile === 'add.php' && $currentDir === 'leaders' ? 'active' : '' ?>">
                <i class="bi bi-person-plus"></i>
                <span class="menu-label">Add Leader</span>
            </a>
        </div>

        <!-- Classes -->
        <a class="menu-item <?= $currentDir === 'classes' ? 'open active' : '' ?>"
           data-toggle="submenu" data-target="submenu-classes" href="#">
            <i class="bi bi-building"></i>
            <span class="menu-label">Classes</span>
            <i class="bi bi-chevron-down menu-arrow"></i>
        </a>
        <div class="submenu <?= $currentDir === 'classes' ? 'open' : '' ?>" id="submenu-classes">
            <a href="<?= BASE_URL ?>/modules/headmaster/classes/list.php"
               class="menu-item <?= $currentFile === 'list.php' && $currentDir === 'classes' ? 'active' : '' ?>">
                <i class="bi bi-list-ul"></i>
                <span class="menu-label">All Classes</span>
            </a>
        </div>

        <!-- Duty Management -->
        <div class="menu-section-title">Duty Management</div>

        <!-- TOD Schedule -->
        <a class="menu-item <?= $currentDir === 'schedule' ? 'open active' : '' ?>"
           data-toggle="submenu" data-target="submenu-schedule" href="#">
            <i class="bi bi-calendar2-week"></i>
            <span class="menu-label">TOD Schedule</span>
            <i class="bi bi-chevron-down menu-arrow"></i>
        </a>
        <div class="submenu <?= $currentDir === 'schedule' ? 'open' : '' ?>" id="submenu-schedule">
            <a href="<?= BASE_URL ?>/modules/headmaster/schedule/list.php"
               class="menu-item <?= $currentFile === 'list.php' && $currentDir === 'schedule' ? 'active' : '' ?>">
                <i class="bi bi-calendar3"></i>
                <span class="menu-label">View Schedule</span>
            </a>
            <a href="<?= BASE_URL ?>/modules/headmaster/schedule/create.php"
               class="menu-item <?= $currentFile === 'create.php' ? 'active' : '' ?>">
                <i class="bi bi-plus-circle"></i>
                <span class="menu-label">Create Schedule</span>
            </a>
            <a href="<?= BASE_URL ?>/modules/headmaster/schedule/assign_leader.php"
               class="menu-item <?= $currentFile === 'assign_leader.php' ? 'active' : '' ?>">
                <i class="bi bi-person-check"></i>
                <span class="menu-label">Assign Leaders</span>
            </a>
        </div>

        <!-- Approve Reports -->
        <a href="<?= BASE_URL ?>/modules/headmaster/reports/approve_report.php"
           class="menu-item <?= $currentFile === 'approve_report.php' ? 'active' : '' ?>">
            <i class="bi bi-check2-square"></i>
            <span class="menu-label">Approve Reports</span>
            <!-- Badge itaonyesha idadi ya ripoti zinazongoja -->
            <span class="menu-badge" id="pendingReportsBadge">0</span>
        </a>

        <!-- Reports -->
        <div class="menu-section-title">Reports</div>

        <a class="menu-item <?= $currentDir === 'reports' ? 'open active' : '' ?>"
           data-toggle="submenu" data-target="submenu-reports" href="#">
            <i class="bi bi-file-earmark-bar-graph"></i>
            <span class="menu-label">Reports</span>
            <i class="bi bi-chevron-down menu-arrow"></i>
        </a>
        <div class="submenu <?= $currentDir === 'reports' ? 'open' : '' ?>" id="submenu-reports">
            <a href="<?= BASE_URL ?>/modules/headmaster/reports/attendance.php"
               class="menu-item <?= $currentFile === 'attendance.php' ? 'active' : '' ?>">
                <i class="bi bi-graph-up"></i>
                <span class="menu-label">Attendance Report</span>
            </a>
            <a href="<?= BASE_URL ?>/modules/headmaster/reports/duties.php"
               class="menu-item <?= $currentFile === 'duties.php' ? 'active' : '' ?>">
                <i class="bi bi-clipboard-data"></i>
                <span class="menu-label">Duty Performance</span>
            </a>
        </div>

    </div><!-- end sidebar-menu headmaster -->

    <!-- ===== MENU YA TEACHER ===== -->
    <?php elseif ($role === 'Teacher'): ?>
    <div class="sidebar-menu">

        <div class="menu-section-title">Main</div>

        <a href="<?= BASE_URL ?>/modules/teacher/dashboard.php"
           class="menu-item <?= $currentFile === 'dashboard.php' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i>
            <span class="menu-label">Dashboard</span>
        </a>

        <!-- TOD Schedule — mwalimu yeyote anaona hii -->
        <a href="<?= BASE_URL ?>/modules/teacher/schedule/view.php"
           class="menu-item <?= $currentFile === 'view.php' ? 'active' : '' ?>">
            <i class="bi bi-calendar2-week"></i>
            <span class="menu-label">TOD Schedule</span>
        </a>

        <!-- Orodha ya watu — view tu -->
        <div class="menu-section-title">View Only</div>

        <a href="<?= BASE_URL ?>/modules/teacher/view/teachers.php"
           class="menu-item <?= $currentFile === 'teachers.php' ? 'active' : '' ?>">
            <i class="bi bi-person-badge"></i>
            <span class="menu-label">Teachers List</span>
        </a>

        <a href="<?= BASE_URL ?>/modules/teacher/view/students.php"
           class="menu-item <?= $currentFile === 'students.php' ? 'active' : '' ?>">
            <i class="bi bi-people"></i>
            <span class="menu-label">Students List</span>
        </a>

        <a href="<?= BASE_URL ?>/modules/teacher/view/leaders.php"
           class="menu-item <?= $currentFile === 'leaders.php' ? 'active' : '' ?>">
            <i class="bi bi-person-raised-hand"></i>
            <span class="menu-label">Student Leaders</span>
        </a>

        <!-- Class Teacher section — inaonekana kama amepewa darasa -->
        <?php if (isClassTeacher(currentRefID())): ?>
        <div class="menu-section-title">My Class</div>

        <a href="<?= BASE_URL ?>/modules/teacher/my_class/students.php"
           class="menu-item <?= $currentFile === 'students.php' && $currentDir === 'my_class' ? 'active' : '' ?>">
            <i class="bi bi-mortarboard"></i>
            <span class="menu-label">My Students</span>
        </a>

        <a href="<?= BASE_URL ?>/modules/teacher/attendance/take.php"
           class="menu-item <?= $currentFile === 'take.php' ? 'active' : '' ?>">
            <i class="bi bi-check2-all"></i>
            <span class="menu-label">Take Attendance</span>
        </a>

        <a href="<?= BASE_URL ?>/modules/teacher/attendance/history.php"
           class="menu-item <?= $currentFile === 'history.php' ? 'active' : '' ?>">
            <i class="bi bi-clock-history"></i>
            <span class="menu-label">Attendance History</span>
        </a>
        <?php endif; ?>

        <!-- TOD section — inaonekana wiki ya zamu yake tu -->
        <?php if (isCurrentTOD(currentRefID())): ?>
        <div class="menu-section-title">On Duty This Week</div>

        <a href="<?= BASE_URL ?>/modules/teacher/tod/dashboard.php"
           class="menu-item <?= $currentFile === 'dashboard.php' && $currentDir === 'tod' ? 'active' : '' ?>">
            <i class="bi bi-clipboard2-check"></i>
            <span class="menu-label">TOD Overview</span>
        </a>

        <a href="<?= BASE_URL ?>/modules/teacher/tod/assign_duty.php"
           class="menu-item <?= $currentFile === 'assign_duty.php' ? 'active' : '' ?>">
            <i class="bi bi-list-task"></i>
            <span class="menu-label">Assign Duties</span>
        </a>

        <a href="<?= BASE_URL ?>/modules/teacher/tod/view_progress.php"
           class="menu-item <?= $currentFile === 'view_progress.php' ? 'active' : '' ?>">
            <i class="bi bi-bar-chart-steps"></i>
            <span class="menu-label">View Progress</span>
        </a>

        <a href="<?= BASE_URL ?>/modules/teacher/tod/daily_report.php"
           class="menu-item <?= $currentFile === 'daily_report.php' ? 'active' : '' ?>">
            <i class="bi bi-journal-text"></i>
            <span class="menu-label">Daily Report</span>
        </a>
        <?php endif; ?>

    </div><!-- end sidebar-menu teacher -->

    <!-- ===== MENU YA STUDENT LEADER ===== -->
    <?php elseif ($role === 'StudentLeader'): ?>
    <div class="sidebar-menu">

        <div class="menu-section-title">Main</div>

        <a href="<?= BASE_URL ?>/modules/student_leader/dashboard.php"
           class="menu-item <?= $currentFile === 'dashboard.php' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i>
            <span class="menu-label">Dashboard</span>
        </a>

        <a href="<?= BASE_URL ?>/modules/student_leader/schedule.php"
           class="menu-item <?= $currentFile === 'schedule.php' ? 'active' : '' ?>">
            <i class="bi bi-calendar2-week"></i>
            <span class="menu-label">TOD Schedule</span>
        </a>

        <div class="menu-section-title">My Duties</div>

        <a href="<?= BASE_URL ?>/modules/student_leader/my_duties.php"
           class="menu-item <?= $currentFile === 'my_duties.php' ? 'active' : '' ?>">
            <i class="bi bi-list-task"></i>
            <span class="menu-label">My Assigned Duties</span>
        </a>

        <a href="<?= BASE_URL ?>/modules/student_leader/update_progress.php"
           class="menu-item <?= $currentFile === 'update_progress.php' ? 'active' : '' ?>">
            <i class="bi bi-check2-circle"></i>
            <span class="menu-label">Update Progress</span>
        </a>

    </div><!-- end sidebar-menu student leader -->
    <?php endif; ?>

    <!-- Footer ya sidebar — logout -->
    <div class="sidebar-footer">
        <a href="<?= BASE_URL ?>/auth/logout.php" class="menu-item text-danger-soft">
            <i class="bi bi-box-arrow-left"></i>
            <span class="menu-label">Logout</span>
        </a>
    </div>

</nav><!-- end sidebar -->
