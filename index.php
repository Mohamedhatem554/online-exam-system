<?php
// Entry point: send visitors to the login page, or to their dashboard if logged in.
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect(dashboard_path());
}
redirect('/login.php');
