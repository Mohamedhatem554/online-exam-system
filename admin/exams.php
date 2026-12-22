<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

// ---------------------------------------------------------------
// Actions sent by the buttons in the table (all use POST forms)
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = post_value('action');
    $exam_id = (int) ($_POST['id'] ?? 0);

    if ($action === 'toggle') {
        // Publish or unpublish
        $stmt = $pdo->prepare(
            'SELECT is_published, (SELECT COUNT(*) FROM questions WHERE exam_id = exams.id) AS question_count
             FROM exams WHERE id = ?'
        );
        $stmt->execute([$exam_id]);
        $exam = $stmt->fetch();

        if (!$exam) {
            set_flash('danger', 'Examination not found.');
        } elseif ($exam['is_published'] == 0 && $exam['question_count'] == 0) {
            set_flash('warning', 'Add at least one question before publishing this examination.');
        } else {
            $new_value = $exam['is_published'] ? 0 : 1;
            $stmt = $pdo->prepare('UPDATE exams SET is_published = ? WHERE id = ?');
            $stmt->execute([$new_value, $exam_id]);
            set_flash('success', $new_value ? 'Examination published.' : 'Examination unpublished.');
        }
    } elseif ($action === 'delete') {
        // The foreign keys also delete the exam's questions, attempts and answers
        $stmt = $pdo->prepare('DELETE FROM exams WHERE id = ?');
        $stmt->execute([$exam_id]);
        set_flash('success', 'Examination deleted.');
    }

    redirect('/admin/exams.php');   // avoid re-sending the form when refreshing
}

// List every exam with its number of questions and attempts
$exams = $pdo->query(
    'SELECT e.*,
            (SELECT COUNT(*) FROM questions q WHERE q.exam_id = e.id) AS question_count,
            (SELECT COUNT(*) FROM attempts a WHERE a.exam_id = e.id) AS attempt_count
     FROM exams e
     ORDER BY e.created_at DESC, e.id DESC'
)->fetchAll();

$page_title  = 'Manage Examinations';
$active_page = 'exams';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h1 class="page-title mb-0">Manage examinations</h1>
    <a href="<?= BASE_URL ?>/admin/exam_form.php" class="btn btn-primary">Create examination</a>
</div>

<div class="card">
    <?php if (empty($exams)): ?>
        <div class="card-body text-muted">No examinations yet. Click "Create examination" to add the first one.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr><th>Title</th><th>Questions</th><th>Duration</th><th>Status</th><th>Attempts</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($exams as $exam): ?>
                        <tr>
                            <td>
                                <strong><?= e($exam['title']) ?></strong>
                                <div class="text-muted small line-clamp-1"><?= e($exam['description']) ?></div>
                            </td>
                            <td><?= (int) $exam['question_count'] ?></td>
                            <td><?= (int) $exam['duration_minutes'] ?> min</td>
                            <td>
                                <?php if ($exam['is_published']): ?>
                                    <span class="badge text-bg-success">Published</span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary">Draft</span>
                                <?php endif; ?>
                            </td>
                            <td><?= (int) $exam['attempt_count'] ?></td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <a class="btn btn-outline-primary btn-sm" href="<?= BASE_URL ?>/admin/questions.php?exam_id=<?= (int) $exam['id'] ?>">Questions</a>
                                    <a class="btn btn-outline-secondary btn-sm" href="<?= BASE_URL ?>/admin/exam_form.php?id=<?= (int) $exam['id'] ?>">Edit</a>

                                    <form method="post" action="<?= BASE_URL ?>/admin/exams.php">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?= (int) $exam['id'] ?>">
                                        <button type="submit" class="btn btn-outline-secondary btn-sm">
                                            <?= $exam['is_published'] ? 'Unpublish' : 'Publish' ?>
                                        </button>
                                    </form>

                                    <form method="post" action="<?= BASE_URL ?>/admin/exams.php"
                                          data-confirm="<?= e('Delete "' . $exam['title'] . '"? Its questions and all student attempts will be deleted too. This cannot be undone.') ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $exam['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
