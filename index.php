<?php
// Redirect to login or appropriate dashboard
require_once 'config/database.php';

if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: sales/dashboard.php');
    }
} else {
    header('Location: auth/login.php');
}
exit();
?>