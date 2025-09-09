<?php
session_start();
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

// Database
$conn = new mysqli("localhost", "root", "", "latestapp");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Send OTP function
function sendOTP($email, $otp) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'Sahityatyagi005@gmail.com';
        $mail->Password = 'tpow ewdg kkrd tyso';
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('Sahityatyagi005@gmail.com', 'Dhanmasti');
        $mail->addAddress($email);
        $mail->isHTML(true);
        $mail->Subject = 'Password Reset OTP';
        $mail->Body = "Your OTP is: <b>$otp</b>";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// Check if user wants to start fresh (reset again)
if (isset($_GET['reset']) && $_GET['reset'] === 'new') {
    // Clear all session variables related to password reset
    unset($_SESSION['email']);
    unset($_SESSION['otp']);
    unset($_SESSION['step']);
    unset($_SESSION['otp_verified']);
    // Redirect to clean URL
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Email submission
if (isset($_POST['request_otp'])) {
    $email = $_POST['email'];
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        $_SESSION['email'] = $email;
        $_SESSION['otp'] = rand(100000, 999999);
        $_SESSION['step'] = 'otp';
        // Clear previous verification status
        unset($_SESSION['otp_verified']);

        if (sendOTP($email, $_SESSION['otp'])) {
            $message = "OTP sent to your email.";
        } else {
            $error = "Failed to send OTP.";
        }
    } else {
        $error = "Email not registered.";
    }
}

// OTP verification
if (isset($_POST['verify_otp'])) {
    if ($_POST['otp'] == $_SESSION['otp']) {
        $_SESSION['otp_verified'] = true;
        $_SESSION['step'] = 'reset';
        $message = "OTP verified. Set your new password.";
    } else {
        $error = "Invalid OTP.";
    }
}

// Password reset
if (isset($_POST['reset_password'])) {
    if ($_SESSION['otp_verified']) {
        if ($_POST['new_password'] !== $_POST['confirm_password']) {
            $error = "Passwords do not match.";
        } else {
            $new_pass = password_hash($_POST['new_password'], PASSWORD_BCRYPT);
            $email = $_SESSION['email'];

            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
            $stmt->bind_param("ss", $new_pass, $email);

            if ($stmt->execute()) {
                $_SESSION['step'] = 'done';
                $message = "Password updated successfully.";
            } else {
                $error = "Failed to update password.";
            }
        }
    } else {
        $error = "OTP not verified.";
    }
}

