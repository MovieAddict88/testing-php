<?php
$page_title = 'Parent Registration';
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
        $child_student_id = sanitize_input($_POST['child_student_id']);
        $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
        $phone = sanitize_input($_POST['phone']); // Basic sanitization
        $password = $_POST['password'];
        $password_confirm = $_POST['password_confirm'];

        if (empty($full_name)) $errors[] = 'Full name is required.';
        if (empty($child_student_id)) $errors[] = 'Child\'s Student ID is required.';
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'The provided email is not valid.';
        if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters long.';
        if ($password !== $password_confirm) $errors[] = 'Passwords do not match.';

        // 3. Verify Child's Student ID exists and is not already taken by another parent
        if (empty($errors)) {
            // Check if student exists
            $stmt = $pdo->prepare("SELECT id FROM students WHERE student_id = ?");
            $stmt->execute([$child_student_id]);
            $student = $stmt->fetch();

            if (!$student) {
                $errors[] = 'No student found with the provided Student ID.';
            } else {
                // Check if a parent is already registered for this student
                $stmt = $pdo->prepare("SELECT id FROM parents WHERE child_student_id = ?");
                $stmt->execute([$child_student_id]);
                if ($stmt->fetch()) {
                    $errors[] = 'A parent account already exists for this student.';
                }
            }
        }

        // 4. Insert into Database
        if (empty($errors)) {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // Use NULL for empty optional fields
            $email_to_insert = !empty($email) ? $email : null;
            $phone_to_insert = !empty($phone) ? $phone : null;

            $stmt = $pdo->prepare("INSERT INTO parents (full_name, child_student_id, email, phone, password_hash) VALUES (?, ?, ?, ?, ?)");
            try {
                $stmt->execute([$full_name, $child_student_id, $email_to_insert, $phone_to_insert, $password_hash]);
                redirect('/login_parent.php?registered=success');
            } catch (PDOException $e) {
                // Check for duplicate email entry if email is not null
                if ($e->errorInfo[1] == 1062 && $email_to_insert) {
                     $errors[] = "This email address is already registered.";
                } else {
                     $errors[] = "Database error: Could not register the parent account.";
                }
            }
        }
    }
}
?>

<div class="form-container">
    <h2 class="text-center mb-4">Parent Registration</h2>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $error): ?>
                <p class="mb-0"><?php echo htmlspecialchars($error); ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form action="register_parent.php" method="post">
        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">

        <div class="mb-3">
            <label for="full_name" class="form-label">Your Full Name</label>
            <input type="text" class="form-control" id="full_name" name="full_name" required>
        </div>

        <div class="mb-3">
            <label for="child_student_id" class="form-label">Child's Student ID</label>
            <input type="text" class="form-control" id="child_student_id" name="child_student_id" required>
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Email Address (Optional, for notifications)</label>
            <input type="email" class="form-control" id="email" name="email">
        </div>

        <div class="mb-3">
            <label for="phone" class="form-label">Phone Number (Optional, for SMS alerts)</label>
            <input type="tel" class="form-control" id="phone" name="phone">
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input type="password" class="form-control" id="password" name="password" required minlength="8">
        </div>

        <div class="mb-3">
            <label for="password_confirm" class="form-label">Confirm Password</label>
            <input type="password" class="form-control" id="password_confirm" name="password_confirm" required>
        </div>

        <div class="d-grid">
            <button type="submit" class="btn btn-primary">Register</button>
        </div>

        <p class="text-center mt-3">
            Already have an account? <a href="login_parent.php">Login here</a>.
        </p>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>