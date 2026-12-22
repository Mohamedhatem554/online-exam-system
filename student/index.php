<?php
// Opening /student/ in the browser goes to the student dashboard (or to the login page).
require_once __DIR__ . '/../includes/auth.php';
require_role('student');
redirect('/student/dashboard.php');
