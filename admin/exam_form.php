<?php
// One page for both "Create examination" and "Edit examination".
// Editing: exam_form.php?id=3     Creating: exam_form.php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

// Default values for a new exam
$exam = ['title' => '', 'description' => '', 'duration_minutes' => 30, 'is_published' => 0];
$question_count = 0;

// Editing: load the exam from the database
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM exams WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        set_flash('danger', 'Examination not found.');
        redirect('/admin/exams.php');
    }
    $exam = $found;

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM questions WHERE exam_id = ?');
    $stmt->execute([$id]);
    $question_count = (int) $stmt->fetchColumn();
}

// An exam can only be published when it already has questions
$can_publish = ($question_count > 0);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = post_value('title');
    $description = post_value('description');
    $duration    = filter_var(post_value('duration_minutes'), FILTER_VALIDATE_INT);
    $published   = ($can_publish && isset($_POST['is_published'])) ? 1 : 0;

    if ($title === '' || mb_strlen($title) > 150) {
        $errors[] = 'Title is required and must be at most 150 characters.';
    }
    if ($duration === false || $duration < 1 || $duration > 600) {
        $errors[] = 'Duration must be a whole number between 1 and 600 minutes.';
    }

    // Keep what the admin typed, so the form is not emptied after an error
    $exam['title']            = $title;
    $exam['description']      = $description;
    $exam['duration_minutes'] = post_value('duration_minutes');
    $exam['is_published']     = $published;

    if (empty($errors)) {
        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE exams SET title = ?, description = ?, duration_minutes = ?, is_published = ? WHERE id = ?');
            $stmt->execute([$title, $description, $duration, $published, $id]);
            set_flash('success', 'Examination updated.');
            redirect('/admin/exams.php');
        } else {
            $stmt = $pdo->prepare('INSERT INTO exams (title, description, duration_minutes, is_published) VALUES (?, ?, ?, 0)');
            $stmt->execute([$title, $description, $duration]);
            set_flash('success', 'Examination created. Now add its questions.');
            redirect('/admin/questions.php?exam_id=' . $pdo->lastInsertId());
        }
    }
}

$page_title  = $id > 0 ? 'Edit Examination' : 'Create Examination';
$active_page = 'exams';
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-lg-7">
        <h1 class="page-title mb-4"><?= $id > 0 ? 'Edit examination' : 'Create examination' ?></h1>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body p-4">
                <form method="post" action="<?= BASE_URL ?>/admin/exam_form.php">
                    <input type="hidden" name="id" value="<?= (int) $id ?>">

                    <div class="mb-3">
                        <label for="title" class="form-label">Title</label>
                        <input type="text" class="form-control" id="title" name="title" maxlength="150" value="<?= e($exam['title']) ?>" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4"><?= e($exam['description']) ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="duration_minutes" class="form-label">Duration (minutes)</label>
                        <input type="number" class="form-control" id="duration_minutes" name="duration_minutes" min="1" max="600" value="<?= e($exam['duration_minutes']) ?>" required>
                    </div>
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" id="is_published" name="is_published" value="1"
                               <?= ($can_publish && $exam['is_published']) ? 'checked' : '' ?> <?= $can_publish ? '' : 'disabled' ?>>
                        <label class="form-check-label" for="is_published">Publish this examination</label>
                        <div class="form-text">
                            <?= $can_publish ? 'Students only see published examinations.' : 'This examination has no questions, so it cannot be published. Add at least one question first.' ?>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">Save examination</button>
                    <a href="<?= BASE_URL ?>/admin/exams.php" class="btn btn-outline-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
