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
$required = ['name', 'email', 'phone', 'cc_code', 'password', 'confirm_password'];

foreach ($required as $field) {
    if (empty($input[$field])) respond('error', "Missing field: $field");
}

$name = trim($input['name']);
$email = trim($input['email']);
$phone = trim($input['phone']);
$cc_code = trim($input['cc_code']);
$country_name = trim($input['country_name'] ?? '');
$password = $input['password'];
$confirm_password = $input['confirm_password'];
$referral_code = trim($input['referral'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) respond('error', 'Invalid email format');
if (!preg_match('/^\+\d{1,4}$/', $cc_code)) respond('error', 'Invalid country code');
if (!preg_match('/^\d{7,15}$/', $phone)) respond('error', 'Invalid phone number');
if (strlen($password) < 6) respond('error', 'Password must be at least 6 characters');
if ($password !== $confirm_password) respond('error', 'Passwords do not match');

// Check if user exists
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR phone = ?");
$stmt->execute([$email, $phone]);
if ($stmt->fetch()) respond('error', 'User already exists');

// Handle referral code
$referred_by = null;
if ($referral_code) {
    $stmt = $pdo->prepare("SELECT referral_id FROM users WHERE referral_id = ?");
    $stmt->execute([$referral_code]);
    $referred_by = $stmt->fetchColumn();
    if (!$referred_by) respond('error', 'Invalid referral code');
}

// Generate unique referral ID
function generateReferralId($pdo) {
    do {
        $ref = 'DM' . str_pad(mt_rand(0, 9999), 4, '0', STR_PAD_LEFT);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE referral_id = ?");
        $stmt->execute([$ref]);
    } while ($stmt->fetchColumn() > 0);
    return $ref;
}

$referral_id = generateReferralId($pdo);
$hashed_password = password_hash($password, PASSWORD_BCRYPT);
$otp = rand(100000, 999999);

// Save data temporarily in session
$_SESSION['registration'] = [
    'name' => $name,
    'email' => $email,
    'phone' => $phone,
    'cc_code' => $cc_code,
    'country_name' => $country_name,
    'password' => $hashed_password,
    'referral_id' => $referral_id,
    'referred_by' => $referred_by,
    'otp' => $otp,
    'timestamp' => time()
];

// Send OTP
try {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = 'smtp.rediffmailpro.com';       // Replace
    $mail->SMTPAuth = true;
    $mail->Username = 'noreply@dhanmasti.com';        // Replace
    $mail->Password = '73905302';         // Replace
    $mail->SMTPSecure = 'tls';
    $mail->Port = 587;

    $mail->setFrom('noreply@dhanmasti.com', 'Dhanmasti');
    $mail->addAddress($email, $name);
    $mail->Subject = 'Your OTP Code';
    $mail->Body    = "Hello $name,\n\nYour OTP code is: $otp\nIt expires in 10 minutes.";

    $mail->send();
    respond('success', 'OTP sent to email');
} catch (Exception $e) {
    respond('error', 'Email failed: ' . $mail->ErrorInfo);
}
