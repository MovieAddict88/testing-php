<?php
$page_title = 'Manage Subjects';
require_once 'includes/functions.php';

secure_session_start();
require_login('teacher');
require_once 'includes/db.php';

$teacher_id = $_SESSION['teacher_id'];
$errors = [];
$success_message = '';

// Handle Add Subject form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_subject'])) {
    if (!validate_csrf_token($_POST['csrf_token'])) {
        $errors[] = 'CSRF token validation failed.';
    } else {
        $subject_name = sanitize_input($_POST['subject_name']);

        if (empty($subject_name)) {
            $errors[] = 'Subject name cannot be empty.';
        }

        if (empty($errors)) {
            // Check if subject already exists (case-insensitive check)
            $stmt = $pdo->prepare("SELECT id FROM subjects WHERE LOWER(subject_name) = LOWER(?)");
            $stmt->execute([$subject_name]);
            if ($stmt->fetch()) {
                $errors[] = "The subject '{$subject_name}' already exists.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO subjects (subject_name, created_by_teacher_id) VALUES (?, ?)");
                if ($stmt->execute([$subject_name, $teacher_id])) {
                    $success_message = "Subject '{$subject_name}' was added successfully.";
                } else {
                    $errors[] = 'Failed to add the new subject.';
                }
            }
        }
    }
}

// Fetch all subjects with the creator's name
$stmt_subjects = $pdo->query("
    SELECT s.id, s.subject_name, t.full_name AS created_by
    FROM subjects s
    LEFT JOIN teachers t ON s.created_by_teacher_id = t.id
    ORDER BY s.subject_name
");
$subjects = $stmt_subjects->fetchAll();

?>
<?php require_once 'includes/header.php'; ?>

<header class="navbar navbar-dark sticky-top bg-dark flex-md-nowrap p-0 shadow">
    <a class="navbar-brand col-md-3 col-lg-2 me-0 px-3" href="#">Student Mgmt</a>
    <button class="navbar-toggler position-absolute d-md-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
    </button>
</header>

<div class="container-fluid">
    <div class="row">
        <?php require_once 'templates/sidebar_teacher.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Manage Subjects</h1>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $error): ?><p class="mb-0"><?php echo htmlspecialchars($error); ?></p><?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if ($success_message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>

            <div class="row">
                <!-- Add New Subject Form -->
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            Add New Subject
                        </div>
                        <div class="card-body">
                            <form action="manage_subjects.php" method="post">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <div class="mb-3">
                                    <label for="subject_name" class="form-label">Subject Name</label>
                                    <input type="text" class="form-control" id="subject_name" name="subject_name" required>
                                </div>
                                <button type="submit" name="add_subject" class="btn btn-primary">Add Subject</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Subjects List -->
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            Existing Subjects
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-sm">
                                    <thead>
                                        <tr>
                                            <th>Subject Name</th>
                                            <th>Created By</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($subjects)): ?>
                                            <tr><td colspan="3" class="text-center">No subjects found.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($subjects as $subject): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($subject['subject_name']); ?></td>
                                                <td><?php echo htmlspecialchars($subject['created_by'] ?? 'N/A'); ?></td>
                                                <td>
                                                    <!-- Edit/Delete buttons can be added here -->
                                                    <button class="btn btn-sm btn-outline-secondary" disabled>Edit</button>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>