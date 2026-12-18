<?php
// ==================== CLIENT LOGOUT ENDPOINT (LOGOUT.PHP) ====================
// Destroys the PHP session completely and redirects to the homepage.
// Prevents browser back-button access to authenticated pages via cache-control headers.
session_start();

// ==================== CLEAR PHP SESSION DATA ====================
// Unset all session variables
$_SESSION = [];

// Clear the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// ==================== CACHE-CONTROL HEADERS ====================
// Prevent browser back-button caching of authenticated pages after logout
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

// ==================== REDIRECT TO HOMEPAGE ====================
header("Location: ../home.html");
exit;
