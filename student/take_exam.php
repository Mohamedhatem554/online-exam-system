<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('student');

$student_id = $_SESSION['user_id'];

// ---------------------------------------------------------------
// STEP 1: the student pressed "Start Exam" on the dashboard (POST).
// We store the start time in the database, then show the exam.
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $exam_id = (int) ($_POST['exam_id'] ?? 0);

    // The exam must exist and be published
    $stmt = $pdo->prepare('SELECT id FROM exams WHERE id = ? AND is_published = 1');
    $stmt->execute([$exam_id]);
    if (!$stmt->fetch()) {
        set_flash('danger', 'This examination is not available.');
        redirect('/student/dashboard.php');
    }

    // The exam must have at least one question
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM questions WHERE exam_id = ?');
    $stmt->execute([$exam_id]);
    $question_count = (int) $stmt->fetchColumn();
    if ($question_count === 0) {
        set_flash('warning', 'This examination has no questions yet.');
        redirect('/student/dashboard.php');
    }

    // Only one attempt per exam. If an attempt exists we simply continue it.
    $stmt = $pdo->prepare('SELECT id FROM attempts WHERE student_id = ? AND exam_id = ?');
    $stmt->execute([$student_id, $exam_id]);
    if (!$stmt->fetch()) {
        try {
            $stmt = $pdo->prepare("INSERT INTO attempts (student_id, exam_id, total_questions, started_at, status) VALUES (?, ?, ?, ?, 'in_progress')");
            $stmt->execute([$student_id, $exam_id, $question_count, date('Y-m-d H:i:s')]);
        } catch (PDOException $e) {
            // Double click: the UNIQUE key blocked the second attempt. Nothing to do.
        }
    }

    // Redirect so that refreshing the page does not send the POST form again
    redirect('/student/take_exam.php?exam_id=' . $exam_id);
}

// ---------------------------------------------------------------
// STEP 2: show the exam page (GET)
// ---------------------------------------------------------------
$exam_id = (int) ($_GET['exam_id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT a.id, a.status, a.started_at, e.id AS exam_id, e.title, e.duration_minutes
     FROM attempts a
     JOIN exams e ON e.id = a.exam_id
     WHERE a.student_id = ? AND a.exam_id = ?"
);
$stmt->execute([$student_id, $exam_id]);
$attempt = $stmt->fetch();

if (!$attempt) {
    set_flash('warning', 'Please start the exam from your dashboard.');
    redirect('/student/dashboard.php');
}

// Already submitted? Show the result instead of the exam.
if ($attempt['status'] !== 'in_progress') {
    redirect('/student/result.php?attempt_id=' . $attempt['id']);
}

// Remaining time comes from the start time saved in the database,
// so refreshing the page never resets the timer.
$remaining = seconds_left($attempt['started_at'], $attempt['duration_minutes']);

if ($remaining <= 0) {
    // Time is over and nothing was submitted: close the attempt with no answers
    finish_attempt($pdo, $attempt['id'], $exam_id, [], 'auto_submitted');
    set_flash('warning', 'Your time ran out before you submitted. No answers were saved.');
    redirect('/student/result.php?attempt_id=' . $attempt['id']);
}

// Load the questions. We do NOT select correct_option, so it never reaches the browser.
$stmt = $pdo->prepare('SELECT id, question_text, option_a, option_b, option_c, option_d FROM questions WHERE exam_id = ? ORDER BY id');
$stmt->execute([$exam_id]);
$questions = $stmt->fetchAll();
$total = count($questions);

$option_columns = ['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'];

$page_title    = $attempt['title'];
$active_page   = 'dashboard';
$extra_scripts = ['/assets/js/exam.js'];
require __DIR__ . '/../includes/header.php';
?>
<form method="post" action="<?= BASE_URL ?>/student/submit_exam.php" id="exam-form">
    <input type="hidden" name="exam_id" value="<?= (int) $exam_id ?>">
    <input type="hidden" name="auto_submit" id="auto-submit" value="0">

    <!-- Bar that stays visible while scrolling: title, timer and submit button -->
    <div class="exam-bar sticky-top">
        <div>
            <h1 class="h5 mb-0"><?= e($attempt['title']) ?></h1>
            <small><?= e(plural($total, 'question')) ?></small>
        </div>
        <div class="exam-timer" id="timer" data-remaining="<?= (int) $remaining ?>">
            <span class="timer-label">Time left</span>
            <span id="timer-text">--:--</span>
        </div>
        <button type="submit" class="btn btn-light" id="submit-btn">Submit Exam</button>
    </div>

    <div class="row g-4 mt-0">
        <!-- Question navigation panel (shown first on phones) -->
        <div class="col-lg-4 col-xl-3 order-first order-lg-last">
            <div class="card nav-panel">
                <div class="card-body">
                    <h2 class="h6 mb-3">Questions</h2>
                    <div class="question-grid mb-3">
                        <?php for ($i = 1; $i <= $total; $i++): ?>
                            <a href="#question-<?= $i ?>" class="q-btn" id="nav-<?= $i ?>"><?= $i ?></a>
                        <?php endfor; ?>
                    </div>
                    <div class="small text-muted">Answered: <strong id="answered-count">0</strong> of <?= $total ?></div>
                    <div class="legend small text-muted mt-2">
                        <span><i class="legend-box legend-answered"></i> Answered</span>
                        <span><i class="legend-box"></i> Not answered</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- All questions, one under the other -->
        <div class="col-lg-8 col-xl-9">
            <?php foreach ($questions as $index => $question): ?>
                <?php $number = $index + 1; ?>
                <div class="card question-card mb-3" id="question-<?= $number ?>">
                    <div class="card-body">
                        <div class="question-meta">Question <?= $number ?> of <?= $total ?></div>
                        <p class="question-text"><?= e($question['question_text']) ?></p>

                        <?php foreach ($option_columns as $letter => $column): ?>
                            <label class="option-item" for="q<?= (int) $question['id'] ?>_<?= $letter ?>">
                                <input type="radio" class="form-check-input"
                                       name="answer[<?= (int) $question['id'] ?>]"
                                       id="q<?= (int) $question['id'] ?>_<?= $letter ?>"
                                       value="<?= $letter ?>">
                                <span class="option-letter"><?= $letter ?></span>
                                <span><?= e($question[$column]) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
