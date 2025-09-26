<?php
$page_title = 'Teacher Registration';
require_once 'includes/header.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

secure_session_start();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. CSRF Validation
    if (!validate_csrf_token($_POST['csrf_token'])) {
        $errors[] = 'CSRF token validation failed. Please try again.';
    } else {
        // 2. Sanitize and Validate Inputs
        $full_name = sanitize_input($_POST['full_name']);
        $teacher_id = sanitize_input($_POST['teacher_id']);
        $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'];
        $password_confirm = $_POST['password_confirm'];

        if (empty($full_name)) $errors[] = 'Full name is required.';
        if (empty($teacher_id)) $errors[] = 'Teacher ID is required.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
        if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters long.';
        if ($password !== $password_confirm) $errors[] = 'Passwords do not match.';

        // 3. File Upload Handling
        $photo_path = null;
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == UPLOAD_ERR_OK) {
            $photo = $_FILES['photo'];
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            if (in_array($photo['type'], $allowed_types) && $photo['size'] <= 200 * 1024) { // 200KB max
                $upload_dir = 'uploads/photos/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
                $photo_filename = uniqid('teacher_', true) . '.' . pathinfo($photo['name'], PATHINFO_EXTENSION);
                $photo_path = $upload_dir . $photo_filename;
                if (!move_uploaded_file($photo['tmp_name'], $photo_path)) {
                    $errors[] = 'Failed to upload photo.';
                    $photo_path = null;
                }
            } else {
                $errors[] = 'Invalid file type or size (Max 200KB for JPG, PNG, GIF).';
            }
        }

        // 4. Check if teacher_id or email already exists
        if (empty($errors)) {
            $stmt = $pdo->prepare("SELECT id FROM teachers WHERE teacher_id = ? OR email = ?");
            $stmt->execute([$teacher_id, $email]);
            if ($stmt->fetch()) {
                $errors[] = 'A teacher with this ID or email already exists.';
            }
        }

        // 5. Insert into Database
        if (empty($errors)) {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO teachers (full_name, teacher_id, email, password_hash, photo_path) VALUES (?, ?, ?, ?, ?)");
            try {
                $stmt->execute([$full_name, $teacher_id, $email, $password_hash, $photo_path]);
                // Redirect to login page on success
                redirect('/login_teacher.php?registered=success');
            } catch (PDOException $e) {
                $errors[] = "Database error: Could not register the teacher. " . $e->getMessage();
            }
        }
    }
}
?>

<div class="form-container">
    <h2 class="text-center mb-4">Teacher Registration</h2>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $error): ?>
                <p class="mb-0"><?php echo htmlspecialchars($error); ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form action="register_teacher.php" method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">

        <div class="mb-3">
            <label for="full_name" class="form-label">Full Name</label>
            <input type="text" class="form-control" id="full_name" name="full_name" required>
        </div>

        <div class="mb-3">
            <label for="teacher_id" class="form-label">Teacher ID</label>
            <input type="text" class="form-control" id="teacher_id" name="teacher_id" required>
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Email Address</label>
            <input type="email" class="form-control" id="email" name="email" required>
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input type="password" class="form-control" id="password" name="password" required minlength="8">
        </div>

        <div class="mb-3">
            <label for="password_confirm" class="form-label">Confirm Password</label>
            <input type="password" class="form-control" id="password_confirm" name="password_confirm" required>
        </div>

        <div class="mb-3">
            <label for="photo" class="form-label">Profile Photo (Optional, max 200KB)</label>
            <input class="form-control" type="file" id="photo" name="photo">
        </div>

        <div class="d-grid">
            <button type="submit" class="btn btn-primary">Register</button>
        </div>

        <p class="text-center mt-3">
            Already have an account? <a href="login_teacher.php">Login here</a>.
        </p>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>