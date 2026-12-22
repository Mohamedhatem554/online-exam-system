<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
close_expired_attempts($pdo);   // tidy up attempts whose time ran out

$exams       = $pdo->query('SELECT id, title FROM exams ORDER BY title')->fetchAll();
$exam_filter = (int) ($_GET['exam_id'] ?? 0);

// All attempts, optionally for one exam only
$sql = "SELECT a.id, a.score, a.total_questions, a.status, a.started_at, a.submitted_at,
               u.name AS student_name, u.email, e.title
        FROM attempts a
        JOIN users u ON u.id = a.student_id
        JOIN exams e ON e.id = a.exam_id";
$params = [];
if ($exam_filter > 0) {
    $sql .= ' WHERE a.exam_id = ?';
    $params[] = $exam_filter;
}
$sql .= ' ORDER BY a.started_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$attempts = $stmt->fetchAll();

// Average percentage of the finished attempts
$finished = 0;
$percent_sum = 0;
foreach ($attempts as $row) {
    if ($row['status'] !== 'in_progress') {
        $finished++;
        $percent_sum += percentage($row['score'], $row['total_questions']);
    }
}
$average = $finished > 0 ? round($percent_sum / $finished, 1) : 0;

$page_title  = 'Student Results';
$active_page = 'results';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title mb-4">Student results</h1>

<form method="get" action="<?= BASE_URL ?>/admin/results.php" class="card mb-4">
    <div class="card-body row g-2 align-items-end">
        <div class="col-md-6">
            <label for="exam_id" class="form-label mb-1">Filter by examination</label>
            <select class="form-select" id="exam_id" name="exam_id">
                <option value="0">All examinations</option>
                <?php foreach ($exams as $row): ?>
                    <option value="<?= (int) $row['id'] ?>" <?= (int) $row['id'] === $exam_filter ? 'selected' : '' ?>><?= e($row['title']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-primary w-100">Apply filter</button>
        </div>
        <div class="col-md-3 text-md-end text-muted small">
            <?= e(plural(count($attempts), 'attempt')) ?><?php if ($finished > 0): ?>, average <?= $average ?>%<?php endif; ?>
        </div>
    </div>
</form>

<div class="card">
    <?php if (empty($attempts)): ?>
        <div class="card-body text-muted">No attempts found.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr><th>Student</th><th>Examination</th><th>Score</th><th>Percentage</th><th>Status</th><th>Submitted</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($attempts as $row): ?>
                        <?php $in_progress = ($row['status'] === 'in_progress'); ?>
                        <tr>
                            <td>
                                <?= e($row['student_name']) ?>
                                <div class="text-muted small"><?= e($row['email']) ?></div>
                            </td>
                            <td><?= e($row['title']) ?></td>
                            <td><?= $in_progress ? '-' : (int) $row['score'] . ' / ' . (int) $row['total_questions'] ?></td>
                            <td><?= $in_progress ? '-' : percentage($row['score'], $row['total_questions']) . '%' ?></td>
                            <td><?= status_badge($row['status']) ?></td>
                            <td><?= e(format_date($row['submitted_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
