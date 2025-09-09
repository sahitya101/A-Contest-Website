<?php
session_start();

// Check if user is already logged in
if (isset($_SESSION['user_email']) && !empty($_SESSION['user_email'])) {
    // User is already logged in, redirect to dashboard
    header("Location: dashboard.php");
    exit();
} else {
    // User is not logged in, redirect to login page
    header("Location: login.php");
    exit();
}
?>