<?php
// Small helper functions used by many pages.

// Extra seconds allowed after the timer ends (the browser needs a moment to send the form).
define('GRACE_SECONDS', 30);

// Escape text before printing it in HTML. This prevents XSS attacks.
function e($text) {
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

// Go to another page of the project, e.g. redirect('/login.php'), then stop the script.
function redirect($path) {
    header('Location: ' . BASE_URL . $path);
    exit;
}

// Read a text value from a submitted form. Passwords should not be trimmed.
function post_value($name, $trim = true) {
    $value = $_POST[$name] ?? '';
    if (!is_string($value)) {
        return '';
    }
    return $trim ? trim($value) : $value;
}

// Flash messages are shown once, on the next page that is opened.
function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function show_flash() {
    if (isset($_SESSION['flash'])) {
        $type    = e($_SESSION['flash']['type']);      // success, danger, warning, info
        $message = e($_SESSION['flash']['message']);
        echo '<div class="alert alert-' . $type . '" role="alert">' . $message . '</div>';
        unset($_SESSION['flash']);
    }
}

// Percentage with one decimal, e.g. percentage(7, 10) gives 70
function percentage($score, $total) {
    if ($total <= 0) {
        return 0;
    }
    return round(($score / $total) * 100, 1);
}

// plural(1, 'minute') gives "1 minute", plural(5, 'minute') gives "5 minutes"
function plural($count, $word) {
    return $count . ' ' . $word . ($count == 1 ? '' : 's');
}

// Show a date like "05 Jan 2027, 14:30"
function format_date($datetime) {
    if (!$datetime) {
        return '-';
    }
    return date('d M Y, H:i', strtotime($datetime));
}

// How many seconds are left? A negative number means the time is over.
// This is calculated from the start time stored in the database.
function seconds_left($started_at, $duration_minutes) {
    $end_time = strtotime($started_at) + ($duration_minutes * 60);
    return $end_time - time();
}

// Colored badge for an attempt status
function status_badge($status) {
    if ($status === 'submitted') {
        return '<span class="badge text-bg-success">Submitted</span>';
    }
    if ($status === 'auto_submitted') {
        return '<span class="badge text-bg-warning">Auto-submitted</span>';
    }
    return '<span class="badge text-bg-secondary">In progress</span>';
}

// Close attempts whose time is over and that were never submitted (for example, the student
// closed the browser). Answers are only saved when the form is submitted, so these attempts
// get a score of 0. Without this they would stay "In progress" forever.
function close_expired_attempts($pdo) {
    $limit = date('Y-m-d H:i:s', time() - GRACE_SECONDS);
    $stmt = $pdo->prepare(
        "UPDATE attempts a
         JOIN exams e ON e.id = a.exam_id
         SET a.status = 'auto_submitted',
             a.submitted_at = DATE_ADD(a.started_at, INTERVAL e.duration_minutes MINUTE)
         WHERE a.status = 'in_progress'
           AND DATE_ADD(a.started_at, INTERVAL e.duration_minutes MINUTE) < ?"
    );
    $stmt->execute([$limit]);
}

// Close an attempt: save the answers and calculate the score on the SERVER.
// $answers looks like [question_id => 'A', ...]. Returns true on success,
// or false if the attempt was already closed (this stops duplicate submissions).
function finish_attempt($pdo, $attempt_id, $exam_id, $answers, $status) {
    if (!is_array($answers)) {
        $answers = [];
    }
    $valid_options = ['A', 'B', 'C', 'D'];

    // Load the correct answers from the database (they never reach the browser)
    $stmt = $pdo->prepare('SELECT id, correct_option FROM questions WHERE exam_id = ?');
    $stmt->execute([$exam_id]);
    $questions = $stmt->fetchAll();

    try {
        $pdo->beginTransaction();

        // Close the attempt. This works only once because of "status = 'in_progress'".
        $stmt = $pdo->prepare("UPDATE attempts SET status = ?, submitted_at = ? WHERE id = ? AND status = 'in_progress'");
        $stmt->execute([$status, date('Y-m-d H:i:s'), $attempt_id]);
        if ($stmt->rowCount() === 0) {
            $pdo->rollBack();
            return false;
        }

        // Save each valid answer and count the correct ones
        $score  = 0;
        $insert = $pdo->prepare('INSERT INTO attempt_answers (attempt_id, question_id, selected_option) VALUES (?, ?, ?)');
        foreach ($questions as $question) {
            $question_id = $question['id'];
            if (!isset($answers[$question_id]) || !in_array($answers[$question_id], $valid_options, true)) {
                continue;   // unanswered or invalid value
            }
            $insert->execute([$attempt_id, $question_id, $answers[$question_id]]);
            if ($answers[$question_id] === $question['correct_option']) {
                $score++;
            }
        }

        // Save the final score
        $stmt = $pdo->prepare('UPDATE attempts SET score = ?, total_questions = ? WHERE id = ?');
        $stmt->execute([$score, count($questions), $attempt_id]);

        $pdo->commit();
        return true;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return false;
    }
}
