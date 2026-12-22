<?php
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect(dashboard_path());
}

$errors = [];
$name   = '';
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = post_value('name');
    $email    = strtolower(post_value('email'));
    $password = post_value('password', false);
    $confirm  = post_value('confirm_password', false);

    // Validate every field on the server
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errors[] = 'Full name must be between 2 and 100 characters.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 6 || strlen($password) > 72) {
        $errors[] = 'Password must be between 6 and 72 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }

    // Prevent duplicate emails
    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'This email is already registered. Try logging in instead.';
        }
    }

    // Save the new student. The role is written here in the code,
    // it is never read from the form, so nobody can register as admin.
    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'student')");
        $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);

        set_flash('success', 'Your account has been created. You can log in now.');
        redirect('/login.php');
    }
}

$page_title = 'Register';
$no_navbar  = true;
require __DIR__ . '/includes/header.php';
?>
<div class="row g-0 min-vh-100">
    <div class="col-lg-5 auth-side d-none d-lg-flex">
        <div>
            <div class="auth-brand">Online Exam System</div>
            <h1>Create your student account.</h1>
            <p>Once you are registered, every published exam appears on your dashboard.</p>
            <p class="mb-0">Each exam can be attempted once, so prepare before you start.</p>
        </div>
    </div>
    <div class="col-lg-7 d-flex align-items-center justify-content-center p-4">
        <div class="auth-form-wrap">
            <div class="auth-brand-mobile d-lg-none mb-4">Online Exam System</div>
            <h2 class="mb-1">Register</h2>
            <p class="text-muted mb-4">Fill in your details to create a student account.</p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= BASE_URL ?>/register.php">
                <div class="mb-3">
                    <label for="name" class="form-label">Full name</label>
                    <input type="text" class="form-control" id="name" name="name" value="<?= e($name) ?>" maxlength="100" required autofocus>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" maxlength="150" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" minlength="6" required>
                    <div class="form-text">At least 6 characters.</div>
                </div>
                <div class="mb-4">
                    <label for="confirm_password" class="form-label">Confirm password</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="6" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Create account</button>
            </form>

            <p class="mt-4 mb-0 text-muted">Already registered? <a href="<?= BASE_URL ?>/login.php">Log in</a></p>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