// Handle "Reset Again" button
if (isset($_POST['reset_again'])) {
    // Clear all session variables
    unset($_SESSION['email']);
    unset($_SESSION['otp']);
    unset($_SESSION['step']);
    unset($_SESSION['otp_verified']);
    // Redirect to start fresh
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Forgot Password - Dhanmasti</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 50%, #1a1a1a 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 20%, rgba(255, 215, 0, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(255, 215, 0, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 60%, rgba(255, 215, 0, 0.05) 0%, transparent 50%);
            animation: float 20s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(1deg); }
        }

        .container {
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 215, 0, 0.2);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 
                0 20px 60px rgba(0, 0, 0, 0.5),
                0 0 50px rgba(255, 215, 0, 0.1),
                inset 0 1px 0 rgba(255, 215, 0, 0.1);
            width: 100%;
            max-width: 420px;
            position: relative;
            z-index: 1;
            animation: slideIn 0.8s ease-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .container::before {
            content: '';
            position: absolute;
            top: -1px;
            left: -1px;
            right: -1px;
            bottom: -1px;
            background: linear-gradient(45deg, 
                transparent,
                rgba(255, 215, 0, 0.1),
                transparent,
                rgba(255, 215, 0, 0.1),
                transparent
            );
            border-radius: 20px;
            z-index: -1;
            animation: borderGlow 3s ease-in-out infinite;
        }

        @keyframes borderGlow {
            0%, 100% { opacity: 0.3; }
            50% { opacity: 0.8; }
        }

        h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2.2em;
            font-weight: 700;
            color: #FFD700;
            text-align: center;
            margin-bottom: 30px;
            text-shadow: 0 0 20px rgba(255, 215, 0, 0.3);
            letter-spacing: 1px;
        }

        .subtitle {
            text-align: center;
            color: rgba(255, 255, 255, 0.7);
            font-size: 14px;
            margin-bottom: 30px;
            font-weight: 300;
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        input {
            width: 100%;
            padding: 15px 20px;
            font-size: 16px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 215, 0, 0.2);
            border-radius: 12px;
            color: #ffffff;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            outline: none;
        }

        input::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }

        input:focus {
            border-color: #FFD700;
            box-shadow: 0 0 20px rgba(255, 215, 0, 0.2);
            background: rgba(255, 255, 255, 0.08);
        }

        button {
            width: 100%;
            padding: 15px;
            font-size: 16px;
            font-weight: 600;
            background: linear-gradient(135deg, #FFD700 0%, #FFA500 100%);
            border: none;
            border-radius: 12px;
            color: #000000;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-family: 'Inter', sans-serif;
            position: relative;
            overflow: hidden;
            margin-bottom: 10px;
        }

        button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.5s ease;
        }

        button:hover::before {
            left: 100%;
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(255, 215, 0, 0.4);
        }

        button:active {
            transform: translateY(0);
        }

        .login-btn {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: #ffffff;
        }

        .login-btn:hover {
            box-shadow: 0 10px 30px rgba(40, 167, 69, 0.4);
        }

        .reset-again-btn {
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
            color: #ffffff;
        }

        .reset-again-btn:hover {
            box-shadow: 0 10px 30px rgba(108, 117, 125, 0.4);
        }

        .message {
            text-align: center;
            color: #28a745;
            background: rgba(40, 167, 69, 0.1);
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid rgba(40, 167, 69, 0.2);
            font-weight: 500;
            animation: fadeIn 0.5s ease;
        }

        .error {
            text-align: center;
            color: #dc3545;
            background: rgba(220, 53, 69, 0.1);
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid rgba(220, 53, 69, 0.2);
            font-weight: 500;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
            gap: 10px;
        }

        .step {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: rgba(255, 215, 0, 0.2);
            transition: all 0.3s ease;
        }

        .step.active {
            background: #FFD700;
            box-shadow: 0 0 10px rgba(255, 215, 0, 0.5);
        }

        .step.completed {
            background: #28a745;
        }

        .icon {
            text-align: center;
            font-size: 3em;
            color: #FFD700;
            margin-bottom: 20px;
        }

        .button-group {
            display: flex;
            gap: 10px;
        }

        .button-group button {
            flex: 1;
        }

        @media (max-width: 480px) {
            .container {
                margin: 20px;
                padding: 30px 25px;
            }
            
            h2 {
                font-size: 1.8em;
            }

            .button-group {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <!-- Step Indicator -->
    <div class="step-indicator">
        <div class="step <?= (!isset($_SESSION['step']) || $_SESSION['step'] === 'email') ? 'active' : 'completed' ?>"></div>
        <div class="step <?= (isset($_SESSION['step']) && $_SESSION['step'] === 'otp') ? 'active' : ((isset($_SESSION['step']) && in_array($_SESSION['step'], ['reset', 'done'])) ? 'completed' : '') ?>"></div>
        <div class="step <?= (isset($_SESSION['step']) && $_SESSION['step'] === 'reset') ? 'active' : ((isset($_SESSION['step']) && $_SESSION['step'] === 'done') ? 'completed' : '') ?>"></div>
        <div class="step <?= (isset($_SESSION['step']) && $_SESSION['step'] === 'done') ? 'active' : '' ?>"></div>
    </div>

    <h2>Forgot Password</h2>
    <p class="subtitle">Reset your password securely</p>

    <?php if (isset($message)): ?>
        <div class="message"><?= $message ?></div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div class="error"><?= $error ?></div>
    <?php endif; ?>

    <!-- Step 1: Email Form -->
    <?php if (!isset($_SESSION['step']) || $_SESSION['step'] === 'email'): ?>
        <div class="icon">📧</div>
        <form method="POST">
            <div class="form-group">
                <input type="email" name="email" placeholder="Enter your email address" required />
            </div>
            <button type="submit" name="request_otp">Send OTP</button>
        </form>
    <?php endif; ?>

    <!-- Step 2: OTP Form -->
    <?php if (isset($_SESSION['step']) && $_SESSION['step'] === 'otp'): ?>
        <div class="icon">🔐</div>
        <form method="POST">
            <div class="form-group">
                <input type="text" name="otp" placeholder="Enter 6-digit OTP" maxlength="6" required />
            </div>
            <button type="submit" name="verify_otp">Verify OTP</button>
        </form>
    <?php endif; ?>

    <!-- Step 3: Reset Password -->
    <?php if (isset($_SESSION['step']) && $_SESSION['step'] === 'reset'): ?>
        <div class="icon">🔑</div>
        <form method="POST">
            <div class="form-group">
                <input type="password" name="new_password" placeholder="New Password" required />
            </div>
            <div class="form-group">
                <input type="password" name="confirm_password" placeholder="Confirm New Password" required />
            </div>
            <button type="submit" name="reset_password">Reset Password</button>
        </form>
    <?php endif; ?>

    <!-- Step 4: Success -->
    <?php if (isset($_SESSION['step']) && $_SESSION['step'] === 'done'): ?>
        <div class="icon">✅</div>
        <div class="button-group">
            <form action="login.php" style="flex: 1;">
                <button type="submit" class="login-btn">Go to Login</button>
            </form>
            <form method="POST" style="flex: 1;">
                <button type="submit" name="reset_again" class="reset-again-btn">Reset Again</button>
            </form>
        </div>
    <?php endif; ?>
</div>
</body>
</html>