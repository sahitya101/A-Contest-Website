<?php
session_start();
require 'db.php'; // Ensure this file defines $pdo as your PDO connection

if (isset($_POST['login'])) {
    $login_id = trim($_POST['login_id']);
    $password = $_POST['password'];

    // Determine if input is an email or a phone number
    if (filter_var($login_id, FILTER_VALIDATE_EMAIL)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE phone = ?");
    }

    $stmt->execute([$login_id]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        // ✅ Login successful: store essential session values
        $_SESSION['user_id'] = $user['id'];         // Use this in all protected pages
        $_SESSION['user_email'] = $user['email'];   // Optional

        // ✅ Optional: handle "Remember Me"
        if (isset($_POST['save-data'])) {
            setcookie('user_email', $user['email'], time() + (86400 * 30), "/"); // 30 days
        }

        // ✅ Redirect to dashboard or any post-login page
        header("Location: dashboard.php");
        exit;
    } else {
        // ❌ Invalid login
        header("Location: login.php?error=1");
        exit;
    }
}
?>
