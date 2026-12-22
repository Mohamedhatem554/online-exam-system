<?php
// Add, edit and delete the questions of one examination.
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

// All exams for the selection list
$exams = $pdo->query('SELECT id, title FROM exams ORDER BY title')->fetchAll();

// Which exam are we working on?
$exam_id = (int) ($_GET['exam_id'] ?? $_POST['exam_id'] ?? 0);
$exam    = null;
foreach ($exams as $row) {
    if ((int) $row['id'] === $exam_id) {
        $exam = $row;
    }
}
// No exam chosen yet? Use the first one.
if ($exam === null && $_SERVER['REQUEST_METHOD'] !== 'POST' && count($exams) > 0) {
    $exam    = $exams[0];
    $exam_id = (int) $exam['id'];
}

// An empty form (used for "Add question")
$form = [
    'id' => 0, 'question_text' => '',
    'option_a' => '', 'option_b' => '', 'option_c' => '', 'option_d' => '',
    'correct_option' => '',
];
$errors = [];

// ---------------------------------------------------------------
// POST: delete or save a question
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($exam === null) {
        set_flash('danger', 'Please choose an examination first.');
        redirect('/admin/questions.php');
    }

    $action = post_value('action');

    if ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM questions WHERE id = ? AND exam_id = ?');
        $stmt->execute([(int) ($_POST['question_id'] ?? 0), $exam_id]);
        set_flash('success', 'Question deleted.');
        redirect('/admin/questions.php?exam_id=' . $exam_id);
    }

    if ($action === 'save') {
        $form = [
            'id'             => (int) ($_POST['question_id'] ?? 0),
            'question_text'  => post_value('question_text'),
            'option_a'       => post_value('option_a'),
            'option_b'       => post_value('option_b'),
            'option_c'       => post_value('option_c'),
            'option_d'       => post_value('option_d'),
            'correct_option' => post_value('correct_option'),
        ];

        // Validate
        if ($form['question_text'] === '') {
            $errors[] = 'The question text is required.';
        }
        foreach (['a', 'b', 'c', 'd'] as $letter) {
            $value = $form['option_' . $letter];
            if ($value === '' || mb_strlen($value) > 255) {
                $errors[] = 'Option ' . strtoupper($letter) . ' is required (maximum 255 characters).';
            }
        }
        if (!in_array($form['correct_option'], ['A', 'B', 'C', 'D'], true)) {
            $errors[] = 'Please choose the correct answer.';
        }

        if (empty($errors)) {
            if ($form['id'] > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE questions
                     SET question_text = ?, option_a = ?, option_b = ?, option_c = ?, option_d = ?, correct_option = ?
                     WHERE id = ? AND exam_id = ?'
                );
                $stmt->execute([
                    $form['question_text'], $form['option_a'], $form['option_b'], $form['option_c'],
                    $form['option_d'], $form['correct_option'], $form['id'], $exam_id,
                ]);
                set_flash('success', 'Question updated.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO questions (exam_id, question_text, option_a, option_b, option_c, option_d, correct_option)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $exam_id, $form['question_text'], $form['option_a'], $form['option_b'],
                    $form['option_c'], $form['option_d'], $form['correct_option'],
                ]);
                set_flash('success', 'Question added.');
            }
            redirect('/admin/questions.php?exam_id=' . $exam_id);
        }
    }
}

// ---------------------------------------------------------------
// GET: "Edit" link was clicked, so fill the form with that question
// ---------------------------------------------------------------
$edit_id = (int) ($_GET['edit'] ?? 0);
if ($edit_id > 0 && $exam !== null && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare('SELECT * FROM questions WHERE id = ? AND exam_id = ?');
    $stmt->execute([$edit_id, $exam_id]);
    $found = $stmt->fetch();
    if ($found) {
        $form = $found;
    }
}

// Questions and attempt count of the selected exam
$questions     = [];
$attempt_count = 0;
if ($exam !== null) {
    $stmt = $pdo->prepare('SELECT * FROM questions WHERE exam_id = ? ORDER BY id');
    $stmt->execute([$exam_id]);
    $questions = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM attempts WHERE exam_id = ?');
    $stmt->execute([$exam_id]);
    $attempt_count = (int) $stmt->fetchColumn();
}

$page_title  = 'Manage Questions';
$active_page = 'questions';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title mb-4">Manage questions</h1>

