<?php
// Remove all session data and go back to the login page.
require_once __DIR__ . '/includes/auth.php';

$_SESSION = [];
session_destroy();

// Start a fresh session only to show the "logged out" message
session_start();
set_flash('success', 'You have been logged out.');
redirect('/login.php');
