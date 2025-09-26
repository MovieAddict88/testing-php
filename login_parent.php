<?php
$page_title = 'Parent Login';
require_once 'includes/db.php';
require_once 'includes/functions.php';

secure_session_start();

// If already logged in, redirect to dashboard
if (is_logged_in('parent')) {
    redirect('/dashboard_parent.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'])) {
        $errors[] = 'CSRF token validation failed. Please try again.';
    } else {
        $child_student_id = sanitize_input($_POST['child_student_id']);
        $password = $_POST['password'];

        if (empty($child_student_id) || empty($password)) {
            $errors[] = 'Both fields are required.';
        } else {
            $stmt = $pdo->prepare("SELECT id, full_name, password_hash, child_student_id FROM parents WHERE child_student_id = :child_id");
            $stmt->execute([':child_id' => $child_student_id]);
            $parent = $stmt->fetch();

            if ($parent && password_verify($password, $parent['password_hash'])) {
                // Password is correct, start the session
                session_regenerate_id(true);
                $_SESSION['parent_id'] = $parent['id'];
                $_SESSION['parent_name'] = $parent['full_name'];
                $_SESSION['child_student_id'] = $parent['child_student_id'];
                redirect('/dashboard_parent.php');
            } else {
                $errors[] = 'Invalid login credentials. Please check the Student ID and password.';
            }
        }
    }
}
?>

<?php require_once 'includes/header.php'; ?>

<div class="form-container">
    <h2 class="text-center mb-4">Parent Login</h2>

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

    <form action="login_parent.php" method="post">
        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">

        <div class="mb-3">
            <label for="child_student_id" class="form-label">Child's Student ID</label>
            <input type="text" class="form-control" id="child_student_id" name="child_student_id" required>
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input type="password" class="form-control" id="password" name="password" required>
        </div>

        <div class="d-grid">
            <button type="submit" class="btn btn-primary">Login</button>
        </div>

        <p class="text-center mt-3">
            Don't have an account? <a href="register_parent.php">Register here</a>.
        </p>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>