<?php if (empty($exams)): ?>
    <div class="alert alert-info">
        There are no examinations yet. <a href="<?= BASE_URL ?>/admin/exam_form.php">Create an examination</a> first, then add its questions here.
    </div>
<?php else: ?>
    <!-- Choose the examination -->
    <form method="get" action="<?= BASE_URL ?>/admin/questions.php" class="card mb-4">
        <div class="card-body row g-2 align-items-end">
            <div class="col-md-8">
                <label for="exam_id" class="form-label mb-1">Examination</label>
                <select class="form-select" id="exam_id" name="exam_id">
                    <?php foreach ($exams as $row): ?>
                        <option value="<?= (int) $row['id'] ?>" <?= (int) $row['id'] === $exam_id ? 'selected' : '' ?>><?= e($row['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary w-100">Show questions</button>
            </div>
        </div>
    </form>

    <?php if ($attempt_count > 0): ?>
        <div class="alert alert-warning">
            Students have already taken this examination (<?= $attempt_count ?> attempt<?= $attempt_count === 1 ? '' : 's' ?>).
            Old results keep their saved scores, but changing questions now can make them confusing.
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Question list -->
        <div class="col-lg-7">
            <h2 class="section-title">Questions (<?= count($questions) ?>)</h2>
            <?php if (empty($questions)): ?>
                <div class="card"><div class="card-body text-muted">This examination has no questions yet. Use the form to add the first one.</div></div>
            <?php endif; ?>

            <?php foreach ($questions as $index => $question): ?>
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="question-meta">Question <?= $index + 1 ?></div>
                        <p class="question-text mb-3"><?= e($question['question_text']) ?></p>
                        <ul class="list-unstyled mb-3">
                            <?php foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $letter => $column): ?>
                                <li class="admin-option <?= $question['correct_option'] === $letter ? 'is-correct' : '' ?>">
                                    <strong><?= $letter ?>.</strong> <?= e($question[$column]) ?>
                                    <?php if ($question['correct_option'] === $letter): ?>
                                        <span class="badge text-bg-success ms-1">Correct</span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="d-flex gap-1">
                            <a class="btn btn-outline-secondary btn-sm" href="<?= BASE_URL ?>/admin/questions.php?exam_id=<?= $exam_id ?>&amp;edit=<?= (int) $question['id'] ?>">Edit</a>
                            <form method="post" action="<?= BASE_URL ?>/admin/questions.php" data-confirm="Delete this question?">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="exam_id" value="<?= $exam_id ?>">
                                <input type="hidden" name="question_id" value="<?= (int) $question['id'] ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Add / edit form -->
        <div class="col-lg-5">
            <div class="card form-sticky">
                <div class="card-body">
                    <h2 class="section-title"><?= $form['id'] > 0 ? 'Edit question' : 'Add question' ?></h2>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= e($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= BASE_URL ?>/admin/questions.php">
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="exam_id" value="<?= $exam_id ?>">
                        <input type="hidden" name="question_id" value="<?= (int) $form['id'] ?>">

                        <div class="mb-3">
                            <label for="question_text" class="form-label">Question</label>
                            <textarea class="form-control" id="question_text" name="question_text" rows="3" required><?= e($form['question_text']) ?></textarea>
                        </div>

                        <?php foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $letter => $column): ?>
                            <div class="input-group mb-2">
                                <span class="input-group-text"><?= $letter ?></span>
                                <input type="text" class="form-control" name="<?= $column ?>" maxlength="255"
                                       placeholder="Option <?= $letter ?>" value="<?= e($form[$column]) ?>" required>
                            </div>
                        <?php endforeach; ?>

                        <div class="mb-4 mt-3">
                            <label for="correct_option" class="form-label">Correct answer</label>
                            <select class="form-select" id="correct_option" name="correct_option" required>
                                <option value="">Choose...</option>
                                <?php foreach (['A', 'B', 'C', 'D'] as $letter): ?>
                                    <option value="<?= $letter ?>" <?= $form['correct_option'] === $letter ? 'selected' : '' ?>>Option <?= $letter ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary"><?= $form['id'] > 0 ? 'Save changes' : 'Add question' ?></button>
                        <?php if ($form['id'] > 0): ?>
                            <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/admin/questions.php?exam_id=<?= $exam_id ?>">Cancel</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
