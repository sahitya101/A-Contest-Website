<?php
session_start();
require_once 'db.php'; // Database connection
require_once 'vendor/autoload.php'; // PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

$error = '';
$success = '';

// Function to generate unique referral ID
function generateReferralId($pdo) {
    $attempts = 0;
    do {
        // Generate referral ID: DM + random 4 digits
        $referralId = 'DM' . str_pad(mt_rand(0, 9999), 4, '0', STR_PAD_LEFT);
        
        // Check if it already exists
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE referral_id = ?");
        $stmt->execute([$referralId]);
        $exists = $stmt->fetchColumn() > 0;
        
        $attempts++;
    } while ($exists && $attempts < 100);
    
    return $referralId;
}

// Function to validate referral code
function validateReferralCode($pdo, $referralCode) {
    if (empty($referralCode)) {
        return null; // No referral code provided
    }
    
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE referral_id = ?");
    $stmt->execute([$referralCode]);
    $referrer = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $referrer ? $referrer : false;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $country_code = trim($_POST['country_code']);
    $country_name = trim($_POST['country_name'] ?? '');
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $referral_code = trim($_POST['referral'] ?? ''); // Get referral code
    
    // Validation
    if (empty($name) || empty($email) || empty($phone) || empty($country_code) || empty($password) || empty($confirm_password)) {
    $error = "All required fields must be filled";
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = "Invalid email format";
} elseif (strlen($password) < 6) {
    $error = "Password must be at least 6 characters long";
} elseif ($password !== $confirm_password) {
    $error = "Passwords do not match";
} elseif (!preg_match('/^\+\d{1,4}$/', $country_code)) {
    $error = "Invalid country code format";
} elseif (!preg_match('/^\d{10}$/', $phone)) {
    $error = "Phone number must be exactly 10 digits";
    } else {
        try {
            // Validate referral code if provided
            $referrer = null;
            if (!empty($referral_code)) {
                $referrer = validateReferralCode($pdo, $referral_code);
                if ($referrer === false) {
                    $error = "Invalid referral code";
                }
            }
            
            if (empty($error)) {
                // Check if email already exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $existingUser = $stmt->fetch();
                
                if ($existingUser) {
                    $error = "Email already exists";
                } else {
                    // Check if phone number with country code already exists
                    $fullPhone = $country_code . $phone;
                    $stmt = $pdo->prepare("SELECT id FROM users WHERE CONCAT(cc_code, phone) = ?");
                    $stmt->execute([$fullPhone]);
                    $existingPhone = $stmt->fetch();
                    
                    if ($existingPhone) {
                        $error = "Phone number already exists";
                    } else {
                        // Generate unique referral ID for new user
                        $newUserReferralId = generateReferralId($pdo);
                        
                        // Generate OTP and hash password
                        $otp = rand(100000, 999999);
                        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                        
                        // Send OTP via email
                        $mail = new PHPMailer(true);
                        
                        try {
                            $mail->isSMTP();
                            $mail->Host = 'smtp.rediffmailpro.com';
                            $mail->SMTPAuth = true;
                            $mail->Username = 'noreply@dhanmasti.com';
                            $mail->Password = '73905302';
                            $mail->SMTPSecure = 'tls';
                            $mail->Port = 587;
                            
                            $mail->setFrom('noreply@dhanmasti.com', 'Dhanmasti');
                            $mail->addAddress($email, $name);
                            $mail->Subject = 'Verify your email - Dhanmasti';
                            
                            $emailBody = "Hi $name,\n\n";
                            $emailBody .= "Welcome to Dhanmasti! Your OTP for email verification is: $otp\n\n";
                            if ($referrer) {
                                $emailBody .= "You were referred by: {$referrer['name']}\n\n";
                            }
                            $emailBody .= "Please enter the OTP to verify your email address.\n\nThank you!";
                            
                            $mail->Body = $emailBody;
                            
                            if ($mail->send()) {
                                $_SESSION['reg_data'] = [
                                    'name' => $name,
                                    'email' => $email,
                                    'phone' => $phone,
                                    'cc_code' => $country_code,
                                    'country_name' => $country_name,
                                    'password' => $hashedPassword,
                                    'otp' => $otp,
                                    'referral_id' => $newUserReferralId,
                                    'referred_by' => $referrer ? $referral_code : null,
                                    'referrer_info' => $referrer
                                ];
                                header('Location: verify.php');
                                exit();
                            } else {
                                $error = 'Failed to send verification email. Please try again.';
                            }
                        } catch (Exception $e) {
                            $error = 'Mailer Error: ' . $mail->ErrorInfo;
                        }
                    }
                }
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Dhanmasti</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
            min-height: 100vh;
        }

        /* Header Styles */
        .main-header {
            background: rgba(42, 42, 42, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 215, 0, 0.2);
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .main-header__logo img {
            height: 50px;
            width: auto;
        }

        .main-menu__list {
            list-style: none;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 30px;
            margin: 0;
            padding: 0;
        }

        .main-menu__list li a {
            color: #ffffff;
            text-decoration: none;
            font-weight: 500;
            font-size: 16px;
            transition: all 0.3s ease;
            position: relative;
        }

        .main-menu__list li a:hover {
            color: #ffd700;
        }

        .main-menu__list li a::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 0;
            height: 2px;
            background: #ffd700;
            transition: width 0.3s ease;
        }

        .main-menu__list li a:hover::after {
            width: 100%;
        }

        .mobile-nav__btn {
            display: none;
            flex-direction: column;
            cursor: pointer;
            padding: 5px;
        }

        .mobile-nav__btn span {
            width: 25px;
            height: 3px;
            background: #ffd700;
            margin: 3px 0;
            transition: 0.3s;
        }

        /* Main Content */
        .main-content {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: calc(100vh - 80px);
            padding: 40px 20px;
        }

        .register-container {
            background: linear-gradient(145deg, #2a2a2a, #1e1e1e);
            border-radius: 20px;
            box-shadow: 
                0 25px 50px rgba(0, 0, 0, 0.5),
                0 0 0 1px rgba(255, 215, 0, 0.1);
            padding: 40px;
            width: 100%;
            max-width: 450px;
            position: relative;
            overflow: hidden;
        }

        .register-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #ffd700, #ffed4a, #ffd700);
        }

        .logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo h1 {
            color: #ffd700;
            font-size: 2.5em;
            font-weight: 700;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
            margin-bottom: 10px;
        }

        .logo p {
            color: #cccccc;
            font-size: 1.1em;
            font-weight: 300;
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-group label {
            display: block;
            color: #ffd700;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 0.95em;
        }

        .form-group label .optional {
            color: #888;
            font-weight: 400;
            font-size: 0.85em;
        }

        .input-wrapper {
            position: relative;
        }

        .form-group input {
            width: 100%;
            padding: 15px 20px 15px 50px;
            border: 2px solid #404040;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.05);
            color: #ffffff;
            font-size: 16px;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .form-group input:focus {
            outline: none;
            border-color: #ffd700;
            box-shadow: 0 0 20px rgba(255, 215, 0, 0.3);
            background: rgba(255, 255, 255, 0.08);
        }

        .form-group input::placeholder {
            color: #888888;
        }

        .input-icon {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #ffd700;
            font-size: 1.1em;
        }

        .password-toggle {
            position: absolute;
            right: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #ffd700;
            cursor: pointer;
            font-size: 1.1em;
            transition: color 0.3s ease;
        }

        .password-toggle:hover {
            color: #ffed4a;
        }

        /* Phone number field with country code dropdown */
        .phone-input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .country-dropdown {
            position: absolute;
            left: 50px;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255, 215, 0, 0.1);
            border: 1px solid rgba(255, 215, 0, 0.3);
            border-radius: 8px;
            padding: 4px 8px;
            color: #ffd700;
            font-size: 14px;
            font-weight: 600;
            z-index: 10;
            cursor: pointer;
            user-select: none;
            transition: all 0.3s ease;
            min-width: 80px;
            text-align: center;
        }

        .country-dropdown:hover {
            background: rgba(255, 215, 0, 0.2);
            border-color: rgba(255, 215, 0, 0.5);
        }

        .country-dropdown.active {
            background: rgba(255, 215, 0, 0.2);
            border-color: #ffd700;
            box-shadow: 0 0 10px rgba(255, 215, 0, 0.3);
        }

        .country-list {
            position: absolute;
            top: 100%;
            left: 50px;
            right: 20px;
            background: #2a2a2a;
            border: 2px solid #ffd700;
            border-radius: 12px;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.5);
            max-height: 200px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
            margin-top: 5px;
        }

        .country-list.show {
            display: block;
        }

        .country-option {
            padding: 12px 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            border-bottom: 1px solid rgba(255, 215, 0, 0.1);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .country-option:last-child {
            border-bottom: none;
        }

        .country-option:hover {
            background: rgba(255, 215, 0, 0.1);
        }

        .country-option.selected {
            background: rgba(255, 215, 0, 0.2);
            color: #ffd700;
        }

        .country-flag {
            font-size: 1.2em;
            width: 20px;
            text-align: center;
        }

        .country-name {
            color: #ffffff;
            font-size: 14px;
            flex: 1;
        }

        .country-code {
            color: #ffd700;
            font-weight: 600;
            font-size: 13px;
        }

        .phone-input {
            padding-left: 150px !important;
        }

        .search-box {
            padding: 10px 15px;
            border: none;
            border-bottom: 2px solid rgba(255, 215, 0, 0.3);
            background: rgba(255, 255, 255, 0.05);
            color: #ffffff;
            font-size: 14px;
            outline: none;
            width: 100%;
        }

        .search-box:focus {
            border-bottom-color: #ffd700;
        }

        .search-box::placeholder {
            color: #888888;
        }

        /* Referral code field styling */
        .referral-info {
            background: rgba(255, 215, 0, 0.1);
            border: 1px solid rgba(255, 215, 0, 0.3);
            border-radius: 8px;
            padding: 10px 15px;
            margin-top: 8px;
            font-size: 0.85em;
            color: #cccccc;
            display: none;
        }

        .referral-info.show {
            display: block;
        }

        .referral-info i {
            color: #ffd700;
            margin-right: 5px;
        }

        .referral-valid {
            color: #51cf66;
        }

        .referral-invalid {
            color: #ff6b6b;
        }

        /* Scrollbar styling */
        .country-list::-webkit-scrollbar {
            width: 6px;
        }

        .country-list::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 3px;
        }

        .country-list::-webkit-scrollbar-thumb {
            background: #ffd700;
            border-radius: 3px;
        }

        .country-list::-webkit-scrollbar-thumb:hover {
            background: #ffed4a;
        }

        .register-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #ffd700, #ffed4a);
            color: #1a1a1a;
            border: none;
            border-radius: 12px;
            font-size: 1.1em;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            box-shadow: 0 8px 20px rgba(255, 215, 0, 0.3);
        }

        .register-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 25px rgba(255, 215, 0, 0.4);
            background: linear-gradient(135deg, #ffed4a, #ffd700);
        }

        .register-btn:active {
            transform: translateY(0);
        }

        .login-link {
            text-align: center;
            margin-top: 25px;
            color: #cccccc;
        }

        .login-link a {
            color: #ffd700;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .login-link a:hover {
            color: #ffed4a;
            text-decoration: underline;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-error {
            background: rgba(220, 53, 69, 0.1);
            border: 1px solid rgba(220, 53, 69, 0.3);
            color: #ff6b6b;
        }

        .alert-success {
            background: rgba(40, 167, 69, 0.1);
            border: 1px solid rgba(40, 167, 69, 0.3);
            color: #51cf66;
        }

        .divider {
            text-align: center;
            margin: 30px 0;
            position: relative;
        }

        .divider::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, #ffd700, transparent);
        }

        .divider span {
            background: #2a2a2a;
            padding: 0 20px;
            color: #ffd700;
            font-weight: 600;
        }

        .loading {
            opacity: 0.7;
            pointer-events: none;
        }

        .loading .register-btn {
            background: linear-gradient(135deg, #666, #888);
        }

        /* Responsive Design */
        @media (max-width: 991px) {
            .main-menu__list {
                display: none;
            }
            
            .mobile-nav__btn {
                display: flex;
            }
        }

        @media (max-width: 480px) {
            .main-header {
                padding: 10px 0;
            }
            
            .main-header__logo img {
                height: 40px;
            }
            
            .register-container {
                padding: 30px 20px;
            }
            
            .logo h1 {
                font-size: 2em;
            }
            
            .form-group input {
                padding: 12px 15px 12px 45px;
            }

            .phone-input {
                padding-left: 140px !important;
            }

            .country-dropdown {
                left: 45px;
                padding: 3px 6px;
                font-size: 12px;
                min-width: 75px;
            }

            .country-list {
                left: 45px;
                right: 15px;
            }
        }

        /* Additional styles for referral validation */
        .referral-info {
            transition: all 0.3s ease;
        }

        .referral-invalid {
            color: #ff6b6b !important;
        }

        .referral-valid {
            color: #51cf66 !important;
        }

        .referral-info i {
            margin-right: 8px;
        }

        /* Input field color feedback */
        #referral.valid {
            border-color: #51cf66 !important;
            box-shadow: 0 0 20px rgba(81, 207, 102, 0.3) !important;
        }

        #referral.invalid {
            border-color: #ff6b6b !important;
            box-shadow: 0 0 20px rgba(255, 107, 107, 0.3) !important;
        }
        /* Add these CSS rules for phone validation feedback */
.form-group input.phone-valid {
    border-color: #51cf66 !important;
    box-shadow: 0 0 20px rgba(81, 207, 102, 0.3) !important;
}

.form-group input.phone-invalid {
    border-color: #ff6b6b !important;
    box-shadow: 0 0 20px rgba(255, 107, 107, 0.3) !important;
}

/* Phone input placeholder update */
.phone-input::placeholder {
    color: #888888;
}
    </style>
</head>
<body>
    <!-- Header -->
    <header class="main-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-3">
                    <div class="main-header__logo">
                        <a href="index.php">
                            <img src="assets/images/dhan.png" alt="DhanMasti" />
                        </a>
                    </div>
                </div>
                <div class="col-lg-6">
                    <!-- Empty space for layout -->
                </div>
                <div class="col-lg-3">
                    <nav class="main-menu">
                        <ul class="main-menu__list">
                            <li><a href="index.php">Home</a></li>
                            <li><a href="about.php">About</a></li>
                            <li><a href="contest.php">Contest</a></li>
                            <li><a href="login.php">Login</a></li>
                        </ul>
                    </nav>
                    <div class="mobile-nav__btn">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <div class="main-content">
        <div class="register-container">
            <div class="logo">
                <h1><i class="fas fa-crown"></i> Dhanmasti</h1>
                <p>Create your premium account</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="registerForm">
                <div class="form-group">
                    <label for="name">Full Name</label>
                    <div class="input-wrapper">
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" id="name" name="name" placeholder="Enter your full name" required value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <div class="input-wrapper">
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" id="email" name="email" placeholder="Enter your email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <div class="phone-input-wrapper">
                        <i class="fas fa-phone input-icon"></i>
                        <div class="country-dropdown" id="countryDropdown">
                            <span class="country-flag">ðŸ‡®ðŸ‡³</span>
                            <span class="country-code">+91</span>
                            <i class="fas fa-chevron-down" style="margin-left: 5px; font-size: 0.8em;"></i>
                        </div>
                        <div class="country-list" id="countryList">
                            <input type="text" class="search-box" id="countrySearch" placeholder="Search country...">
                            <div id="countryOptions"></div>
                        </div>
                        <input type="hidden" id="country_code" name="country_code" value="+91">
                        <input type="tel" id="phone" name="phone" class="phone-input" placeholder="Enter 10-digit phone number" required value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" id="password" name="password" placeholder="Create a password" required>
                        <i class="fas fa-eye password-toggle" onclick="togglePassword('password')"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
                        <i class="fas fa-eye password-toggle" onclick="togglePassword('confirm_password')"></i>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="referral">Referral Code <span class="optional">(Optional)</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-gift input-icon"></i>
                        <input type="text" id="referral" name="referral" placeholder="Enter referral code (optional)" value="<?php echo isset($_POST['referral']) ? htmlspecialchars($_POST['referral']) : ''; ?>">
                    </div>
                    <div class="referral-info" id="referralInfo">
                        <i class="fas fa-info-circle"></i> <span id="referralMessage">Enter a referral code to get bonus rewards!</span>
                    </div>
                </div>

                <button type="submit" class="register-btn" id="submitBtn">
                    <i class="fas fa-user-plus"></i> Create Account
                </button>
            </form>

            <div class="divider" onclick="window.location.href='login.php';" style="cursor: pointer;">
                <span>Already have an account?</span>
            </div>

            <div class="login-link">
                <a href="login.php">
                    <i class="fas fa-sign-in-alt"></i> Sign In Here
                </a>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Country codes with flags
        const countries = [
            {name: "Afghanistan", code: "+93", flag: "ðŸ‡¦ðŸ‡«"},
            {name: "Albania", code: "+355", flag: "ðŸ‡¦ðŸ‡±"},
            {name: "Algeria", code: "+213", flag: "ðŸ‡©ðŸ‡¿"},
            {name: "Andorra", code: "+376", flag: "ðŸ‡¦ðŸ‡©"},
            {name: "Angola", code: "+244", flag: "ðŸ‡¦ðŸ‡´"},
            {name: "Argentina", code: "+54", flag: "ðŸ‡¦ðŸ‡·"},
            {name: "Armenia", code: "+374", flag: "ðŸ‡¦ðŸ‡²"},
            {name: "Australia", code: "+61", flag: "ðŸ‡¦ðŸ‡º"},
            {name: "Austria", code: "+43", flag: "ðŸ‡¦ðŸ‡¹"},
            {name: "Azerbaijan", code: "+994", flag: "ðŸ‡¦ðŸ‡¿"},
            {name: "Bahrain", code: "+973", flag: "ðŸ‡§ðŸ‡­"},
            {name: "Bangladesh", code: "+880", flag: "ðŸ‡§ðŸ‡©"},
            {name: "Belarus", code: "+375", flag: "ðŸ‡§ðŸ‡¾"},
            {name: "Belgium", code: "+32", flag: "ðŸ‡§ðŸ‡ª"},
            {name: "Belize", code: "+501", flag: "ðŸ‡§ðŸ‡¿"},
            {name: "Benin", code: "+229", flag: "ðŸ‡§ðŸ‡¯"},
            {name: "Bhutan", code: "+975", flag: "ðŸ‡§ðŸ‡¹"},
            {name: "Bolivia", code: "+591", flag: "ðŸ‡§ðŸ‡´"},
            {name: "Bosnia and Herzegovina", code: "+387", flag: "ðŸ‡§ðŸ‡¦"},
            {name: "Botswana", code: "+267", flag: "ðŸ‡§ðŸ‡¼"},
            {name: "Brazil", code: "+55", flag: "ðŸ‡§ðŸ‡·"},
            {name: "Brunei", code: "+673", flag: "ðŸ‡§ðŸ‡³"},
            {name: "Bulgaria", code: "+359", flag: "ðŸ‡§ðŸ‡¬"},
            {name: "Burkina Faso", code: "+226", flag: "ðŸ‡§ðŸ‡«"},
            {name: "Burundi", code: "+257", flag: "ðŸ‡§ðŸ‡®"},
            {name: "Cambodia", code: "+855", flag: "ðŸ‡°ðŸ‡­"},
            {name: "Cameroon", code: "+237", flag: "ðŸ‡¨ðŸ‡²"},
            {name: "Canada", code: "+1", flag: "ðŸ‡¨ðŸ‡¦"},
            {name: "Cape Verde", code: "+238", flag: "ðŸ‡¨ðŸ‡»"},
            {name: "Central African Republic", code: "+236", flag: "ðŸ‡¨ðŸ‡«"},
            {name: "Chad", code: "+235", flag: "ðŸ‡¹ðŸ‡©"},
            {name: "Chile", code: "+56", flag: "ðŸ‡¨ðŸ‡±"},
            {name: "China", code: "+86", flag: "ðŸ‡¨ðŸ‡³"},
            {name: "Colombia", code: "+57", flag: "ðŸ‡¨ðŸ‡´"},
            {name: "Comoros", code: "+269", flag: "ðŸ‡°ðŸ‡²"},
            {name: "Congo (Democratic Republic)", code: "+243", flag: "ðŸ‡¨ðŸ‡©"},
            {name: "Congo (Republic)", code: "+242", flag: "ðŸ‡¨ðŸ‡¬"},
            {name: "Costa Rica", code: "+506", flag: "ðŸ‡¨ðŸ‡·"},
            {name: "Croatia", code: "+385", flag: "ðŸ‡­ðŸ‡·"},
            {name: "Cuba", code: "+53", flag: "ðŸ‡¨ðŸ‡º"},
            {name: "Cyprus", code: "+357", flag: "ðŸ‡¨ðŸ‡¾"},
            {name: "Czech Republic", code: "+420", flag: "ðŸ‡¨ðŸ‡¿"},
            {name: "Denmark", code: "+45", flag: "ðŸ‡©ðŸ‡°"},
            {name: "Djibouti", code: "+253", flag: "ðŸ‡©ðŸ‡¯"},
            {name: "Dominican Republic", code: "+1809", flag: "ðŸ‡©ðŸ‡´"},
            {name: "Ecuador", code: "+593", flag: "ðŸ‡ªðŸ‡¨"},
            {name: "Egypt", code: "+20", flag: "ðŸ‡ªðŸ‡¬"},
            {name: "El Salvador", code: "+503", flag: "ðŸ‡¸ðŸ‡»"},
            {name: "Equatorial Guinea", code: "+240", flag: "ðŸ‡¬ðŸ‡¶"},
            {name: "Eritrea", code: "+291", flag: "ðŸ‡ªðŸ‡·"},
            {name: "Estonia", code: "+372", flag: "ðŸ‡ªðŸ‡ª"},
            {name: "Ethiopia", code: "+251", flag: "ðŸ‡ªðŸ‡¹"},
            {name: "Fiji", code: "+679", flag: "ðŸ‡«ðŸ‡¯"},
            {name: "Finland", code: "+358", flag: "ðŸ‡«ðŸ‡®"},
            {name: "France", code: "+33", flag: "ðŸ‡«ðŸ‡·"},
            {name: "Gabon", code: "+241", flag: "ðŸ‡¬ðŸ‡¦"},
            {name: "Gambia", code: "+220", flag: "ðŸ‡¬ðŸ‡²"},
            {name: "Georgia", code: "+995", flag: "ðŸ‡¬ðŸ‡ª"},
            {name: "Germany", code: "+49", flag: "ðŸ‡©ðŸ‡ª"},
            {name: "Ghana", code: "+233", flag: "ðŸ‡¬ðŸ‡­"},
            {name: "Greece", code: "+30", flag: "ðŸ‡¬ðŸ‡·"},
            {name: "Guatemala", code: "+502", flag: "ðŸ‡¬ðŸ‡¹"},
            {name: "Guinea", code: "+224", flag: "ðŸ‡¬ðŸ‡³"},
            {name: "Guinea-Bissau", code: "+245", flag: "ðŸ‡¬ðŸ‡¼"},
            {name: "Guyana", code: "+592", flag: "ðŸ‡¬ðŸ‡¾"},
            {name: "Haiti", code: "+509", flag: "ðŸ‡­ðŸ‡¹"},
            {name: "Honduras", code: "+504", flag: "ðŸ‡­ðŸ‡³"},
            {name: "Hungary", code: "+36", flag: "ðŸ‡­ðŸ‡º"},
            {name: "Iceland", code: "+354", flag: "ðŸ‡®ðŸ‡¸"},
            {name: "India", code: "+91", flag: "ðŸ‡®ðŸ‡³"},
            {name: "Indonesia", code: "+62", flag: "ðŸ‡®ðŸ‡©"},
            {name: "Iran", code: "+98", flag: "ðŸ‡®ðŸ‡·"},
            {name: "Iraq", code: "+964", flag: "ðŸ‡®ðŸ‡¶"},
            {name: "Ireland", code: "+353", flag: "ðŸ‡®ðŸ‡ª"},
            {name: "Israel", code: "+972", flag: "ðŸ‡®ðŸ‡±"},
            {name: "Italy", code: "+39", flag: "ðŸ‡®ðŸ‡¹"},
            {name: "Jamaica", code: "+1876", flag: "ðŸ‡¯ðŸ‡²"},
            {name: "Japan", code: "+81", flag: "ðŸ‡¯ðŸ‡µ"},
            {name: "Jordan", code: "+962", flag: "ðŸ‡¯ðŸ‡´"},
            {name: "Kazakhstan", code: "+7", flag: "ðŸ‡°ðŸ‡¿"},
            {name: "Kenya", code: "+254", flag: "ðŸ‡°ðŸ‡ª"},
            {name: "Kuwait", code: "+965", flag: "ðŸ‡°ðŸ‡¼"},
            {name: "Kyrgyzstan", code: "+996", flag: "ðŸ‡°ðŸ‡¬"},
            {name: "Laos", code: "+856", flag: "ðŸ‡±ðŸ‡¦"},
            {name: "Latvia", code: "+371", flag: "ðŸ‡±ðŸ‡»"},
            {name: "Lebanon", code: "+961", flag: "ðŸ‡±ðŸ‡§"},
            {name: "Lesotho", code: "+266", flag: "ðŸ‡±ðŸ‡¸"},
            {name: "Liberia", code: "+231", flag: "ðŸ‡±ðŸ‡·"},
            {name: "Libya", code: "+218", flag: "ðŸ‡±ðŸ‡¾"},
            {name: "Lithuania", code: "+370", flag: "ðŸ‡±ðŸ‡¹"},
            {name: "Luxembourg", code: "+352", flag: "ðŸ‡±ðŸ‡º"},
            {name: "Madagascar", code: "+261", flag: "ðŸ‡²ðŸ‡¬"},
            {name: "Malawi", code: "+265", flag: "ðŸ‡²ðŸ‡¼"},
            {name: "Malaysia", code: "+60", flag: "ðŸ‡²ðŸ‡¾"},
            {name: "Maldives", code: "+960", flag: "ðŸ‡²ðŸ‡»"},
            {name: "Mali", code: "+223", flag: "ðŸ‡²ðŸ‡±"},
            {name: "Malta", code: "+356", flag: "ðŸ‡²ðŸ‡¹"},
            {name: "Mauritania", code: "+222", flag: "ðŸ‡²ðŸ‡·"},
            {name: "Mauritius", code: "+230", flag: "ðŸ‡²ðŸ‡º"},
            {name: "Mexico", code: "+52", flag: "ðŸ‡²ðŸ‡½"},
            {name: "Moldova", code: "+373", flag: "ðŸ‡²ðŸ‡©"},
            {name: "Monaco", code: "+377", flag: "ðŸ‡²ðŸ‡¨"},
            {name: "Mongolia", code: "+976", flag: "ðŸ‡²ðŸ‡³"},
            {name: "Montenegro", code: "+382", flag: "ðŸ‡²ðŸ‡ª"},
            {name: "Morocco", code: "+212", flag: "ðŸ‡²ðŸ‡¦"},
            {name: "Mozambique", code: "+258", flag: "ðŸ‡²ðŸ‡¿"},
            {name: "Myanmar", code: "+95", flag: "ðŸ‡²ðŸ‡²"},
            {name: "Namibia", code: "+264", flag: "ðŸ‡³ðŸ‡¦"},
            {name: "Nepal", code: "+977", flag: "ðŸ‡³ðŸ‡µ"},
            {name: "Netherlands", code: "+31", flag: "ðŸ‡³ðŸ‡±"},
            {name: "New Zealand", code: "+64", flag: "ðŸ‡³ðŸ‡¿"},
            {name: "Nicaragua", code: "+505", flag: "ðŸ‡³ðŸ‡®"},
            {name: "Niger", code: "+227", flag: "ðŸ‡³ðŸ‡ª"},
            {name: "Nigeria", code: "+234", flag: "ðŸ‡³ðŸ‡¬"},
            {name: "North Korea", code: "+850", flag: "ðŸ‡°ðŸ‡µ"},
            {name: "Norway", code: "+47", flag: "ðŸ‡³ðŸ‡´"},
            {name: "Oman", code: "+968", flag: "ðŸ‡´ðŸ‡²"},
            {name: "Pakistan", code: "+92", flag: "ðŸ‡µðŸ‡°"},
            {name: "Panama", code: "+507", flag: "ðŸ‡µðŸ‡¦"},
            {name: "Papua New Guinea", code: "+675", flag: "ðŸ‡µðŸ‡¬"},
            {name: "Paraguay", code: "+595", flag: "ðŸ‡µðŸ‡¾"},
            {name: "Peru", code: "+51", flag: "ðŸ‡µðŸ‡ª"},
            {name: "Philippines", code: "+63", flag: "ðŸ‡µðŸ‡­"},
            {name: "Poland", code: "+48", flag: "ðŸ‡µðŸ‡±"},
            {name: "Portugal", code: "+351", flag: "ðŸ‡µðŸ‡¹"},
            {name: "Qatar", code: "+974", flag: "ðŸ‡¶ðŸ‡¦"},
            {name: "Romania", code: "+40", flag: "ðŸ‡·ðŸ‡´"},
            {name: "Russia", code: "+7", flag: "ðŸ‡·ðŸ‡º"},
            {name: "Rwanda", code: "+250", flag: "ðŸ‡·ðŸ‡¼"},
            {name: "Saudi Arabia", code: "+966", flag: "ðŸ‡¸ðŸ‡¦"},
            {name: "Senegal", code: "+221", flag: "ðŸ‡¸ðŸ‡³"},
            {name: "Serbia", code: "+381", flag: "ðŸ‡·ðŸ‡¸"},
            {name: "Sierra Leone", code: "+232", flag: "ðŸ‡¸ðŸ‡±"},
            {name: "Singapore", code: "+65", flag: "ðŸ‡¸ðŸ‡¬"},
            {name: "Slovakia", code: "+421", flag: "ðŸ‡¸ðŸ‡°"},
            {name: "Slovenia", code: "+386", flag: "ðŸ‡¸ðŸ‡®"},
            {name: "Somalia", code: "+252", flag: "ðŸ‡¸ðŸ‡´"},
            {name: "South Africa", code: "+27", flag: "ðŸ‡¿ðŸ‡¦"},
            {name: "South Korea", code: "+82", flag: "ðŸ‡°ðŸ‡·"},
            {name: "Spain", code: "+34", flag: "ðŸ‡ªðŸ‡¸"},
            {name: "Sri Lanka", code: "+94", flag: "ðŸ‡±ðŸ‡°"},
            {name: "Sudan", code: "+249", flag: "ðŸ‡¸ðŸ‡©"},
            {name: "Suriname", code: "+597", flag: "ðŸ‡¸ðŸ‡·"},
            {name: "Sweden", code: "+46", flag: "ðŸ‡¸ðŸ‡ª"},
            {name: "Switzerland", code: "+41", flag: "ðŸ‡¨ðŸ‡­"},
            {name: "Syria", code: "+963", flag: "ðŸ‡¸ðŸ‡¾"},
            {name: "Taiwan", code: "+886", flag: "ðŸ‡¹ðŸ‡¼"},
            {name: "Tajikistan", code: "+992", flag: "ðŸ‡¹ðŸ‡¯"},
            {name: "Tanzania", code: "+255", flag: "ðŸ‡¹ðŸ‡¿"},
            {name: "Thailand", code: "+66", flag: "ðŸ‡¹ðŸ‡­"},
            {name: "Togo", code: "+228", flag: "ðŸ‡¹ðŸ‡¬"},
            {name: "Tunisia", code: "+216", flag: "ðŸ‡¹ðŸ‡³"},
            {name: "Turkey", code: "+90", flag: "ðŸ‡¹ðŸ‡·"},
            {name: "Turkmenistan", code: "+993", flag: "ðŸ‡¹ðŸ‡²"},
            {name: "Uganda", code: "+256", flag: "ðŸ‡ºðŸ‡¬"},
            {name: "Ukraine", code: "+380", flag: "ðŸ‡ºðŸ‡¦"},
            {name: "United Arab Emirates", code: "+971", flag: "ðŸ‡¦ðŸ‡ª"},
            {name: "United Kingdom", code: "+44", flag: "ðŸ‡¬ðŸ‡§"},
            {name: "United States", code: "+1", flag: "ðŸ‡ºðŸ‡¸"},
            {name: "Uruguay", code: "+598", flag: "ðŸ‡ºðŸ‡¾"},
            {name: "Uzbekistan", code: "+998", flag: "ðŸ‡ºðŸ‡¿"},
            {name: "Venezuela", code: "+58", flag: "ðŸ‡»ðŸ‡ª"},
            {name: "Vietnam", code: "+84", flag: "ðŸ‡»ðŸ‡³"},
            {name: "Yemen", code: "+967", flag: "ðŸ‡¾ðŸ‡ª"},
            {name: "Zambia", code: "+260", flag: "ðŸ‡¿ðŸ‡²"},
            {name: "Zimbabwe", code: "+263", flag: "ðŸ‡¿ðŸ‡¼"}
        ];

        let currentCountries = countries;

        // Initialize country dropdown
        function initCountryDropdown() {
            const countryOptions = document.getElementById('countryOptions');
            countryOptions.innerHTML = '';
            
            currentCountries.forEach((country, index) => {
                const option = document.createElement('div');
                option.className = 'country-option';
                option.innerHTML = `
                    <span class="country-flag">${country.flag}</span>
                    <span class="country-name">${country.name}</span>
                    <span class="country-code">${country.code}</span>
                `;
                option.onclick = () => selectCountry(country);
                countryOptions.appendChild(option);
            });
        }

        // Select country
        function selectCountry(country) {
            const dropdown = document.getElementById('countryDropdown');
            const countryCodeInput = document.getElementById('country_code');
            const countryNameInput = document.querySelector('input[name="country_name"]') || createHiddenInput('country_name');
            
            dropdown.innerHTML = `
                <span class="country-flag">${country.flag}</span>
                <span class="country-code">${country.code}</span>
                <i class="fas fa-chevron-down" style="margin-left: 5px; font-size: 0.8em;"></i>
            `;
            
            countryCodeInput.value = country.code;
            countryNameInput.value = country.name;
            
            // Close dropdown
            document.getElementById('countryList').classList.remove('show');
            dropdown.classList.remove('active');
            
            // Clear search
            document.getElementById('countrySearch').value = '';
            currentCountries = countries;
            initCountryDropdown();
        }

        // Create hidden input if it doesn't exist
        function createHiddenInput(name) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            document.getElementById('registerForm').appendChild(input);
            return input;
        }

        // Toggle country dropdown
        document.getElementById('countryDropdown').onclick = function(e) {
            e.stopPropagation();
            const dropdown = this;
            const countryList = document.getElementById('countryList');
            
            if (countryList.classList.contains('show')) {
                countryList.classList.remove('show');
                dropdown.classList.remove('active');
            } else {
                countryList.classList.add('show');
                dropdown.classList.add('active');
                document.getElementById('countrySearch').focus();
            }
        };

        // Search countries
        document.getElementById('countrySearch').oninput = function() {
            const searchTerm = this.value.toLowerCase();
            currentCountries = countries.filter(country => 
                country.name.toLowerCase().includes(searchTerm) ||
                country.code.includes(searchTerm)
            );
            initCountryDropdown();
        };

        // Close dropdown when clicking outside
        document.onclick = function(e) {
            if (!e.target.closest('.phone-input-wrapper')) {
                document.getElementById('countryList').classList.remove('show');
                document.getElementById('countryDropdown').classList.remove('active');
            }
        };

        // Password toggle function
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = field.nextElementSibling;
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Enhanced Referral code validation with real-time database checking
        // Enhanced Referral code validation with real-time database checking
