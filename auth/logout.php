<?php
// ============================================================
//  auth/logout.php
// ============================================================
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';

// Futa session data yote
$_SESSION = [];

// Futa session cookie
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}

session_destroy();

redirect(BASE_URL . '/auth/login.php', 'success', 'Umetoka kwenye mfumo. Karibu tena!');
