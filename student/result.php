<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('student');

$attempt_id = (int) ($_GET['attempt_id'] ?? 0);

// A student can only open his or her OWN results (student_id must match the session)
$stmt = $pdo->prepare(
    "SELECT a.id, a.exam_id, a.score, a.total_questions, a.status, a.submitted_at, e.title, u.name AS student_name
     FROM attempts a
     JOIN exams e ON e.id = a.exam_id
     JOIN users u ON u.id = a.student_id
     WHERE a.id = ? AND a.student_id = ?"
);
$stmt->execute([$attempt_id, $_SESSION['user_id']]);
$attempt = $stmt->fetch();

if (!$attempt) {
    set_flash('danger', 'Result not found.');
    redirect('/student/history.php');
}

// Not finished yet? Go back to the exam.
if ($attempt['status'] === 'in_progress') {
    redirect('/student/take_exam.php?exam_id=' . $attempt['exam_id']);
}

// How many questions were answered? (the rest count as incorrect)
$stmt = $pdo->prepare('SELECT COUNT(*) FROM attempt_answers WHERE attempt_id = ?');
$stmt->execute([$attempt_id]);
$answered = (int) $stmt->fetchColumn();

$total     = (int) $attempt['total_questions'];
$correct   = (int) $attempt['score'];
$incorrect = $total - $correct;
$unanswered = $total - $answered;
$percent   = percentage($correct, $total);

$page_title  = 'Result';
$active_page = 'history';
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
                    <div>
                        <h1 class="page-title mb-1"><?= e($attempt['title']) ?></h1>
                        <div class="text-muted">Student: <?= e($attempt['student_name']) ?></div>
                    </div>
                    <div><?= status_badge($attempt['status']) ?></div>
                </div>

                <div class="score-box mb-4">
                    <div class="score-percent"><?= $percent ?>%</div>
                    <div class="text-muted">Final score: <strong><?= $correct ?> / <?= $total ?></strong></div>
                    <div class="progress mt-3" role="progressbar" aria-label="Score" aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar" style="width: <?= $percent ?>%"></div>
                    </div>
                </div>

                <div class="row g-3 text-center mb-4">
                    <div class="col-4"><div class="stat-tile"><div class="stat-number"><?= $total ?></div><div class="text-muted">Total questions</div></div></div>
                    <div class="col-4"><div class="stat-tile"><div class="stat-number text-success"><?= $correct ?></div><div class="text-muted">Correct</div></div></div>
                    <div class="col-4"><div class="stat-tile"><div class="stat-number text-danger"><?= $incorrect ?></div><div class="text-muted">Incorrect</div></div></div>
                </div>

                <?php if ($unanswered > 0): ?>
                    <p class="text-muted small">Incorrect includes <?= $unanswered ?> unanswered question<?= $unanswered === 1 ? '' : 's' ?>.</p>
                <?php endif; ?>
                <?php if ($attempt['status'] === 'auto_submitted'): ?>
                    <p class="text-muted small">This exam was closed automatically because the time limit ended.</p>
                <?php endif; ?>
                <p class="text-muted small">Submitted on <?= e(format_date($attempt['submitted_at'])) ?></p>

                <div class="d-flex gap-2 flex-wrap">
                    <a href="<?= BASE_URL ?>/student/dashboard.php" class="btn btn-primary">Back to Dashboard</a>
                    <a href="<?= BASE_URL ?>/student/history.php" class="btn btn-outline-primary">My Results</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