let referralTimeout = null;
let lastValidatedCode = '';

document.getElementById('referral').oninput = function() {
    const referralCode = this.value.trim().toUpperCase();
    const referralInfo = document.getElementById('referralInfo');
    const referralMessage = document.getElementById('referralMessage');
    
    // Clear previous timeout
    if (referralTimeout) {
        clearTimeout(referralTimeout);
    }
    
    // Reset input styling
    this.classList.remove('valid', 'invalid');
    
    if (referralCode === '') {
        referralInfo.classList.remove('show');
        lastValidatedCode = '';
        return;
    }
    
    referralInfo.classList.add('show');
    
    // Check if it matches the expected format (DM + 4 digits)
    const referralPattern = /^DM\d{4}$/;
    
    if (!referralCode.startsWith('DM')) {
        referralMessage.innerHTML = '<i class="fas fa-times-circle"></i> Referral code must start with "DM"';
        referralMessage.className = 'referral-invalid';
        this.classList.add('invalid');
        return;
    }
    
    if (referralCode.length < 6) {
        const missingDigits = 6 - referralCode.length;
        referralMessage.innerHTML = `<i class="fas fa-exclamation-triangle"></i> Missing ${missingDigits} digit${missingDigits > 1 ? 's' : ''} (Format: DM + 4 digits)`;
        referralMessage.className = 'referral-invalid';
        this.classList.add('invalid');
        return;
    }
    
    if (referralCode.length > 6) {
        referralMessage.innerHTML = '<i class="fas fa-times-circle"></i> Referral code too long (Format: DM + 4 digits)';
        referralMessage.className = 'referral-invalid';
        this.classList.add('invalid');
        return;
    }
    
    if (!referralPattern.test(referralCode)) {
        referralMessage.innerHTML = '<i class="fas fa-times-circle"></i> Invalid format (Format: DM + 4 digits)';
        referralMessage.className = 'referral-invalid';
        this.classList.add('invalid');
        return;
    }
    
    // Don't validate again if it's the same code we just validated
    if (referralCode === lastValidatedCode) {
        return;
    }
    
    // Show loading state for valid format
    referralMessage.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying referral code...';
    referralMessage.className = '';
    
    // Debounce the API call
    referralTimeout = setTimeout(() => {
        validateReferralCode(referralCode);
    }, 800);
};

