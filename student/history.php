<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('student');
close_expired_attempts($pdo);   // tidy up attempts whose time ran out

// All finished attempts of this student, newest first
$stmt = $pdo->prepare(
    "SELECT a.id, a.score, a.total_questions, a.status, a.submitted_at, e.title
     FROM attempts a
     JOIN exams e ON e.id = a.exam_id
     WHERE a.student_id = ? AND a.status <> 'in_progress'
     ORDER BY a.submitted_at DESC"
);
$stmt->execute([$_SESSION['user_id']]);
$results = $stmt->fetchAll();

$page_title  = 'My Results';
$active_page = 'history';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title mb-4">My Results</h1>

<div class="card">
    <?php if (empty($results)): ?>
        <div class="card-body text-muted">
            You have no results yet. <a href="<?= BASE_URL ?>/student/dashboard.php">Go to the dashboard</a> to start an exam.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr><th>Examination</th><th>Score</th><th>Percentage</th><th>Status</th><th>Submitted</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $row): ?>
                        <tr>
                            <td><?= e($row['title']) ?></td>
                            <td><?= (int) $row['score'] ?> / <?= (int) $row['total_questions'] ?></td>
                            <td><?= percentage($row['score'], $row['total_questions']) ?>%</td>
                            <td><?= status_badge($row['status']) ?></td>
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
