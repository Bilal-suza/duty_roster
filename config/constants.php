<?php
// ============================================================
//  config/constants.php
//  System-wide constants — Roles, Statuses, Settings
// ============================================================

// --- App Info ---
define('APP_NAME',    'Duty Roster Management System');
define('APP_VERSION', '1.0.0');
define('BASE_URL',    'http://localhost/duty_roster'); // ← badilisha na URL yako

// --- Roles ---
define('ROLE_ADMIN',          'Admin');
define('ROLE_HEADMASTER',     'Headmaster');
define('ROLE_TEACHER',        'Teacher');
define('ROLE_STUDENT_LEADER', 'StudentLeader');

// --- Teacher Statuses ---
define('STATUS_ACTIVE',       'active');
define('STATUS_INACTIVE',     'inactive');

// --- Attendance Statuses ---
define('ATTEND_PRESENT',      'present');
define('ATTEND_ABSENT',       'absent');
define('ATTEND_SICK',         'sick');
define('ATTEND_PERMITTED',    'permitted');

// --- Duty Schedule Statuses ---
define('SCHEDULE_PENDING',     'pending');
define('SCHEDULE_ON_PROGRESS', 'on_progress');
define('SCHEDULE_COMPLETED',   'completed');

// --- Duty Progress Statuses ---
define('PROGRESS_PENDING',     'pending');
define('PROGRESS_IN_PROGRESS', 'in_progress');
define('PROGRESS_COMPLETED',   'completed');

// --- Approval Statuses ---
define('APPROVAL_PENDING',     'pending');
define('APPROVAL_ACCEPTED',    'accepted');
define('APPROVAL_REJECTED',    'rejected');

// --- Terms ---
define('TERM_ONE',  'Term 1');
define('TERM_TWO',  'Term 2');

// --- Age/Retirement Constraints ---
define('MAX_STAFF_AGE',            60);   // miaka 60
define('MIN_MONTHS_TO_RETIREMENT',  6);   // miezi 6 iliyobaki

// --- Session Keys ---
define('SESS_USER_ID',    'user_id');
define('SESS_USERNAME',   'username');
define('SESS_ROLE',       'role');
define('SESS_REF_ID',     'reference_id');
define('SESS_FULL_NAME',  'full_name');
define('SESS_LOGGED_IN',  'logged_in');

// --- Pagination ---
define('RECORDS_PER_PAGE', 15);

// --- Academic Year (current) ---
define('CURRENT_ACADEMIC_YEAR', date('Y'));
