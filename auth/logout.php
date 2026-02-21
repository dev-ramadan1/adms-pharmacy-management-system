<?php
require_once '../config/database.php';

if (isLoggedIn()) {
    logActivity('Logout', 'User logged out of the system');
}

session_destroy();
header('Location: login.php');
exit();
?>