<?php
$page_title = 'Parent Dashboard';
require_once 'includes/functions.php';

secure_session_start();
require_login('parent');

require_once 'includes/db.php';
require_once 'includes/header.php';

$parent_id = $_SESSION['parent_id'];
$child_student_id = $_SESSION['child_student_id'];

// 1. Fetch comprehensive student details
$stmt_student = $pdo->prepare("
    SELECT s.id, s.first_name, s.last_name, g.grade_name, se.section_name
    FROM students s
    JOIN grades g ON s.grade_id = g.id
    JOIN sections se ON s.section_id = se.id
    WHERE s.student_id = ?
");
$stmt_student->execute([$child_student_id]);
$student = $stmt_student->fetch();
$student_db_id = $student ? $student['id'] : null;

// 2. Fetch attendance logs for the student
$attendance_logs = [];
if ($student_db_id) {
    $stmt_attendance = $pdo->prepare("
        SELECT al.timestamp, sub.subject_name, t.full_name as teacher_name
        FROM attendance_logs al
        JOIN subjects sub ON al.subject_id = sub.id
        JOIN teachers t ON al.teacher_id = t.id
        WHERE al.student_id = ?
        ORDER BY al.timestamp DESC
        LIMIT 20
    ");
    $stmt_attendance->execute([$student_db_id]);
    $attendance_logs = $stmt_attendance->fetchAll();
}

// 3. Fetch notifications for the parent
$stmt_notifications = $pdo->prepare("
    SELECT message, created_at, status
    FROM notifications
    WHERE parent_id = ?
    ORDER BY created_at DESC
    LIMIT 20
");
$stmt_notifications->execute([$parent_id]);
$notifications = $stmt_notifications->fetchAll();

// Optional: Mark notifications as read after fetching them
$pdo->prepare("UPDATE notifications SET status = 'read' WHERE parent_id = ? AND status = 'unread'")->execute([$parent_id]);

?>

<div class="container mt-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Parent Dashboard</h1>
        <a href="/logout.php" class="btn btn-outline-secondary">Logout</a>
    </div>

    <h2 class="mb-4">Welcome, <?php echo htmlspecialchars($_SESSION['parent_name']); ?>!</h2>

    <div class="row">
        <!-- Child's Info -->
        <div class="col-lg-4 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="mb-0">Your Child's Information</h5>
                </div>
                <div class="card-body">
                    <?php if ($student): ?>
                        <p><strong>Name:</strong> <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></p>
                        <p><strong>Student ID:</strong> <?php echo htmlspecialchars($child_student_id); ?></p>
                        <p><strong>Grade:</strong> <?php echo htmlspecialchars($student['grade_name']); ?></p>
                        <p><strong>Section:</strong> <?php echo htmlspecialchars($student['section_name']); ?></p>
                    <?php else: ?>
                        <p class="text-danger">Could not retrieve student details.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Notifications -->
        <div class="col-lg-8 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="mb-0">Notifications</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($notifications)): ?>
                        <p class="text-muted">No new notifications.</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($notifications as $notification): ?>
                                <li class="list-group-item">
                                    <?php echo htmlspecialchars($notification['message']); ?>
                                    <small class="text-muted d-block"><?php echo date('M d, Y h:i A', strtotime($notification['created_at'])); ?></small>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Attendance Logs -->
    <div class="card">
        <div class="card-header">
           <h5 class="mb-0">Recent Attendance Logs</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Subject</th>
                            <th>Marked by Teacher</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($attendance_logs)): ?>
                            <tr><td colspan="3" class="text-center">No attendance records found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($attendance_logs as $log): ?>
                                <tr>
                                    <td><?php echo date('M d, Y h:i A', strtotime($log['timestamp'])); ?></td>
                                    <td><?php echo htmlspecialchars($log['subject_name']); ?></td>
                                    <td><?php echo htmlspecialchars($log['teacher_name']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>