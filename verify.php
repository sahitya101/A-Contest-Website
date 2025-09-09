<?php
session_start();

if (!isset($_SESSION['reg_data'])) {
    header("Location: register.php");
    exit();
}

require_once 'db.php'; // Use your DB connection from db.php

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $entered_otp = '';
    for ($i = 1; $i <= 6; $i++) {
        $entered_otp .= isset($_POST["otp$i"]) ? trim($_POST["otp$i"]) : '';
    }
    
    if ($entered_otp === (string)$_SESSION['reg_data']['otp']) {
        try {
            // Start transaction
            $pdo->beginTransaction();
            
            // Insert the new user with referral_id
            $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, cc_code, country_name, password, referral_id, referred_by, email_verified_at, created_at) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
            $stmt->execute([
                $_SESSION['reg_data']['name'],
                $_SESSION['reg_data']['email'],
                $_SESSION['reg_data']['phone'],
                $_SESSION['reg_data']['cc_code'],
                $_SESSION['reg_data']['country_name'],
                $_SESSION['reg_data']['password'],
                $_SESSION['reg_data']['referral_id'],
                $_SESSION['reg_data']['referred_by']
            ]);
            
            $newUserId = $pdo->lastInsertId();
            
            // If user was referred, update referrer's count
            if (!empty($_SESSION['reg_data']['referred_by']) && $_SESSION['reg_data']['referrer_info']) {
                $referrerId = $_SESSION['reg_data']['referrer_info']['id'];
                
                // Update referrer's referral count
                $updateReferrerStmt = $pdo->prepare("UPDATE users SET referral_count = referral_count + 1 WHERE id = ?");
                $updateReferrerStmt->execute([$referrerId]);
                
                // Optional: Add referral bonus/points (adjust according to your reward system)
                // $bonusStmt = $pdo->prepare("UPDATE users SET points = points + ? WHERE id = ?");
                // $bonusStmt->execute([100, $referrerId]); // 100 points as example
            }
            
            // Commit transaction
            $pdo->commit();
            
            // Auto-login
            $_SESSION['user_email'] = $_SESSION['reg_data']['email'];
            $_SESSION['user_id'] = $newUserId;
            $_SESSION['user_name'] = $_SESSION['reg_data']['name'];
            
            // Clear registration data
            unset($_SESSION['reg_data']);
            
            header("Location: dashboard.php");
            exit();
            
        } catch (PDOException $e) {
            // Rollback transaction on error
            $pdo->rollback();
            $error = "Database error: " . $e->getMessage();
        }
    } else {
        $error = "Invalid OTP";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP - Premium Account</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0f0f0f 0%, #1a1a1a 50%, #000000 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        /* Animated background elements */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at 20% 20%, rgba(255, 215, 0, 0.1) 0%, transparent 50%),
                        radial-gradient(circle at 80% 80%, rgba(255, 215, 0, 0.08) 0%, transparent 50%),
                        radial-gradient(circle at 40% 60%, rgba(255, 215, 0, 0.06) 0%, transparent 50%);
            animation: pulse 6s ease-in-out infinite alternate;
            pointer-events: none;
        }

        @keyframes pulse {
            0% { opacity: 0.6; }
            100% { opacity: 1; }
        }

        .container {
            background: rgba(20, 20, 20, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.7),
                        0 0 0 1px rgba(255, 215, 0, 0.2),
                        inset 0 1px 0 rgba(255, 215, 0, 0.1);
            position: relative;
            overflow: hidden;
        }

        .container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, transparent, #FFD700, transparent);
            animation: shimmer 2s infinite;
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo {
            width: 80px;
            height: 80px;
            background: linear-gradient(45deg, #FFD700, #FFA500);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 10px 30px rgba(255, 215, 0, 0.3);
            animation: glow 2s ease-in-out infinite alternate;
        }

        @keyframes glow {
            0% { box-shadow: 0 10px 30px rgba(255, 215, 0, 0.3); }
            100% { box-shadow: 0 15px 40px rgba(255, 215, 0, 0.5); }
        }

        .logo i {
            font-size: 35px;
            color: #000;
        }

        .title {
            color: #FFD700;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 10px;
            text-shadow: 0 2px 4px rgba(255, 215, 0, 0.3);
        }

        .subtitle {
            color: #ccc;
            font-size: 16px;
            margin-bottom: 10px;
        }

        .email-display {
            color: #FFD700;
            font-size: 14px;
            font-weight: 600;
            background: rgba(255, 215, 0, 0.1);
            padding: 8px 16px;
            border-radius: 25px;
            display: inline-block;
            margin-bottom: 20px;
            border: 1px solid rgba(255, 215, 0, 0.3);
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            color: #FFD700;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .otp-container {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 20px;
        }

        .otp-input {
            width: 50px;
            height: 50px;
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid rgba(255, 215, 0, 0.3);
            border-radius: 12px;
            color: #fff;
            font-size: 20px;
            font-weight: bold;
            text-align: center;
            transition: all 0.3s ease;
            outline: none;
        }

        .otp-input:focus {
            border-color: #FFD700;
            box-shadow: 0 0 0 3px rgba(255, 215, 0, 0.2);
            background: rgba(255, 215, 0, 0.1);
        }

        .submit-btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(45deg, #FFD700, #FFA500);
            color: #000;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            box-shadow: 0 5px 15px rgba(255, 215, 0, 0.3);
            position: relative;
            overflow: hidden;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(255, 215, 0, 0.4);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        .submit-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .submit-btn:hover::before {
            left: 100%;
        }

        .error-message {
            color: #ff6b6b;
            background: rgba(255, 107, 107, 0.1);
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            border: 1px solid rgba(255, 107, 107, 0.3);
            animation: shake 0.5s ease-in-out;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .resend-link {
            text-align: center;
            margin-top: 20px;
        }

        .resend-link a {
            color: #FFD700;
            text-decoration: none;
            font-size: 14px;
            transition: color 0.3s ease;
        }

        .resend-link a:hover {
            color: #FFA500;
            text-decoration: underline;
        }

        .back-link {
            text-align: center;
            margin-top: 15px;
        }

        .back-link a {
            color: #ccc;
            text-decoration: none;
            font-size: 14px;
            transition: color 0.3s ease;
        }

        .back-link a:hover {
            color: #FFD700;
        }

        .timer {
            text-align: center;
            color: #FFD700;
            font-size: 14px;
            margin-top: 15px;
            font-weight: 600;
        }

        @media (max-width: 480px) {
            .container {
                padding: 30px 20px;
                margin: 10px;
            }
            
            .otp-input {
                width: 45px;
                height: 45px;
                font-size: 18px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">
                <i class="fas fa-shield-alt"></i>
            </div>
            <h2 class="title">Verify OTP</h2>
            <p class="subtitle">Enter the 6-digit code sent to</p>
            <div class="email-display">
                <i class="fas fa-envelope"></i>
                <?php echo htmlspecialchars($_SESSION['reg_data']['email']); ?>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="otp">Enter OTP Code</label>
                <div class="otp-container">
                    <input type="text" class="otp-input" maxlength="1" name="otp1" required>
                    <input type="text" class="otp-input" maxlength="1" name="otp2" required>
                    <input type="text" class="otp-input" maxlength="1" name="otp3" required>
                    <input type="text" class="otp-input" maxlength="1" name="otp4" required>
                    <input type="text" class="otp-input" maxlength="1" name="otp5" required>
                    <input type="text" class="otp-input" maxlength="1" name="otp6" required>
                </div>
                <input type="hidden" name="otp" id="hiddenOtp">
            </div>

            <button type="submit" class="submit-btn">
                <i class="fas fa-check-circle"></i>
                Verify & Continue
            </button>
        </form>

        <div class="timer">
            <i class="fas fa-clock"></i>
            Code expires in: <span id="countdown">05:00</span>
        </div>

        <div class="resend-link">
            <a href="#" id="resendLink" onclick="resendOTP()">
                <i class="fas fa-redo"></i>
                Didn't receive code? Resend
            </a>
        </div>

        <div class="back-link">
            <a href="register.php">
                <i class="fas fa-arrow-left"></i>
                Back to Registration
            </a>
        </div>
    </div>

    <script>
        // Auto-focus and auto-advance OTP inputs
        const otpInputs = document.querySelectorAll('.otp-input');
        const hiddenOtp = document.getElementById('hiddenOtp');

        otpInputs.forEach((input, index) => {
            input.addEventListener('input', function() {
                if (this.value.length === 1) {
                    if (index < otpInputs.length - 1) {
                        otpInputs[index + 1].focus();
                    }
                }
                updateHiddenOtp();
            });

            input.addEventListener('keydown', function(e) {
                if (e.key === 'Backspace' && !this.value && index > 0) {
                    otpInputs[index - 1].focus();
                }
            });

            input.addEventListener('paste', function(e) {
                e.preventDefault();
                const paste = e.clipboardData.getData('text');
                if (paste.length === 6 && /^\d{6}$/.test(paste)) {
                    [...paste].forEach((char, i) => {
                        if (otpInputs[i]) {
                            otpInputs[i].value = char;
                        }
                    });
                    updateHiddenOtp();
                    otpInputs[5].focus();
                }
            });
        });

        function updateHiddenOtp() {
            const otpValue = Array.from(otpInputs).map(input => input.value).join('');
            hiddenOtp.value = otpValue;
        }

        // Countdown timer
        let timeLeft = 300; // 5 minutes in seconds
        const countdownElement = document.getElementById('countdown');

        function updateCountdown() {
            const minutes = Math.floor(timeLeft / 60);
            const seconds = timeLeft % 60;
            countdownElement.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            
            if (timeLeft <= 0) {
                countdownElement.textContent = 'Expired';
                countdownElement.style.color = '#ff6b6b';
            } else {
                timeLeft--;
            }
        }

        setInterval(updateCountdown, 1000);

        // Resend OTP function
        function resendOTP() {
            // Reset timer
            timeLeft = 300;
            countdownElement.style.color = '#FFD700';
            
            // You can add AJAX call here to resend OTP
            alert('OTP resent successfully!');
        }

        // Focus first input on page load
        window.addEventListener('load', function() {
            otpInputs[0].focus();
        });
    </script>
</body>
</html>