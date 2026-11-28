<?php
require_once 'connection.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Clear remember token in database if logged in
if (isset($_SESSION['user_id'])) {
    try {
        mysqli_query($con, "UPDATE users SET remember_token = NULL WHERE user_id = '" . mysqli_real_escape_string($con, $_SESSION['user_id']) . "'");
    } catch (Exception $e) {
        // Ignore DB update errors on logout
    }
}

// Unset all session variables
$_SESSION = array();

// If it's desired to kill the session, also delete the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Clear remember_me cookie
if (isset($_COOKIE['remember_me'])) {
    setcookie('remember_me', '', time() - 3600, "/", "", false, true);
    unset($_COOKIE['remember_me']);
}

// Destroy session
session_destroy();

// Redirect to login page
header("Location: login.php");
exit;
?>