// Function to validate referral code against database
function validateReferralCode(referralCode) {
    const referralMessage = document.getElementById('referralMessage');
    const referralInput = document.getElementById('referral');
    
    // Create FormData for the request
    const formData = new FormData();
    formData.append('action', 'validate_referral');
    formData.append('referral_code', referralCode);
    
    // Make AJAX request to validate referral code
    fetch('validate_referral.php', {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        lastValidatedCode = referralCode; // Store the validated code
        
        if (data.valid) {
            referralMessage.innerHTML = `<i class="fas fa-check-circle"></i> Valid! Referred by: <strong>${data.referrer_name}</strong>`;
            referralMessage.className = 'referral-valid';
            referralInput.classList.remove('invalid');
            referralInput.classList.add('valid');
        } else {
            referralMessage.innerHTML = '<i class="fas fa-times-circle"></i> ' + (data.message || 'Referral code not found');
            referralMessage.className = 'referral-invalid';
            referralInput.classList.remove('valid');
            referralInput.classList.add('invalid');
        }
    })
    .catch(error => {
        console.error('Error validating referral code:', error);
        lastValidatedCode = ''; // Reset on error
        referralMessage.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Unable to verify code. Please check your connection and try again.';
        referralMessage.className = 'referral-invalid';
        referralInput.classList.remove('valid');
        referralInput.classList.add('invalid');
    });
}

