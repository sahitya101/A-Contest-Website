<?php
session_start();
header("Content-Type: application/json");
require_once 'db.php';

function respond($status, $message) {
    echo json_encode(['status' => $status, 'message' => $message]);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);
$otp = trim($input['otp'] ?? '');
$password = $input['password'] ?? '';
$confirm = $input['confirm_password'] ?? '';

if (!$otp || !$password || !$confirm) {
    respond('error', 'OTP, password, and confirmation are required');
}

if ($password !== $confirm) {
    respond('error', 'Passwords do not match');
}

if (strlen($password) < 6) {
    respond('error', 'Password must be at least 6 characters');
}

if (!isset($_SESSION['forgot_password'])) {
    respond('error', 'No password reset request found');
}

$data = $_SESSION['forgot_password'];

if ($otp != $data['otp']) {
    respond('error', 'Invalid OTP');
}

if (time() - $data['timestamp'] > 600) {
    unset($_SESSION['forgot_password']);
    respond('error', 'OTP expired');
}

$hashed = password_hash($password, PASSWORD_BCRYPT);

// Update password
$stmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
$stmt->execute([$hashed, $data['user_id']]);

unset($_SESSION['forgot_password']);
respond('success', 'Password reset successfully');
