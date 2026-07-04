<?php
// logout.php
require_once 'config.php';

// If a user is actively logged in, track their exit before destroying the session
if (isset($_SESSION['user_id'])) {
    // Log the logout action into your user_logs table
    log_activity($_SESSION['user_id'], 'user_logged_out');
    
    // Unset all session variables
    $_SESSION = array();
    
    // If the session used cookies (standard behavior), delete the session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(), 
            '', 
            time() - 42000,
            $params["path"], 
            $params["domain"],
            $params["secure"], 
            $params["httponly"]
        );
    }
    
    // Destroy the server-side session entirely
    session_destroy();
}

// Redirect cleanly back to the home/landing page
header("Location: index.php");
exit;