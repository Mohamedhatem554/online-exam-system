<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('student');

// This page only accepts the exam form (POST)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/student/dashboard.php');
}

$student_id = $_SESSION['user_id'];
$exam_id    = (int) ($_POST['exam_id'] ?? 0);

// Find this student's attempt for the exam
$stmt = $pdo->prepare(
    "SELECT a.id, a.status, a.started_at, e.duration_minutes
     FROM attempts a
     JOIN exams e ON e.id = a.exam_id
     WHERE a.student_id = ? AND a.exam_id = ?"
);
$stmt->execute([$student_id, $exam_id]);
$attempt = $stmt->fetch();

if (!$attempt) {
    set_flash('danger', 'No exam attempt was found.');
    redirect('/student/dashboard.php');
}

// Already submitted? Do not submit twice.
if ($attempt['status'] !== 'in_progress') {
    set_flash('info', 'This exam was already submitted.');
    redirect('/student/result.php?attempt_id=' . $attempt['id']);
}

// Check the time limit on the server (the browser timer is only a display)
$remaining = seconds_left($attempt['started_at'], $attempt['duration_minutes']);
$timer_flag = (post_value('auto_submit') === '1');

if ($remaining < -GRACE_SECONDS) {
    // Far too late: the answers are ignored
    $answers = [];
    $status  = 'auto_submitted';
    set_flash('warning', 'The time limit was exceeded, so your answers were not counted.');
} else {
    $answers = $_POST['answer'] ?? [];
    $status  = ($timer_flag || $remaining <= 0) ? 'auto_submitted' : 'submitted';
}

// Save the answers and calculate the score (all done in PHP)
$saved = finish_attempt($pdo, $attempt['id'], $exam_id, $answers, $status);

if (!$saved) {
    // Two requests arrived at the same moment and the other one won (for example a double click):
    // the exam IS saved, so just show the result. Otherwise something really went wrong.
    $stmt = $pdo->prepare('SELECT status FROM attempts WHERE id = ?');
    $stmt->execute([$attempt['id']]);
    if ($stmt->fetchColumn() !== 'in_progress') {
        set_flash('info', 'This exam was already submitted.');
        redirect('/student/result.php?attempt_id=' . $attempt['id']);
    }
    set_flash('danger', 'Your exam could not be saved. Please try submitting again.');
    redirect('/student/take_exam.php?exam_id=' . $exam_id);
}

redirect('/student/result.php?attempt_id=' . $attempt['id']);