// Auto-format referral code input
document.getElementById('referral').addEventListener('input', function(e) {
    let value = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
    
    // Ensure it starts with DM if user starts typing
    if (value.length > 0 && !value.startsWith('DM')) {
        if (value.length <= 2) {
            // If user is typing the first few characters, help them with DM
            const dm = 'DM';
            if (dm.startsWith(value)) {
                value = dm;
            } else {
                value = 'DM' + value;
            }
        } else {
            value = 'DM' + value;
        }
    }
    
    // Limit to 6 characters total (DM + 4 digits)
    if (value.length > 6) {
        value = value.substring(0, 6);
    }
    
    e.target.value = value;
});

// Alternative validation method for fallback
function validateReferralCodeFallback(referralCode) {
    const referralMessage = document.getElementById('referralMessage');
    const referralInput = document.getElementById('referral');
    
    // Use XMLHttpRequest as fallback
    const xhr = new XMLHttpRequest();
    xhr.open('POST', 'validate_referral.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                try {
                    const data = JSON.parse(xhr.responseText);
                    lastValidatedCode = referralCode;
                    
                    if (data.valid) {
                        referralMessage.innerHTML = `<i class="fas fa-check-circle"></i> Valid! Referred by: <strong>${data.referrer_name}</strong>`;
                        referralMessage.className = 'referral-valid';
                        referralInput.classList.remove('invalid');
                        referralInput.classList.add('valid');
                    } else {
                        referralMessage.innerHTML = '<i class="fas fa-times-circle"></i> ' + (data.message || 'Referral code not found');
                        referralMessage.className = 'referral-invalid';
                        referralInput.classList.remove('valid');
                        referralInput.classList.add('invalid');
                    }
                } catch (e) {
                    console.error('Error parsing JSON response:', e);
                    referralMessage.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Error validating code. Please try again.';
                    referralMessage.className = 'referral-invalid';
                    referralInput.classList.remove('valid');
                    referralInput.classList.add('invalid');
                }
            } else {
                console.error('HTTP Error:', xhr.status);
                referralMessage.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Connection error. Please try again.';
                referralMessage.className = 'referral-invalid';
                referralInput.classList.remove('valid');
                referralInput.classList.add('invalid');
            }
        }
    };
    
    const params = 'action=validate_referral&referral_code=' + encodeURIComponent(referralCode);
    xhr.send(params);
}

        // Auto-format referral code input
        document.getElementById('referral').addEventListener('input', function(e) {
            let value = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
            
            // Ensure it starts with DM if user starts typing
            if (value.length > 0 && !value.startsWith('DM')) {
                if (value.length <= 2) {
                    // If user is typing the first few characters, help them with DM
                    const dm = 'DM';
                    if (dm.startsWith(value)) {
                        value = dm;
                    } else {
                        value = 'DM' + value;
                    }
                } else {
                    value = 'DM' + value;
                }
            }
            
            // Limit to 6 characters total (DM + 4 digits)
            if (value.length > 6) {
                value = value.substring(0, 6);
            }
            
            e.target.value = value;
        });

        // Add visual feedback to input field
        document.getElementById('referral').addEventListener('input', function() {
            const referralCode = this.value.trim();
            
            // Remove existing classes
            this.classList.remove('valid', 'invalid');
            
            if (referralCode.length === 0) return;
            
            // Add class based on validation state
            setTimeout(() => {
                const referralMessage = document.getElementById('referralMessage');
                if (referralMessage.classList.contains('referral-valid')) {
                    this.classList.add('valid');
                } else if (referralMessage.classList.contains('referral-invalid')) {
                    this.classList.add('invalid');
                }
            }, 100);
        });

        // Form submission handling
        document.getElementById('registerForm').onsubmit = function(e) {
            const submitBtn = document.getElementById('submitBtn');
            const container = document.querySelector('.register-container');
            
            // Add loading state
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating Account...';
            container.classList.add('loading');
            
            // Don't prevent default - let the form submit normally
            // The loading state will be reset when the page reloads or redirects
        };

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            initCountryDropdown();
            
            // Auto-focus first input
            document.getElementById('name').focus();
        });

        // Phone number formatting (optional enhancement)
        // Phone number formatting with 10-digit validation - replace the existing phone input handler
