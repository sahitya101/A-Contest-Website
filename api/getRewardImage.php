<?php
// www/Dhanmasti/Dhanmasti/api/getRewardImage.php

session_start();
include __DIR__ . '/../db.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit("Unauthorized");
}

if (!isset($_GET['id'])) {
    http_response_code(400);
    exit("Reward ID missing");
}

$userId   = intval($_SESSION['user_id']);
$rewardId = intval($_GET['id']);

// Step 1: Get user email from users table
$sqlUser = "SELECT email FROM users WHERE id = :id LIMIT 1";
$stmtUser = $pdo->prepare($sqlUser);
$stmtUser->execute(['id' => $userId]);
$user = $stmtUser->fetch();

if (!$user || empty($user['email'])) {
    http_response_code(401);
    exit("User not found");
}
$userEmail = $user['email'];

// Step 2: Fetch reward that belongs to this user (match by email)
$sqlReward = "SELECT image FROM rewards WHERE id = :id AND user_email = :email LIMIT 1";
$stmtReward = $pdo->prepare($sqlReward);
$stmtReward->execute([
    'id'    => $rewardId,
    'email' => $userEmail
]);
$reward = $stmtReward->fetch();

if (!$reward || empty($reward['image'])) {
    http_response_code(404);
    exit("Image not found or access denied");
}

// Step 3: Build image path (absolute)
$storageRoot = "C:/wamp64/www/Dhanmasti__Admin/storage/app/public"; // adjust if Linux
$imagePath   = $storageRoot . '/' . ltrim($reward['image'], '/\\');

if (!file_exists($imagePath)) {
    http_response_code(404);
    exit("File not found: " . htmlspecialchars($imagePath));
}

// Step 4: Serve file
$mime = mime_content_type($imagePath);
header("Content-Type: $mime");
header("Content-Length: " . filesize($imagePath));
readfile($imagePath);
exit;
