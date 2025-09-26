<?php
$page_title = 'Manage Students';
require_once 'includes/functions.php';

secure_session_start();
require_login('teacher');
require_once 'includes/db.php';

$errors = [];
$success_message = '';

// Handle Add Student form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_student'])) {
    if (!validate_csrf_token($_POST['csrf_token'])) {
        $errors[] = 'CSRF token validation failed.';
    } else {
        $first_name = sanitize_input($_POST['first_name']);
        $last_name = sanitize_input($_POST['last_name']);
        $student_id = sanitize_input($_POST['student_id']);
        $grade_id = filter_input(INPUT_POST, 'grade_id', FILTER_VALIDATE_INT);
        $section_id = filter_input(INPUT_POST, 'section_id', FILTER_VALIDATE_INT);

        if (empty($first_name) || empty($last_name) || empty($student_id) || !$grade_id || !$section_id) {
            $errors[] = 'All fields are required.';
        } else {
            $stmt = $pdo->prepare("SELECT id FROM students WHERE student_id = ?");
            $stmt->execute([$student_id]);
            if ($stmt->fetch()) {
                $errors[] = "A student with ID '{$student_id}' already exists.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO students (first_name, last_name, student_id, grade_id, section_id) VALUES (?, ?, ?, ?, ?)");
                if ($stmt->execute([$first_name, $last_name, $student_id, $grade_id, $section_id])) {
                    $success_message = 'Student added successfully.';
                } else {
                    $errors[] = 'Failed to add the student.';
                }
            }
        }
    }
}

// Pagination and Search
$search_term = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$sql = "SELECT s.id, s.first_name, s.last_name, s.student_id, g.grade_name, se.section_name
        FROM students s
        JOIN grades g ON s.grade_id = g.id
        JOIN sections se ON s.section_id = se.id";
$count_sql = "SELECT COUNT(*) FROM students s";
$params = [];

if ($search_term) {
    $sql .= " WHERE s.first_name LIKE :search OR s.last_name LIKE :search OR s.student_id LIKE :search";
    $count_sql .= " WHERE s.first_name LIKE :search OR s.last_name LIKE :search OR s.student_id LIKE :search";
    $params[':search'] = "%{$search_term}%";
}

$stmt_count = $pdo->prepare($count_sql);
$stmt_count->execute($params);
$total_students = $stmt_count->fetchColumn();
$total_pages = ceil($total_students / $limit);

$sql .= " ORDER BY s.last_name, s.first_name LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
if ($search_term) {
    $stmt->bindValue(':search', "%{$search_term}%");
}
$stmt->execute();
$students = $stmt->fetchAll();

// Fetch grades and sections for the modal
$grades = $pdo->query("SELECT id, grade_name FROM grades ORDER BY id")->fetchAll();
$sections = $pdo->query("SELECT id, grade_id, section_name FROM sections ORDER BY section_name")->fetchAll();
?>
<?php require_once 'includes/header.php'; ?>

<header class="navbar navbar-dark sticky-top bg-dark flex-md-nowrap p-0 shadow">
    <a class="navbar-brand col-md-3 col-lg-2 me-0 px-3" href="#">Student Mgmt</a>
</header>

<div class="container-fluid">
    <div class="row">
        <?php require_once 'templates/sidebar_teacher.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Manage Students</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                        Add New Student
                    </button>
                </div>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger"><?php foreach ($errors as $error) echo "<p class='mb-0'>" . htmlspecialchars($error) . "</p>"; ?></div>
            <?php endif; ?>
            <?php if ($success_message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>

            <!-- Search Form -->
            <form action="manage_students.php" method="get" class="mb-3">
                <div class="input-group">
                    <input type="text" class="form-control" name="search" placeholder="Search by name or ID..." value="<?php echo htmlspecialchars($search_term); ?>">
                    <button class="btn btn-primary" type="submit">Search</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-striped table-sm">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Student ID</th>
                            <th>Grade</th>
                            <th>Section</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($students)): ?>
                            <tr><td colspan="5" class="text-center">No students found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($students as $student): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                <td><?php echo htmlspecialchars($student['grade_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['section_name']); ?></td>
                                <td>
                                    <a href="qr_generate.php?student_id=<?php echo $student['id']; ?>" class="btn btn-sm btn-info">QR</a>
                                    <button class="btn btn-sm btn-outline-secondary" disabled>Edit</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <nav>
                <ul class="pagination justify-content-center">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?php if ($i == $page) echo 'active'; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search_term); ?>"><?php echo $i; ?></a>
                    </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </main>
    </div>
</div>

<!-- Add Student Modal -->
<div class="modal fade" id="addStudentModal" tabindex="-1" aria-labelledby="addStudentModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addStudentModalLabel">Add New Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="manage_students.php" method="post">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <div class="mb-3">
                        <label for="first_name" class="form-label">First Name</label>
                        <input type="text" class="form-control" id="first_name" name="first_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="last_name" class="form-label">Last Name</label>
                        <input type="text" class="form-control" id="last_name" name="last_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="student_id" class="form-label">Student ID</label>
                        <input type="text" class="form-control" id="student_id" name="student_id" required>
                    </div>
                    <div class="mb-3">
                        <label for="grade_id" class="form-label">Grade</label>
                        <select class="form-select" id="grade_id" name="grade_id" required>
                            <option value="">Select Grade</option>
                            <?php foreach ($grades as $grade): ?>
                                <option value="<?php echo $grade['id']; ?>"><?php echo htmlspecialchars($grade['grade_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="section_id" class="form-label">Section</label>
                        <select class="form-select" id="section_id" name="section_id" required>
                            <option value="">Select Section</option>
                            <!-- Sections will be populated by JS based on grade selection -->
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="add_student" class="btn btn-primary">Add Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const sectionsData = <?php echo json_encode($sections); ?>;
    const gradeSelect = document.getElementById('grade_id');
    const sectionSelect = document.getElementById('section_id');

    gradeSelect.addEventListener('change', function() {
        const selectedGradeId = this.value;
        // Clear existing options
        sectionSelect.innerHTML = '<option value="">Select Section</option>';

        if (selectedGradeId) {
            const filteredSections = sectionsData.filter(section => section.grade_id == selectedGradeId);
            filteredSections.forEach(section => {
                const option = document.createElement('option');
                option.value = section.id;
                option.textContent = section.section_name;
                sectionSelect.appendChild(option);
            });
        }
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>