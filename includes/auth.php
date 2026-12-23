<?php

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function dashboard_path() {
    if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
        return '/admin/dashboard.php';
    }
    return '/student/dashboard.php';
}

function require_login() {
    if (!is_logged_in()) {
        set_flash('warning', 'Please log in to continue.');
        redirect('/login.php');
    }
}

// Only allow one role ('admin' or 'student') to open a page
function require_role($role) {
    require_login();
    if ($_SESSION['user_role'] !== $role) {
        set_flash('danger', 'You do not have permission to open that page.');
        redirect(dashboard_path());
    }
}
