<?php
// Include db connection (starts session)
require_once '../includes/db.php';

// Clear remember me tokens
if (isset($_SESSION['admin_id'])) {
    clear_remember_me($pdo, 'admin', $_SESSION['admin_id']);
}

// Unset admin session variables
$_SESSION = array();

// If it's desired to kill the session, also delete the session cookie.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session.
session_destroy();

// Redirect to login page
redirect('login.php');
?>
