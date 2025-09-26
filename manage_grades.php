<?php
$page_title = 'Manage Grades & Sections';
require_once 'includes/functions.php';

secure_session_start();
require_login('teacher');
require_once 'includes/db.php';

$teacher_id = $_SESSION['teacher_id'];
$errors = [];
$success_message = '';

// Handle Add Section form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_section'])) {
    if (!validate_csrf_token($_POST['csrf_token'])) {
        $errors[] = 'CSRF token validation failed.';
    } else {
        $grade_id = filter_input(INPUT_POST, 'grade_id', FILTER_VALIDATE_INT);
        $section_name = sanitize_input($_POST['section_name']);

        if (empty($section_name)) {
            $errors[] = 'Section name cannot be empty.';
        }
        if (!$grade_id) {
            $errors[] = 'Invalid grade selected.';
        }

        if (empty($errors)) {
            // Check if section already exists for this grade
            $stmt = $pdo->prepare("SELECT id FROM sections WHERE grade_id = ? AND section_name = ?");
            $stmt->execute([$grade_id, $section_name]);
            if ($stmt->fetch()) {
                $errors[] = "Section '{$section_name}' already exists for this grade.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO sections (grade_id, section_name) VALUES (?, ?)");
                if ($stmt->execute([$grade_id, $section_name])) {
                    $success_message = "Section '{$section_name}' was added successfully.";
                } else {
                    $errors[] = 'Failed to add the new section.';
                }
            }
        }
    }
}

// Fetch all grades and their sections
$stmt_grades = $pdo->query("SELECT id, grade_name FROM grades ORDER BY id");
$grades = $stmt_grades->fetchAll();

$stmt_sections = $pdo->query("SELECT id, grade_id, section_name FROM sections ORDER BY section_name");
$sections_by_grade = [];
foreach ($stmt_sections->fetchAll() as $section) {
    $sections_by_grade[$section['grade_id']][] = $section;
}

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
                <h1 class="h2">Manage Grades & Sections</h1>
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
                <?php foreach ($grades as $grade): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><?php echo htmlspecialchars($grade['grade_name']); ?></h5>
                        </div>
                        <div class="card-body">
                            <h6>Sections:</h6>
                            <?php if (isset($sections_by_grade[$grade['id']]) && !empty($sections_by_grade[$grade['id']])): ?>
                                <ul class="list-group list-group-flush">
                                <?php foreach ($sections_by_grade[$grade['id']] as $section): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <?php echo htmlspecialchars($section['section_name']); ?>
                                        <!-- Add edit/delete buttons here in the future -->
                                    </li>
                                <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p class="text-muted">No sections defined yet.</p>
                            <?php endif; ?>

                            <hr>
                            <h6>Add New Section</h6>
                            <form action="manage_grades.php" method="post" class="row g-2 align-items-center">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <input type="hidden" name="grade_id" value="<?php echo $grade['id']; ?>">
                                <div class="col-auto flex-grow-1">
                                    <input type="text" class="form-control form-control-sm" name="section_name" placeholder="e.g., Section A" required>
                                </div>
                                <div class="col-auto">
                                    <button type="submit" name="add_section" class="btn btn-primary btn-sm">Add</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

        </main>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>