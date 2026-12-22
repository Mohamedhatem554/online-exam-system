<?php
// Include this file at the top of every page. It starts the session,
// connects to the database and provides the login/role checks.

if (session_status() === PHP_SESSION_NONE) {
    // Hide the session cookie from JavaScript and do not send it with requests from other websites
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

// Is somebody logged in?
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// Dashboard address for the current user's role
function dashboard_path() {
    if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
        return '/admin/dashboard.php';
    }
    return '/student/dashboard.php';
}

// Visitors who are not logged in are sent to the login page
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
