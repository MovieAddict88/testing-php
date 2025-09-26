<?php
// logout.php
require_once 'includes/functions.php';
secure_session_start();

// Determine which user type is logged in to redirect correctly
$redirect_page = '/login_teacher.php'; // Default redirect
if (isset($_SESSION['parent_id'])) {
    $redirect_page = '/login_parent.php';
}

// Unset all of the session variables
$_SESSION = [];

// If it's desired to kill the session, also delete the session cookie.
// Note: This will destroy the session, and not just the session data!
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Finally, destroy the session.
session_destroy();

// Redirect to the appropriate login page
redirect($redirect_page);
?>