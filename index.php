<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/includes/functions.php';

if (!isLoggedIn()) {
    redirect(BASE_URL . '/auth/login.php');
}

redirect(getDashboardURL(currentRole()));
