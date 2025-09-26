<?php
// api/scan_qr.php
header('Content-Type: application/json');

require_once '../includes/db.php';
require_once '../includes/functions.php';

secure_session_start();

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// 1. Authenticate the request (ensure a teacher is logged in)
if (!is_logged_in('teacher')) {
    $response['message'] = 'Authentication required.';
    echo json_encode($response);
    exit;
}

// 2. Get the scanned data from the POST request
$data = json_decode(file_get_contents('php://input'), true);
$scanned_student_id = isset($data['student_id']) ? sanitize_input($data['student_id']) : null;
// In a real scenario, we might also get subject_id from the frontend
$subject_id_placeholder = 1; // Placeholder for now

if (!$scanned_student_id) {
    $response['message'] = 'No student ID was scanned.';
    echo json_encode($response);
    exit;
}

try {
    // 3. Find the student in the database
    $stmt = $pdo->prepare("SELECT id, grade_id, section_id FROM students WHERE student_id = ?");
    $stmt->execute([$scanned_student_id]);
    $student = $stmt->fetch();

    if (!$student) {
        $response['message'] = "Student with ID '{$scanned_student_id}' not found.";
        echo json_encode($response);
        exit;
    }

    // 4. Log the attendance
    $teacher_id = $_SESSION['teacher_id'];
    $student_db_id = $student['id'];
    $grade_id = $student['grade_id'];
    $section_id = $student['section_id'];

    $stmt = $pdo->prepare(
        "INSERT INTO attendance_logs (student_id, grade_id, section_id, subject_id, teacher_id, timestamp)
         VALUES (?, ?, ?, ?, ?, NOW())"
    );

    if ($stmt->execute([$student_db_id, $grade_id, $section_id, $subject_id_placeholder, $teacher_id])) {
        $response['success'] = true;
        $response['message'] = "Attendance for student ID '{$scanned_student_id}' logged successfully.";

        // --- Start Notification Logic ---
        // Find the parent associated with this student
        $stmt_parent = $pdo->prepare("SELECT id FROM parents WHERE child_student_id = ?");
        $stmt_parent->execute([$scanned_student_id]);
        $parent = $stmt_parent->fetch();

        if ($parent) {
            $parent_id = $parent['id'];
            $notification_type = 'ATTENDANCE';
            $notification_message = "Your child ({$scanned_student_id}) was marked present.";

            $stmt_notify = $pdo->prepare(
                "INSERT INTO notifications (parent_id, student_id, type, message, status) VALUES (?, ?, ?, ?, 'unread')"
            );
            $stmt_notify->execute([$parent_id, $student_db_id, $notification_type, $notification_message]);

            // We will add email sending logic here later
        }
        // --- End Notification Logic ---

    } else {
        $response['message'] = 'Database error: Could not log attendance.';
    }

} catch (PDOException $e) {
    $response['message'] = 'Database error: ' . $e->getMessage();
    // Log error in a real app
}

echo json_encode($response);
?>