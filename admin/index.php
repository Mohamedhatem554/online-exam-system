<?php
// Opening /admin/ in the browser goes to the admin dashboard (or to the login page).
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
redirect('/admin/dashboard.php');
