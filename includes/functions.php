<?php
// includes/functions.php

/**
 * Starts a secure session.
 */
function secure_session_start() {
    $session_name = 'secure_session_id'; // Set a custom session name
    $secure = false; // Set to true if using HTTPS
    $httponly = true; // Prevents client-side JS from accessing the session cookie

    ini_set('session.use_only_cookies', 1);
    $cookieParams = session_get_cookie_params();
    session_set_cookie_params(
        $cookieParams["lifetime"],
        $cookieParams["path"],
        $cookieParams["domain"],
        $secure,
        $httponly
    );

    session_name($session_name);
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Regenerate session ID periodically to prevent session fixation
    if (!isset($_SESSION['created'])) {
        $_SESSION['created'] = time();
    } else if (time() - $_SESSION['created'] > 1800) { // 30 minutes
        session_regenerate_id(true);
        $_SESSION['created'] = time();
    }
}

/**
 * Generates a CSRF token and stores it in the session.
 * @return string The generated token.
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validates a CSRF token from a form submission.
 * @param string $token The token from the form.
 * @return bool True if the token is valid, false otherwise.
 */
function validate_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * A simple helper to redirect to a different page.
 * @param string $url The URL to redirect to.
 */
function redirect($url) {
    header('Location: ' . $url);
    exit();
}

/**
 * Sanitize user input to prevent XSS.
 * @param string $data The input data.
 * @return string The sanitized data.
 */
function sanitize_input($data) {
    return htmlspecialchars(stripslashes(trim($data)));
}

/**
 * Check if a user is logged in.
 * @param string $user_type 'teacher' or 'parent'
 */
function is_logged_in($user_type) {
    return isset($_SESSION[$user_type . '_id']);
}

/**
 * Redirects to login page if user is not authenticated.
 * @param string $user_type 'teacher' or 'parent'
 */
function require_login($user_type) {
    if (!is_logged_in($user_type)) {
        redirect('/login_' . $user_type . '.php');
    }
}
?>