<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('student');
close_expired_attempts($pdo);   // tidy up attempts whose time ran out

$student_id = $_SESSION['user_id'];

// Published exams, plus this student's attempt (if any) for each one
$stmt = $pdo->prepare(
    "SELECT e.id, e.title, e.description, e.duration_minutes,
            (SELECT COUNT(*) FROM questions q WHERE q.exam_id = e.id) AS question_count,
            a.status AS attempt_status, a.id AS attempt_id, a.started_at
     FROM exams e
     LEFT JOIN attempts a ON a.exam_id = e.id AND a.student_id = ?
     WHERE e.is_published = 1
     ORDER BY e.created_at DESC, e.id DESC"
);
$stmt->execute([$student_id]);
$exams = $stmt->fetchAll();

// The 5 most recent results
$stmt = $pdo->prepare(
    "SELECT a.id, a.score, a.total_questions, a.submitted_at, e.title
     FROM attempts a
     JOIN exams e ON e.id = a.exam_id
     WHERE a.student_id = ? AND a.status <> 'in_progress'
     ORDER BY a.submitted_at DESC
     LIMIT 5"
);
$stmt->execute([$student_id]);
$results = $stmt->fetchAll();

$page_title  = 'Dashboard';
$active_page = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="mb-4">
    <h1 class="page-title mb-1">Welcome, <?= e($_SESSION['user_name']) ?></h1>
    <p class="text-muted mb-0">Pick an exam below. Each exam can be taken once.</p>
</div>

<h2 class="section-title">Available examinations</h2>
<?php if (empty($exams)): ?>
    <div class="card mb-4"><div class="card-body text-muted">No examinations are published yet. Check back later.</div></div>
<?php else: ?>
    <div class="row g-3 mb-5">
        <?php foreach ($exams as $exam): ?>
            <div class="col-md-6 col-xl-4">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <h3 class="h5 mb-2"><?= e($exam['title']) ?></h3>
                        <p class="text-muted line-clamp mb-3"><?= e($exam['description']) ?></p>
                        <div class="exam-facts mb-3">
                            <span><?= e(plural((int) $exam['question_count'], 'question')) ?></span>
                            <span><?= e(plural((int) $exam['duration_minutes'], 'minute')) ?></span>
                        </div>
                        <div class="mt-auto">
                            <?php if ($exam['attempt_status'] === null): ?>
                                <?php if ($exam['question_count'] > 0): ?>
                                    <!-- Starting an exam changes data, so it uses a POST form -->
                                    <form method="post" action="<?= BASE_URL ?>/student/take_exam.php"
                                          data-confirm="Start this exam now? The timer starts immediately and cannot be paused.">
                                        <input type="hidden" name="exam_id" value="<?= (int) $exam['id'] ?>">
                                        <button type="submit" class="btn btn-primary w-100">Start Exam</button>
                                    </form>
                                <?php else: ?>
                                    <button type="button" class="btn btn-outline-secondary w-100" disabled>No questions yet</button>
                                <?php endif; ?>
                            <?php elseif ($exam['attempt_status'] === 'in_progress'): ?>
                                <?php $time_over = seconds_left($exam['started_at'], $exam['duration_minutes']) <= 0; ?>
                                <a class="btn btn-primary w-100" href="<?= BASE_URL ?>/student/take_exam.php?exam_id=<?= (int) $exam['id'] ?>">
                                    <?= $time_over ? 'Time is over - see result' : 'Resume Exam' ?>
                                </a>
                            <?php else: ?>
                                <a class="btn btn-outline-primary w-100" href="<?= BASE_URL ?>/student/result.php?attempt_id=<?= (int) $exam['attempt_id'] ?>">View Result</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-baseline">
    <h2 class="section-title">Recent results</h2>
    <a href="<?= BASE_URL ?>/student/history.php">See all results</a>
</div>
<div class="card">
    <?php if (empty($results)): ?>
        <div class="card-body text-muted">You have not completed any exam yet.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr><th>Examination</th><th>Score</th><th>Percentage</th><th>Submitted</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $row): ?>
                        <tr>
                            <td><?= e($row['title']) ?></td>
                            <td><?= (int) $row['score'] ?> / <?= (int) $row['total_questions'] ?></td>
                            <td><?= percentage($row['score'], $row['total_questions']) ?>%</td>
                            <td><?= e(format_date($row['submitted_at'])) ?></td>
                            <td class="text-end"><a href="<?= BASE_URL ?>/student/result.php?attempt_id=<?= (int) $row['id'] ?>">View</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
