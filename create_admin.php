<?php
// ---------------------------------------------------------------
// Creates the FIRST admin account.
// It can only be run from the command line (not from the browser),
// so nobody on the web can use it:
//
//     php create_admin.php
//
// ---------------------------------------------------------------
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

require_once __DIR__ . '/config/database.php';

// Show a question in the terminal and return what the user typed
function ask($question) {
    echo $question;
    return trim((string) fgets(STDIN));
}

echo "\n=== Create an admin account ===\n\n";

$name     = ask('Full name: ');
$email    = strtolower(ask('Email: '));
$password = ask('Password (at least 8 characters, it will be visible while typing): ');

// Basic validation
if ($name === '') {
    exit("Error: the name cannot be empty.\n");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Error: the email address is not valid.\n");
}
if (strlen($password) < 8 || strlen($password) > 72) {
    exit("Error: the password must be between 8 and 72 characters.\n");
}

// Is the email already used?
$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    exit("Error: this email is already registered.\n");
}

// Save the new admin with a hashed password
$stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'admin')");
$stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);

echo "\nDone! Admin account created for $email\n";
echo "You can now log in at http://localhost" . BASE_URL . "/login.php\n\n";
