<?php
// Start output buffering to catch any unwanted output
ob_start();

// Error handling
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Set headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Database configuration
$host = 'localhost';
$dbname = 'latestapp';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Clear any output buffer
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['action'])) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$action = $input['action'];

// Clear output buffer before processing
ob_end_clean();

switch ($action) {
    case 'get_profile':
        getProfile($pdo, $input);
        break;
    case 'create_profile':
        createProfile($pdo, $input);
        break;
    case 'update_profile':
        updateProfile($pdo, $input);
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function getProfile($pdo, $input) {
    if (!isset($input['user_email'])) {
        echo json_encode(['success' => false, 'message' => 'User email is required']);
        return;
    }
    
    $userEmail = $input['user_email'];
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM user_profiles WHERE user_email = ? ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$userEmail]);
        $profile = $stmt->fetch();
        
        if ($profile) {
            echo json_encode(['success' => true, 'profile' => $profile]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Profile not found']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function createProfile($pdo, $input) {
    // Only these fields are required - social media fields are now optional
    $requiredFields = ['user_email', 'age', 'gender', 'interest'];
    
    foreach ($requiredFields as $field) {
        if (!isset($input[$field]) || empty(trim($input[$field]))) {
            echo json_encode(['success' => false, 'message' => ucfirst(str_replace('_', ' ', $field)) . ' is required']);
            return;
        }
    }
    
    // Validate age
    $age = intval($input['age']);
    if ($age < 10 || $age > 100) {
        echo json_encode(['success' => false, 'message' => 'Age must be between 10 and 100']);
        return;
    }
    
    // Validate gender
    $validGenders = ['male', 'female'];
    if (!in_array(strtolower($input['gender']), $validGenders)) {
        echo json_encode(['success' => false, 'message' => 'Invalid gender value']);
        return;
    }
    
    // Validate interest
    $validInterests = ['Music', 'Dance', 'Photography'];
    if (!in_array($input['interest'], $validInterests)) {
        echo json_encode(['success' => false, 'message' => 'Invalid interest value']);
        return;
    }
    
    $userEmail = trim($input['user_email']);
    // Social media channels are optional - use empty string if not provided
    $youtubeChannel = isset($input['youtube_channel']) ? trim($input['youtube_channel']) : '';
    $instagramChannel = isset($input['instagram_channel']) ? trim($input['instagram_channel']) : '';
    $facebookChannel = isset($input['facebook_channel']) ? trim($input['facebook_channel']) : '';
    $gender = strtolower(trim($input['gender']));
    $interest = trim($input['interest']);
    
    try {
        // Check if user already has a profile
        $checkStmt = $pdo->prepare("SELECT id FROM user_profiles WHERE user_email = ?");
        $checkStmt->execute([$userEmail]);
        
        if ($checkStmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Profile already exists. Use update instead.']);
            return;
        }
        
        // Insert new profile with all three channels (social media fields can be empty)
        $stmt = $pdo->prepare("INSERT INTO user_profiles (user_email, youtube_channel, instagram_channel, facebook_channel, age, gender, interest, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        $result = $stmt->execute([$userEmail, $youtubeChannel, $instagramChannel, $facebookChannel, $age, $gender, $interest]);
        
        if ($result) {
            // Get the created profile
            $profileId = $pdo->lastInsertId();
            $getStmt = $pdo->prepare("SELECT * FROM user_profiles WHERE id = ?");
            $getStmt->execute([$profileId]);
            $profile = $getStmt->fetch();
            
            echo json_encode([
                'success' => true, 
                'message' => 'Profile created successfully', 
                'profile' => $profile,
                'profile_id' => $profileId
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to create profile']);
        }
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function updateProfile($pdo, $input) {
    // Only these fields are required for updates - social media fields are optional
    $requiredFields = ['user_email', 'age', 'gender', 'interest', 'profile_id'];
    
    foreach ($requiredFields as $field) {
        if (!isset($input[$field]) || ($field !== 'profile_id' && empty(trim($input[$field])))) {
            echo json_encode(['success' => false, 'message' => ucfirst(str_replace('_', ' ', $field)) . ' is required']);
            return;
        }
    }
    
    // Validate age
    $age = intval($input['age']);
    if ($age < 10 || $age > 100) {
        echo json_encode(['success' => false, 'message' => 'Age must be between 10 and 100']);
        return;
    }
    
    // Validate gender
    $validGenders = ['male', 'female'];
    if (!in_array(strtolower($input['gender']), $validGenders)) {
        echo json_encode(['success' => false, 'message' => 'Invalid gender value']);
        return;
    }
    
    // Validate interest
    $validInterests = ['Music', 'Dance', 'Photography'];
    if (!in_array($input['interest'], $validInterests)) {
        echo json_encode(['success' => false, 'message' => 'Invalid interest value']);
        return;
    }
    
    $profileId = intval($input['profile_id']);
    $userEmail = trim($input['user_email']);
    // Social media channels are optional - use empty string if not provided
    $youtubeChannel = isset($input['youtube_channel']) ? trim($input['youtube_channel']) : '';
    $instagramChannel = isset($input['instagram_channel']) ? trim($input['instagram_channel']) : '';
    $facebookChannel = isset($input['facebook_channel']) ? trim($input['facebook_channel']) : '';
    $gender = strtolower(trim($input['gender']));
    $interest = trim($input['interest']);
    
    try {
        // Check if profile exists and belongs to user
        $checkStmt = $pdo->prepare("SELECT id FROM user_profiles WHERE id = ? AND user_email = ?");
        $checkStmt->execute([$profileId, $userEmail]);
        
        if (!$checkStmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Profile not found or access denied']);
            return;
        }
        
        // Update profile with all three channels (social media fields can be empty)
        $stmt = $pdo->prepare("UPDATE user_profiles SET youtube_channel = ?, instagram_channel = ?, facebook_channel = ?, age = ?, gender = ?, interest = ? WHERE id = ? AND user_email = ?");
        $result = $stmt->execute([$youtubeChannel, $instagramChannel, $facebookChannel, $age, $gender, $interest, $profileId, $userEmail]);
        
        if ($result) {
            // Get the updated profile
            $getStmt = $pdo->prepare("SELECT * FROM user_profiles WHERE id = ?");
            $getStmt->execute([$profileId]);
            $profile = $getStmt->fetch();
            
            echo json_encode([
                'success' => true, 
                'message' => 'Profile updated successfully', 
                'profile' => $profile
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update profile']);
        }
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
?>