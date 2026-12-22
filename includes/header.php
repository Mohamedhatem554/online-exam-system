<?php
// Top of every page: <head>, Bootstrap and the navigation bar.
// Set these variables BEFORE including this file:
//   $page_title  - text for the browser tab
//   $active_page - which menu item is highlighted
//   $no_navbar   - true on the login and register pages
if (!isset($page_title))  { $page_title = 'Online Exam System'; }
if (!isset($active_page)) { $active_page = ''; }
if (!isset($no_navbar))   { $no_navbar = false; }
$role = $_SESSION['user_role'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?> | Online Exam System</title>
    <link href="<?= BASE_URL ?>\assets\css\bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;600;700&family=Source+Serif+4:wght@500;700&display=swap" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="<?= $no_navbar ? '' : 'app-body' ?>">
<?php if (!$no_navbar): ?>
<nav class="navbar navbar-expand-lg navbar-dark app-navbar">
    <div class="container">
        <a class="navbar-brand" href="<?= BASE_URL . dashboard_path() ?>">Online Exam System</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">
                <?php if ($role === 'admin'): ?>
                    <li class="nav-item"><a class="nav-link <?= $active_page === 'dashboard' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link <?= $active_page === 'exams' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/exams.php">Manage Examinations</a></li>
                    <li class="nav-item"><a class="nav-link <?= $active_page === 'questions' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/questions.php">Manage Questions</a></li>
                    <li class="nav-item"><a class="nav-link <?= $active_page === 'results' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/results.php">Student Results</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link <?= $active_page === 'dashboard' ? 'active' : '' ?>" href="<?= BASE_URL ?>/student/dashboard.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link <?= $active_page === 'history' ? 'active' : '' ?>" href="<?= BASE_URL ?>/student/history.php">My Results</a></li>
                <?php endif; ?>
            </ul>
            <span class="navbar-text me-lg-3 py-2 py-lg-0"><?= e($_SESSION['user_name'] ?? '') ?> (<?= e($role) ?>)</span>
            <a class="btn btn-outline-light btn-sm" href="<?= BASE_URL ?>/logout.php">Logout</a>
        </div>
    </div>
</nav>
<main class="container py-4">
<?php show_flash(); ?>
<?php endif; ?>
