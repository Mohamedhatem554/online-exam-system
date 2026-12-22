<?php
// ---------------------------------------------------------------
// Database settings (XAMPP defaults: user "root" with NO password)
// ---------------------------------------------------------------
$db_host = 'localhost';
$db_name = 'online_exam_system';
$db_user = 'root';
$db_pass = '';

// Folder name of the project inside htdocs. It is used to build every link.
// If you rename the folder, change this value too.
define('BASE_URL', '/online-exam-system');

// Time zone used for exam start and end times.
// Change it to your own zone if you like, e.g. 'Africa/Cairo' or 'Europe/London'.
date_default_timezone_set('Africa/Cairo');

// If an unexpected error happens, show a simple message instead of technical details.
// The real error is written to the Apache error log (C:\xampp\apache\logs\error.log).
function show_error_page($exception) {
    error_log('Online Exam System error: ' . $exception->getMessage());
    http_response_code(500);
    echo '<h3>Something went wrong</h3>'
       . '<p>The page could not be completed. Please go back and try again.</p>';
    exit;
}
set_exception_handler('show_error_page');

// Connect to MySQL using PDO. $pdo is used by every page.
try {
    $pdo = new PDO(
        "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4",
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // show errors as exceptions
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // rows come back as arrays
            PDO::ATTR_EMULATE_PREPARES   => false,                   // use real prepared statements
        ]
    );
} catch (PDOException $e) {
    die('<h3>Database connection failed</h3>'
      . '<p>Make sure MySQL is running in XAMPP, that you imported <b>database.sql</b>, '
      . 'and that the settings in <b>config/database.php</b> are correct.</p>');
}
