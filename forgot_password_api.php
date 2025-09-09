<?php
session_start();
header("Content-Type: application/json");
require_once 'db.php';
require_once 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function respond($status, $message, $extra = []) {
    echo json_encode(array_merge(['status' => $status, 'message' => $message], $extra));
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);
$email = trim($input['email'] ?? '');

if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond('error', 'A valid email is required');
}

// Check if email exists
$stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    respond('error', 'No user found with this email');
}

// Generate OTP
$otp = rand(100000, 999999);
$_SESSION['forgot_password'] = [
    'user_id' => $user['id'],
    'email' => $email,
    'otp' => $otp,
    'timestamp' => time()
];

// Send email with PHPMailer
try {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = 'smtp.rediffmailpro.com';  // Replace
    $mail->SMTPAuth   = true;
    $mail->Username   = 'noreply@dhanmasti.com';       // Replace
    $mail->Password   = '73905302';         // Replace
    $mail->SMTPSecure = 'tls';
    $mail->Port       = 587;

    $mail->setFrom('noreply@dhanmasti.com', 'Dhanmasti');
    $mail->addAddress($email, $user['name']);
    $mail->Subject = 'Your OTP for Password Reset';
    $mail->Body    = "Hello {$user['name']},\n\nYour OTP for password reset is: $otp\nThis OTP will expire in 10 minutes.";

    $mail->send();
    respond('success', 'OTP sent to email');
} catch (Exception $e) {
    respond('error', 'Could not send email: ' . $mail->ErrorInfo);
}
