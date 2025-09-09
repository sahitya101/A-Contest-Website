<?php
session_start();
header("Content-Type: application/json");
require_once 'db.php';

function respond($status, $message, $extra = []) {
    echo json_encode(array_merge(['status' => $status, 'message' => $message], $extra));
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);
$email = trim($input['email'] ?? '');
$password = $input['password'] ?? '';

if (!$email || !$password) {
    respond('error', 'Email and password are required');
}

// Fetch user by email
$stmt = $pdo->prepare("SELECT id, name, email, phone, password, email_verified_at, referral_id FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    respond('error', 'Invalid email or password');
}

// Check password
if (!password_verify($password, $user['password'])) {
    respond('error', 'Invalid email or password');
}

// Optional: Check if email is verified
// If you enforce email verification, uncomment below:
if (is_null($user['email_verified_at'])) {
    respond('error', 'Please verify your email before logging in');
}

// Generate session or token (if needed, here just session)
$_SESSION['user_id'] = $user['id'];

respond('success', 'Login successful', [
    'user' => [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'phone' => $user['phone'],
        'referral_id' => $user['referral_id']
    ]
]);
