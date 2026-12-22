<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
close_expired_attempts($pdo);   // tidy up attempts whose time ran out

// Four simple counters for the cards
$total_students = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$total_exams    = (int) $pdo->query('SELECT COUNT(*) FROM exams')->fetchColumn();
$total_questions = (int) $pdo->query('SELECT COUNT(*) FROM questions')->fetchColumn();
$total_attempts = (int) $pdo->query('SELECT COUNT(*) FROM attempts')->fetchColumn();

// Latest 5 attempts
$recent = $pdo->query(
    "SELECT a.id, a.score, a.total_questions, a.status, a.started_at, u.name AS student_name, e.title
     FROM attempts a
     JOIN users u ON u.id = a.student_id
     JOIN exams e ON e.id = a.exam_id
     ORDER BY a.started_at DESC
     LIMIT 5"
)->fetchAll();

$page_title  = 'Admin Dashboard';
$active_page = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="page-title mb-1">Admin dashboard</h1>
        <p class="text-muted mb-0">Welcome, <?= e($_SESSION['user_name']) ?>.</p>
    </div>
    <a href="<?= BASE_URL ?>/admin/exam_form.php" class="btn btn-primary">Create examination</a>
</div>

<div class="row g-3 mb-5">
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card"><div class="card-body">
            <div class="stat-number"><?= $total_students ?></div>
            <div class="text-muted">Registered students</div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card"><div class="card-body">
            <div class="stat-number"><?= $total_exams ?></div>
            <div class="text-muted">Examinations</div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card"><div class="card-body">
            <div class="stat-number"><?= $total_questions ?></div>
            <div class="text-muted">Questions</div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card"><div class="card-body">
            <div class="stat-number"><?= $total_attempts ?></div>
            <div class="text-muted">Examination attempts</div>
        </div></div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-baseline">
    <h2 class="section-title">Latest attempts</h2>
    <a href="<?= BASE_URL ?>/admin/results.php">See all results</a>
</div>
<div class="card">
    <?php if (empty($recent)): ?>
        <div class="card-body text-muted">No student has taken an exam yet.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr><th>Student</th><th>Examination</th><th>Score</th><th>Status</th><th>Started</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($recent as $row): ?>
                        <tr>
                            <td><?= e($row['student_name']) ?></td>
                            <td><?= e($row['title']) ?></td>
                            <td><?= $row['status'] === 'in_progress' ? '-' : (int) $row['score'] . ' / ' . (int) $row['total_questions'] ?></td>
                            <td><?= status_badge($row['status']) ?></td>
                            <td><?= e(format_date($row['started_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
