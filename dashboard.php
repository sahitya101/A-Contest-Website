<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_email']) || empty($_SESSION['user_email'])) {
    // Redirect to login page if not logged in
    header("Location: login.php");
    exit();
}

// Get user email from session
$user_email = $_SESSION['user_email'];

// Optional: Get user details from database
require_once 'db.php';
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$user_email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        // User not found in database, destroy session and redirect
        session_destroy();
        header("Location: login.php");
        exit();
    }
    
    $user_name = $user['name'];
    $user_phone = $user['phone'];
    $user_id = $user['id']; // Get user ID for participation count
} catch (PDOException $e) {
    // Database error, redirect to login
    header("Location: login.php");
    exit();
}

$today = date('Y-m-d');

// Count upcoming contests

// Rewards count - Fixed query
try {
    $stmt = $pdo->query("SELECT COUNT(*) AS total FROM rewards");
    $rewardRow = $stmt->fetch(PDO::FETCH_ASSOC);
    $totalRewards = $rewardRow['total'] ?? 0;
} catch (PDOException $e) {
    $totalRewards = 0;
}

// Replace the existing offers count section (around line 52-62) with this:

// Offers count for this user - Fixed query
try {
    if ($user_id) {
        $stmt = $pdo->prepare("SELECT COUNT(*) AS total FROM offers 
                               WHERE ((type = 'user' AND user_id = :userId) OR type = 'all')
                                 AND valid_from <= CURDATE() AND valid_to >= CURDATE()");
        $stmt->execute(['userId' => $user_id]);
    } else {
        $stmt = $pdo->query("SELECT COUNT(*) AS total FROM offers 
                             WHERE type = 'all' 
                               AND valid_from <= CURDATE() AND valid_to >= CURDATE()");
    }
    $offerRow = $stmt->fetch(PDO::FETCH_ASSOC);
    $totalOffers = $offerRow['total'] ?? 0;
} catch (PDOException $e) {
    $totalOffers = 0;
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM contests");
$stmt->execute();
$totalContests = $stmt->fetchColumn();


// Count participated videos - join participants with contests to get contest_type
$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM participants p 
    JOIN contests c ON p.contest_id = c.id 
    WHERE p.user_id = ? AND c.contest_type = 'Video'
");
$stmt->execute([$user_id]);
$participatedVideos = $stmt->fetchColumn();

// Count participated photos - join participants with contests to get contest_type

$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM participants p 
    JOIN contests c ON p.contest_id = c.id 
    WHERE p.user_id = ? AND c.contest_type IN ('Photo', 'Video')
");
$stmt->execute([$user_id]);
$participatedPhotos = $stmt->fetchColumn();

// Get user wallet balance (total deposit)
$totalDeposit = 0.00;



try {
    $stmt = $pdo->prepare("SELECT total_deposit, total_withdrawal FROM user_balance_table WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $balanceResult = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($balanceResult) {
        $deposit = (float) $balanceResult['total_deposit'];
        $withdrawal = (float) $balanceResult['total_withdrawal'];
        $totalDeposit = $deposit - $withdrawal;
    }
} catch (PDOException $e) {
    // Optional: Log or handle the error
    $totalDeposit = 0.00;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Complete Profile</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #000000 0%, #1a1a1a 50%, #000000 100%);
            min-height: 100vh;
            color: #fff;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at 30% 20%, rgba(255, 215, 0, 0.1) 0%, transparent 50%),
                        radial-gradient(circle at 70% 80%, rgba(255, 215, 0, 0.05) 0%, transparent 50%);
            pointer-events: none;
            z-index: 1;
        }

        .dashboard-header {
            background: linear-gradient(90deg, #000000 0%, #1a1a1a 50%, #000000 100%);
            border-bottom: 3px solid #ffd700;
            padding: 20px 0;
            box-shadow: 0 4px 20px rgba(255, 215, 0, 0.3);
            position: relative;
            z-index: 2;
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 28px;
            font-weight: bold;
            color: #ffd700;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #ffd700, #ffed4e);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            font-weight: bold;
            color: #000;
            box-shadow: 0 4px 15px rgba(255, 215, 0, 0.4);
        }

        .user-details {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: bold;
            color: #ffd700;
            font-size: 16px;
        }

        .user-email {
            font-size: 12px;
            color: #ccc;
        }

        .logout-btn {
            background: transparent;
            border: 2px solid #ffd700;
            color: #ffd700;
            padding: 8px 16px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .logout-btn:hover {
            background: #ffd700;
            color: #000;
        }

        .main-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
            position: relative;
            z-index: 2;
        }

        .welcome-section {
            text-align: center;
            margin-bottom: 40px;
        }

        .welcome-title {
            font-size: 36px;
            margin-bottom: 10px;
            background: linear-gradient(45deg, #ffd700, #ffed4e);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }

        .welcome-subtitle {
            font-size: 18px;
            color: #ccc;
            margin-bottom: 30px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: linear-gradient(135deg, #1a1a1a 0%, #2a2a2a 100%);
            border: 2px solid #ffd700;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            box-shadow: 0 8px 25px rgba(255, 215, 0, 0.2);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(255, 215, 0, 0.3);
        }

        .stat-icon {
            font-size: 48px;
            margin-bottom: 15px;
            color: #ffd700;
        }

        .stat-value {
            font-size: 32px;
            font-weight: bold;
            color: #ffd700;
            margin-bottom: 10px;
        }

        .stat-label {
            font-size: 16px;
            color: #ccc;
        }

        .complete-profile-btn {
            background: linear-gradient(135deg, #ffd700, #ffed4e);
            color: #000;
            border: none;
            padding: 15px 40px;
            font-size: 18px;
            font-weight: bold;
            border-radius: 50px;
            cursor: pointer;
            box-shadow: 0 8px 25px rgba(255, 215, 0, 0.4);
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .complete-profile-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(255, 215, 0, 0.6);
        }

        .popup-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .popup-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .popup-content {
            background: linear-gradient(135deg, #1a1a1a 0%, #2a2a2a 100%);
            border: 3px solid #ffd700;
            border-radius: 20px;
            padding: 40px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 20px 60px rgba(255, 215, 0, 0.3);
            transform: scale(0.8);
            transition: transform 0.3s ease;
        }

        .popup-overlay.active .popup-content {
            transform: scale(1);
        }

        .popup-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .popup-title {
            font-size: 24px;
            color: #ffd700;
            margin-bottom: 10px;
        }

        .popup-subtitle {
            color: #ccc;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #ffd700;
            font-weight: 600;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid #333;
            border-radius: 8px;
            background: #0a0a0a;
            color: #fff;
            font-size: 16px;
            transition: border-color 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #ffd700;
            box-shadow: 0 0 10px rgba(255, 215, 0, 0.3);
        }

        .form-group select option {
            background: #0a0a0a;
            color: #fff;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 30px;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #ffd700, #ffed4e);
            color: #000;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(255, 215, 0, 0.4);
        }

        .btn-secondary {
            background: transparent;
            border: 2px solid #666;
            color: #ccc;
        }

        .btn-secondary:hover {
            border-color: #ffd700;
            color: #ffd700;
        }

        .close-btn {
            position: absolute;
            top: 15px;
            right: 20px;
            background: none;
            border: none;
            font-size: 24px;
            color: #ffd700;
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .close-btn:hover {
            color: #ffed4e;
        }

        .success-message {
            background: linear-gradient(135deg, #2a5934, #4a7c59);
            border: 2px solid #ffd700;
            color: #fff;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 600;
        }

        .error-message {
            background: linear-gradient(135deg, #5a2d2d, #7a4a4a);
            border: 2px solid #ff6b6b;
            color: #fff;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 600;
        }

        .profile-completed {
            background: linear-gradient(135deg, #1a1a1a 0%, #2a2a2a 100%);
            border: 2px solid #ffd700;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            box-shadow: 0 8px 25px rgba(255, 215, 0, 0.2);
            margin-top: 20px;
        }

        .profile-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .profile-item {
            background: #0a0a0a;
            padding: 15px;
            border-radius: 10px;
            border-left: 4px solid #ffd700;
        }

        .profile-item-label {
            color: #ffd700;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .profile-item-value {
            color: #fff;
            font-size: 16px;
        }

        .profile-action-section {
            text-align: center;
            margin-top: 30px;
        }

        .edit-profile-btn {
            background: transparent;
            border: 2px solid #ffd700;
            color: #ffd700;
            padding: 12px 30px;
            font-size: 16px;
            font-weight: bold;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .edit-profile-btn:hover {
            background: #ffd700;
            color: #000;
            transform: translateY(-2px);
        }

        .loading {
            opacity: 0.6;
            pointer-events: none;
        }

        .loading-spinner {
            border: 3px solid #333;
            border-top: 3px solid #ffd700;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            animation: spin 1s linear infinite;
            display: inline-block;
            margin-right: 10px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Coming Soon Popup Styles */
        .coming-soon-popup {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1001;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .coming-soon-popup.active {
            opacity: 1;
            visibility: visible;
        }

        .coming-soon-content {
            background: linear-gradient(135deg, #1a1a1a 0%, #2a2a2a 100%);
            border: 3px solid #ffd700;
            border-radius: 20px;
            padding: 40px;
            width: 90%;
            max-width: 400px;
            text-align: center;
            box-shadow: 0 20px 60px rgba(255, 215, 0, 0.3);
            transform: scale(0.8);
            transition: transform 0.3s ease;
            position: relative;
        }

        .coming-soon-popup.active .coming-soon-content {
            transform: scale(1);
        }

        .coming-soon-icon {
            font-size: 60px;
            margin-bottom: 20px;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }

        .coming-soon-title {
            font-size: 24px;
            color: #ffd700;
            margin-bottom: 15px;
            font-weight: bold;
        }

        .coming-soon-message {
            color: #ccc;
            font-size: 16px;
            margin-bottom: 25px;
            line-height: 1.5;
        }

        .coming-soon-btn {
            background: linear-gradient(135deg, #ffd700, #ffed4e);
            color: #000;
            border: none;
            padding: 12px 30px;
            font-size: 16px;
            font-weight: bold;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .coming-soon-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(255, 215, 0, 0.4);
        }

        .coming-soon-close {
            position: absolute;
            top: 15px;
            right: 20px;
            background: none;
            border: none;
            font-size: 24px;
            color: #ffd700;
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .coming-soon-close:hover {
            color: #ffed4e;
        }

        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 15px;
            }
            
            .welcome-title {
                font-size: 28px;
            }
            
            .popup-content {
                margin: 20px;
            }

            .coming-soon-content {
                margin: 20px;
            }
        }
        
        /* Make the overlay cover the screen */
.profile-popup-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0,0,0,0.5);
  display: flex; /* for centering */
  align-items: center;
  justify-content: center;
  z-index: 9999;
}

/* The actual popup box */
.profile-popup-content {
  background: #000000;
  width: 90%;
  max-width: 500px;
  max-height: 80vh;  /* limit height */
  overflow-y: auto;  /* scroll if needed */
  padding: 20px;
  border-radius: 8px;
}

    </style>
</head>
<body>
    <div class="dashboard-header">
        <div class="header-content">
            <div class="logo">✨ Dashboard</div>
            <div class="user-info">
                <div class="user-avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
                <div class="user-details">
                    <div class="user-name"><?php echo htmlspecialchars($user_name); ?></div>
                    <div class="user-email"><?php echo htmlspecialchars($user_email); ?></div>
                </div>
                
                <a href="logout.php" class="logout-btn">Logout</a>
                <a href="index.php" class="logout-btn">Home</a>
            </div>
        </div>
    </div>

    <div class="main-content">
        <div class="welcome-section">
         <h1 class="welcome-title">Welcome <?php echo htmlspecialchars(explode(' ', $user_name)[0]); ?>!</h1>
            <p class="welcome-subtitle">Manage your content and grow your audience</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card" onclick="window.location.href='upcoming_contests.php'">
                <div class="stat-icon">🏆</div>
                <div class="stat-value"><?= $totalContests ?></div>
                <div class="stat-label">Contests</div>
            </div>

            <div class="stat-card" onclick="window.location.href='participants.php'">
                <div class="stat-icon">👥</div>
                <div class="stat-value"><?= $participatedPhotos ?></div>
                <div class="stat-label">My Contests</div>
            </div>

            <div class="stat-card" onclick="window.location.href='Rewards.php'">
                <div class="stat-icon">🎁</div>
                <div class="stat-value"><?= $totalRewards ?></div>
                <div class="stat-label">Rewards</div>
            </div>
            
            <div class="stat-card" onclick="window.location.href='Offers.php'">
                <div class="stat-icon">💰</div>
                <div class="stat-value"><?= $totalOffers ?></div>
                <div class="stat-label">Offers</div>
            </div>

        </div>

        <!-- Complete Profile Button (Only shown when profile is not completed) -->
        <div id="profileIncomplete" class="profile-action-section">
            <button class="complete-profile-btn" onclick="openProfilePopup()">
                Complete Your Profile
            </button>
        </div>

        <!-- Profile Completed Section (Hidden by default) -->
        <div id="profileCompleted" class="profile-completed" style="display: none;">
            <h2 style="color: #ffd700; margin-bottom: 20px;">🎉 Profile Information</h2>
            <div class="profile-info">
                <div class="profile-item">
                    <div class="profile-item-label">YouTube Channel</div>
                    <div class="profile-item-value" id="displayChannel">-</div>
                </div>
                <div class="profile-item">
                    <div class="profile-item-label">Instagram Channel</div>
                    <div class="profile-item-value" id="displayChannel1">-</div>
                </div>
                <div class="profile-item">
                    <div class="profile-item-label">Facebook Channel</div>
                    <div class="profile-item-value" id="displayChannel2">-</div>
                </div>
                <div class="profile-item">
                    <div class="profile-item-label">Age</div>
                    <div class="profile-item-value" id="displayAge">-</div>
                </div>
                <div class="profile-item">
                    <div class="profile-item-label">Gender</div>
                    <div class="profile-item-value" id="displayGender">-</div>
                </div>
                <div class="profile-item">
                    <div class="profile-item-label">Interest</div>
                    <div class="profile-item-value" id="displayInterest">-</div>
                </div>
                <div class="profile-item">
                    <div class="profile-item-label">Created Date</div>
                    <div class="profile-item-value" id="displayCreated">-</div>
                </div>
            </div>
            <div class="profile-action-section">
                <button class="edit-profile-btn" onclick="openProfilePopup()">
                    Edit Profile
                </button>
            </div>
        </div>
    </div>

    <!-- Profile Popup Overlay -->
    <div id="profilePopup" class="popup-overlay">
        <div class="popup-content">
            <button class="close-btn" onclick="closeProfilePopup()">&times;</button>
            <div class="popup-header">
                <h2 class="popup-title">Complete Your Profile</h2>
                <p class="popup-subtitle">Fill in the details to personalize your experience</p>
            </div>

            <div id="successMessage" class="success-message" style="display: none;"></div>
            <div id="errorMessage" class="error-message" style="display: none;"></div>
<div class="profile-popup-overlay">
  <div class="profile-popup-content">
            <!-- Updated form section without platform field -->
<!-- Updated form section with optional social media fields -->
<form id="profileForm">
    <div class="form-group">
        <label for="youtube_channel">YouTube Channel (Optional)</label>
        <input type="text" id="youtube_channel" name="youtube_channel" 
               placeholder="Enter your YouTube channel name (optional)">
    </div>
    
    <div class="form-group">
        <label for="instagram_channel">Instagram Channel (Optional)</label>
        <input type="text" id="instagram_channel" name="instagram_channel" 
               placeholder="Enter your Instagram username (optional)">
    </div>
    
    <div class="form-group">
        <label for="facebook_channel">Facebook Channel (Optional)</label>
        <input type="text" id="facebook_channel" name="facebook_channel" 
               placeholder="Enter your Facebook page name (optional)">
    </div>

    <div class="form-group">
        <label for="age">Age *</label>
        <input type="number" id="age" name="age" min="10" max="100" required>
    </div>

    <div class="form-group">
        <label for="gender">Gender *</label>
        <select id="gender" name="gender" required>
            <option value="">-- Select Gender --</option>
            <option value="male">Male</option>
            <option value="female">Female</option>
        </select>
    </div>

    <div class="form-group">
        <label for="interest">Interest *</label>
        <select id="interest" name="interest" required>
            <option value="">-- Select Interest --</option>
            <option value="Music">Music</option>
            <option value="Dance">Dance</option>
            <option value="Photography">Photography</option>
        </select>
    </div>

    <div class="form-actions">
        <button type="button" class="btn btn-secondary" onclick="closeProfilePopup()">Cancel</button>
        <button type="submit" class="btn btn-primary" id="submitBtn">
            <span class="loading-spinner" id="loadingSpinner" style="display: none;"></span>
            <span id="submitText">Submit Profile</span>
        </button>
    </div>
</form>
              </div>
    </div>
        </div>
    </div>

    <!-- Coming Soon Popup -->
    <div id="comingSoonPopup" class="coming-soon-popup">
        <div class="coming-soon-content">
            <button class="coming-soon-close" onclick="closeComingSoon()">&times;</button>
            <div class="coming-soon-icon" id="comingSoonIcon">🚀</div>
            <h2 class="coming-soon-title" id="comingSoonTitle">Coming Soon!</h2>
            <p class="coming-soon-message" id="comingSoonMessage">This feature is under development and will be available soon. Stay tuned for updates!</p>
            <button class="coming-soon-btn" onclick="closeComingSoon()">Got It!</button>
        </div>
    </div>

    <script>
        // User email from PHP session
        const USER_EMAIL = '<?php echo htmlspecialchars($user_email); ?>';
    
    // Profile state
    let profileCompleted = false;
    let profileData = null;
    let profileId = null;

    // Initialize dashboard
    function initializeDashboard() {
        checkExistingProfile();
    }

    // Check if user already has a profile
    function checkExistingProfile() {
        fetch('profile_Handler.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'get_profile',
                user_email: USER_EMAIL
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.profile) {
                profileCompleted = true;
                profileData = data.profile;
                profileId = data.profile.id;
                showProfileCompleted();
            } else {
                profileCompleted = false;
                showProfileIncomplete();
            }
        })
        .catch(error => {
            console.error('Error checking profile:', error);
            showProfileIncomplete();
        });
    }

    function showProfileCompleted() {
        document.getElementById('profileIncomplete').style.display = 'none';
        document.getElementById('profileCompleted').style.display = 'block';
        updateProfileDisplay();
    }

    function showProfileIncomplete() {
        document.getElementById('profileIncomplete').style.display = 'block';
        document.getElementById('profileCompleted').style.display = 'none';
    }

    function updateProfileDisplay() {
        if (profileData) {
            document.getElementById('displayChannel').textContent = profileData.youtube_channel || '-';
            document.getElementById('displayChannel1').textContent = profileData.instagram_channel || '-';
            document.getElementById('displayChannel2').textContent = profileData.facebook_channel || '-';
            document.getElementById('displayAge').textContent = profileData.age || '-';
            document.getElementById('displayGender').textContent = profileData.gender || '-';
            document.getElementById('displayInterest').textContent = profileData.interest || '-';
            document.getElementById('displayCreated').textContent = profileData.created_at ? 
                new Date(profileData.created_at).toLocaleDateString() : '-';
        }
    }

    function openProfilePopup() {
        // If editing existing profile, populate the form
        if (profileCompleted && profileData) {
            document.getElementById('youtube_channel').value = profileData.youtube_channel || '';
            document.getElementById('instagram_channel').value = profileData.instagram_channel || '';
            document.getElementById('facebook_channel').value = profileData.facebook_channel || '';
            document.getElementById('age').value = profileData.age || '';
            document.getElementById('gender').value = profileData.gender || '';
            document.getElementById('interest').value = profileData.interest || '';
            
            document.querySelector('.popup-title').textContent = 'Edit Your Profile';
            document.getElementById('submitText').textContent = 'Update Profile';
        } else {
            // Clear form for new profile
            document.getElementById('profileForm').reset();
            document.querySelector('.popup-title').textContent = 'Complete Your Profile';
            document.getElementById('submitText').textContent = 'Submit Profile';
        }
        
        hideMessages();
        document.getElementById('profilePopup').classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeProfilePopup() {
        document.getElementById('profilePopup').classList.remove('active');
        document.body.style.overflow = 'auto';
        hideMessages();
    }

    function hideMessages() {
        document.getElementById('successMessage').style.display = 'none';
        document.getElementById('errorMessage').style.display = 'none';
    }

    function showSuccessMessage(message) {
        const successDiv = document.getElementById('successMessage');
        successDiv.textContent = message;
        successDiv.style.display = 'block';
        document.getElementById('errorMessage').style.display = 'none';
    }

    function showErrorMessage(message) {
        const errorDiv = document.getElementById('errorMessage');
        errorDiv.textContent = message;
        errorDiv.style.display = 'block';
        document.getElementById('successMessage').style.display = 'none';
    }

    function setLoading(loading) {
        const submitBtn = document.getElementById('submitBtn');
        const loadingSpinner = document.getElementById('loadingSpinner');
        const submitText = document.getElementById('submitText');
        
        if (loading) {
            submitBtn.classList.add('loading');
            loadingSpinner.style.display = 'inline-block';
            submitText.textContent = 'Processing...';
            submitBtn.disabled = true;
        } else {
            submitBtn.classList.remove('loading');
            loadingSpinner.style.display = 'none';
            submitText.textContent = profileCompleted ? 'Update Profile' : 'Submit Profile';
            submitBtn.disabled = false;
        }
    }

    // Handle profile form submission
    document.getElementById('profileForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const profileInfo = {
            action: profileCompleted ? 'update_profile' : 'create_profile',
            user_email: USER_EMAIL,
            youtube_channel: formData.get('youtube_channel'),
            instagram_channel: formData.get('instagram_channel'),
            facebook_channel: formData.get('facebook_channel'),
            age: formData.get('age'),
            gender: formData.get('gender'),
            interest: formData.get('interest')
        };

        // Add profile ID for updates
        if (profileCompleted && profileId) {
            profileInfo.profile_id = profileId;
        }

        setLoading(true);
        hideMessages();

        fetch('profile_Handler.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(profileInfo)
        })
        .then(response => response.json())
        .then(data => {
            setLoading(false);
            
            if (data.success) {
                const message = profileCompleted ? 
                    'Profile updated successfully!' : 
                    'Profile completed successfully!';
                showSuccessMessage(message);
                
                // Update local data
                profileCompleted = true;
                profileData = {
                    ...profileInfo,
                    id: data.profile_id || profileId,
                    created_at: data.created_at || profileData?.created_at
                };
                profileId = profileData.id;
                
                // Close popup after delay and update display
                setTimeout(() => {
                    closeProfilePopup();
                    showProfileCompleted();
                }, 1500);
                
            } else {
                showErrorMessage(data.message || 'An error occurred. Please try again.');
            }
        })
        .catch(error => {
            setLoading(false);
            console.error('Error:', error);
            showErrorMessage('Network error. Please check your connection and try again.');
        });
    });

    // Coming Soon functionality
    function showComingSoon(icon, feature) {
        document.getElementById('comingSoonIcon').textContent = icon;
        document.getElementById('comingSoonTitle').textContent = `${feature} Coming Soon!`;
        document.getElementById('comingSoonMessage').textContent = 
            `The ${feature} feature is under development and will be available soon. Stay tuned for updates!`;
        document.getElementById('comingSoonPopup').classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeComingSoon() {
        document.getElementById('comingSoonPopup').classList.remove('active');
        document.body.style.overflow = 'auto';
    }

    // Close popups when clicking outside
    document.getElementById('profilePopup').addEventListener('click', function(e) {
        if (e.target === this) {
            closeProfilePopup();
        }
    });

    document.getElementById('comingSoonPopup').addEventListener('click', function(e) {
        if (e.target === this) {
            closeComingSoon();
        }
    });

    // Close popups with Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeProfilePopup();
            closeComingSoon();
        }
    });

    // Initialize dashboard when page loads
    document.addEventListener('DOMContentLoaded', function() {
        initializeDashboard();
    });

    // Handle browser back/forward buttons
    window.addEventListener('popstate', function(e) {
        closeProfilePopup();
        closeComingSoon();
    });

    // Prevent form submission on Enter key in input fields (except submit button)
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' && e.target.tagName !== 'BUTTON' && e.target.type !== 'submit') {
            e.preventDefault();
        }
    });
    </script>
    
</body>
</html>