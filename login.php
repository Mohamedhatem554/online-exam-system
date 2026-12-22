<?php
require_once __DIR__ . '/includes/auth.php';

// Already logged in? Go to the right dashboard.
if (is_logged_in()) {
    redirect(dashboard_path());
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = post_value('email');
    $password = post_value('password', false);

    if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {
        // Find the user by email (prepared statement)
        $stmt = $pdo->prepare('SELECT id, name, password, role FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Check the password against the stored hash
        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);               // new session id after login
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];
            redirect(dashboard_path());                // admin or student dashboard
        } else {
            $error = 'Incorrect email or password.';
        }
    }
}

$page_title = 'Login';
$no_navbar  = true;
require __DIR__ . '/includes/header.php';
?>
<div class="row g-0 min-vh-100">
    <div class="col-lg-5 auth-side d-none d-lg-flex">
        <div>
            <div class="auth-brand">Online Exam System</div>
            <h1>Take your exams online.</h1>
            <p>Answer within the time limit and see your score as soon as you submit.</p>
            <p class="mb-0">Administrators manage exams, questions and results with the same login page.</p>
        </div>
    </div>
    <div class="col-lg-7 d-flex align-items-center justify-content-center p-4">
        <div class="auth-form-wrap">
            <div class="auth-brand-mobile d-lg-none mb-4">Online Exam System</div>
            <h2 class="mb-1">Log in</h2>
            <p class="text-muted mb-4">Enter your email and password.</p>

            <?php show_flash(); ?>
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" action="<?= BASE_URL ?>/login.php">
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" required autofocus>
                </div>
                <div class="mb-4">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Log in</button>
            </form>

            <p class="mt-4 mb-0 text-muted">New student? <a href="<?= BASE_URL ?>/register.php">Create an account</a></p>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
