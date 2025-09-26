<?php
$page_title = 'Teacher Dashboard';
require_once 'includes/functions.php';

secure_session_start();
require_login('teacher');

// The main header is now part of the teacher-specific header template
// require_once 'includes/header.php'; // This is still needed for the opening HTML tags
?>
<?php require_once 'includes/header.php'; ?>

<header class="navbar navbar-dark sticky-top bg-dark flex-md-nowrap p-0 shadow">
    <a class="navbar-brand col-md-3 col-lg-2 me-0 px-3" href="#">Student Mgmt</a>
    <button class="navbar-toggler position-absolute d-md-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
    </button>
    <div class="navbar-nav">
        <div class="nav-item text-nowrap d-flex align-items-center">
            <span class="text-white px-3">
                <?php echo htmlspecialchars($_SESSION['teacher_name']); ?>
            </span>
            <?php if (isset($_SESSION['teacher_photo']) && !empty($_SESSION['teacher_photo'])): ?>
                <img src="/<?php echo htmlspecialchars($_SESSION['teacher_photo']); ?>" alt="Teacher Photo" style="width: 40px; height: 40px; border-radius: 50%; margin-right: 15px;">
            <?php endif; ?>
            <a class="nav-link px-3" href="logout.php">Sign out</a>
        </div>
    </div>
</header>


<div class="container-fluid">
    <div class="row">
        <?php require_once 'templates/sidebar_teacher.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Dashboard</h1>
            </div>

            <h2>Welcome, <?php echo htmlspecialchars($_SESSION['teacher_name']); ?>!</h2>
            <p>This is your central hub for managing your classes, students, and attendance. Use the navigation on the left to get started.</p>

            <div class="row mt-4">
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Total Students</h5>
                            <p class="card-text">0</p>
                            <a href="/manage_students.php" class="btn btn-primary">Manage Students</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Classes Taught</h5>
                            <p class="card-text">0</p>
                            <a href="/manage_grades.php" class="btn btn-primary">Manage Grades</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Subjects</h5>
                            <p class="card-text">0</p>
                             <a href="/manage_subjects.php" class="btn btn-primary">Manage Subjects</a>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>