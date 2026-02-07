<?php
// logout.php - Handle user logout
require_once 'config.php';

if (isLoggedIn()) {
    $conn = getDBConnection();
    logActivity($conn, getUserId(), 'logout', 'User logged out');
    $conn->close();
}

session_destroy();
redirect('index.php');
?>
