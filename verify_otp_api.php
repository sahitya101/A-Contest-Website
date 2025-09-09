<?php
session_start();
header("Content-Type: application/json");
require_once 'db.php';

$input = json_decode(file_get_contents("php://input"), true);
$otp = trim($input['otp'] ?? '');

if (!isset($_SESSION['registration'])) {
    echo json_encode(['status' => 'error', 'message' => 'No registration in progress']);
    exit;
}

$data = $_SESSION['registration'];
if (time() - $data['timestamp'] > 600) {
    unset($_SESSION['registration']);
    echo json_encode(['status' => 'error', 'message' => 'OTP expired']);
    exit;
}

if ($otp != $data['otp']) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid OTP']);
    exit;
}

// Save to DB
$stmt = $pdo->prepare("INSERT INTO users (name, email, phone, cc_code, country_name, password, referral_id, referred_by, referral_count, email_verified_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, NOW(), NOW())");
$stmt->execute([
    $data['name'], $data['email'], $data['phone'], $data['cc_code'], $data['country_name'],
    $data['password'], $data['referral_id'], $data['referred_by']
]);

// Optionally: increment referral_count for referrer
if ($data['referred_by']) {
    $stmt = $pdo->prepare("UPDATE users SET referral_count = referral_count + 1 WHERE referral_id = ?");
    $stmt->execute([$data['referred_by']]);
}

unset($_SESSION['registration']);
echo json_encode(['status' => 'success', 'message' => 'User registered successfully']);
