<?php
$page_title = 'Teacher Login';
require_once 'includes/db.php';
require_once 'includes/functions.php';

secure_session_start();

// If already logged in, redirect to dashboard
if (is_logged_in('teacher')) {
    redirect('/dashboard_teacher.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'])) {
        $errors[] = 'CSRF token validation failed. Please try again.';
    } else {
        $login_identifier = sanitize_input($_POST['login_identifier']); // Can be email or teacher_id
        $password = $_POST['password'];

        if (empty($login_identifier) || empty($password)) {
            $errors[] = 'Both fields are required.';
        } else {
            $stmt = $pdo->prepare("SELECT id, full_name, password_hash, photo_path FROM teachers WHERE email = :identifier OR teacher_id = :identifier");
            $stmt->execute([':identifier' => $login_identifier]);
            $teacher = $stmt->fetch();

            if ($teacher && password_verify($password, $teacher['password_hash'])) {
                // Password is correct, start the session
                session_regenerate_id(true); // Prevent session fixation
                $_SESSION['teacher_id'] = $teacher['id'];
                $_SESSION['teacher_name'] = $teacher['full_name'];
                $_SESSION['teacher_photo'] = $teacher['photo_path'];
                redirect('/dashboard_teacher.php');
            } else {
                $errors[] = 'Invalid login credentials.';
            }
        }
    }
}
?>

<?php require_once 'includes/header.php'; ?>

<div class="form-container">
    <h2 class="text-center mb-4">Teacher Login</h2>

    <?php if (isset($_GET['registered']) && $_GET['registered'] === 'success'): ?>
        <div class="alert alert-success">
            Registration successful! You can now log in.
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $error): ?>
                <p class="mb-0"><?php echo htmlspecialchars($error); ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form action="login_teacher.php" method="post">
        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">

        <div class="mb-3">
            <label for="login_identifier" class="form-label">Email or Teacher ID</label>
            <input type="text" class="form-control" id="login_identifier" name="login_identifier" required>
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input type="password" class="form-control" id="password" name="password" required>
        </div>

        <div class="d-grid">
            <button type="submit" class="btn btn-primary">Login</button>
        </div>

        <p class="text-center mt-3">
            Don't have an account? <a href="register_teacher.php">Register here</a>.
        </p>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>