document.getElementById('phone').oninput = function() {
    // Remove any non-digit characters
    let value = this.value.replace(/\D/g, '');
    
    // Limit to exactly 10 digits
    if (value.length > 10) {
        value = value.substring(0, 10);
    }
    
    this.value = value;
    
    // Visual feedback for validation
    if (value.length === 10) {
        this.style.borderColor = '#51cf66';
        this.style.boxShadow = '0 0 20px rgba(81, 207, 102, 0.3)';
    } else if (value.length > 0) {
        this.style.borderColor = '#ff6b6b';
        this.style.boxShadow = '0 0 20px rgba(255, 107, 107, 0.3)';
    } else {
        this.style.borderColor = '#404040';
        this.style.boxShadow = 'none';
    }
};

// Add form validation before submission
document.getElementById('registerForm').onsubmit = function(e) {
    const phone = document.getElementById('phone').value;
    
    // Check if phone is exactly 10 digits
    if (!/^\d{10}$/.test(phone)) {
        e.preventDefault();
        alert('Phone number must be exactly 10 digits');
        document.getElementById('phone').focus();
        return false;
    }
    
    const submitBtn = document.getElementById('submitBtn');
    const container = document.querySelector('.register-container');
    
    // Add loading state
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating Account...';
    container.classList.add('loading');
};

        // Password strength indicator (optional enhancement)
        document.getElementById('password').oninput = function() {
            const password = this.value;
            const confirmPassword = document.getElementById('confirm_password');
            
            // Check password match
            if (confirmPassword.value && password !== confirmPassword.value) {
                confirmPassword.style.borderColor = '#ff6b6b';
            } else if (confirmPassword.value) {
                confirmPassword.style.borderColor = '#51cf66';
            }
        };

        document.getElementById('confirm_password').oninput = function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            
            if (password && confirmPassword && password !== confirmPassword) {
                this.style.borderColor = '#ff6b6b';
            } else if (password && confirmPassword && password === confirmPassword) {
                this.style.borderColor = '#51cf66';
            } else {
                this.style.borderColor = '#404040';
            }
        };

        // Mobile navigation toggle
        document.querySelector('.mobile-nav__btn').addEventListener('click', function() {
            const menu = document.querySelector('.main-menu__list');
            menu.style.display = menu.style.display === 'flex' ? 'none' : 'flex';
            
            // Toggle hamburger animation
            this.classList.toggle('active');
        });

        // Prevent form resubmission on page reload
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
    </script>
</body>
</html>