<?php
// qr_generate.php

// This script generates a QR code for a given student ID and outputs it as a PNG image.

require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'vendor/phpqrcode/qrlib.php'; // Assuming this is the path to the library

secure_session_start();
require_login('teacher'); // Only teachers can generate QR codes

// 1. Get Student ID from URL
$student_db_id = filter_input(INPUT_GET, 'student_id', FILTER_VALIDATE_INT);

if (!$student_db_id) {
    header("HTTP/1.0 400 Bad Request");
    echo "Error: Invalid Student ID provided.";
    exit;
}

// 2. Fetch the student's unique string ID from the database
try {
    $stmt = $pdo->prepare("SELECT student_id FROM students WHERE id = ?");
    $stmt->execute([$student_db_id]);
    $student = $stmt->fetch();

    if (!$student) {
        header("HTTP/1.0 404 Not Found");
        echo "Error: Student not found.";
        exit;
    }

    $qr_data = $student['student_id'];

    // 3. Generate the QR Code
    // The QRcode::png() method will output the image directly to the browser if no filename is provided.
    // Parameters: text, outfile (false), error correction level, size, margin
    QRcode::png($qr_data, false, QR_ECLEVEL_L, 10, 2);

} catch (PDOException $e) {
    header("HTTP/1.0 500 Internal Server Error");
    echo "Database error. Cannot generate QR code.";
    // In a real app, you would log this error.
    exit;
} catch (Exception $e) {
    header("HTTP/1.0 500 Internal Server Error");
    echo "Error generating QR code.";
    // In a real app, you would log this error.
    exit;
}
?>