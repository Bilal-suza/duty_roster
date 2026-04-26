<?php
// ============================================================
//  includes/auth_check.php
//  Angalia ruhusa — wekwa juu ya kila ukurasa wa module
//  Matumizi: require_once + define('ALLOWED_ROLES', [...])
// ============================================================

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Thibitisha mtumiaji ameingia
requireLogin();

// Kama roles zimewekwa kwenye ukurasa — thibitisha
if (defined('ALLOWED_ROLES')) {
    requireRole(ALLOWED_ROLES);
}
