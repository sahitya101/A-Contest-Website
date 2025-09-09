<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Enable error reporting for debugging (temporarily enable for troubleshooting)
error_reporting(E_ALL);
ini_set('display_errors', 0);

try {
    // Check if db.php exists and is readable
    if (!file_exists('db.php')) {
        throw new Exception('Database configuration file not found');
    }
    
    require_once 'db.php';
    
    // Check if PDO connection exists
    if (!isset($pdo) || !$pdo instanceof PDO) {
        throw new Exception('Database connection not established');
    }
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Only POST method allowed');
    }
    
    if (!isset($_POST['action']) || $_POST['action'] !== 'validate_referral') {
        throw new Exception('Invalid action');
    }
    
    if (!isset($_POST['referral_code']) || empty(trim($_POST['referral_code']))) {
        echo json_encode([
            'valid' => false,
            'message' => 'Referral code is required'
        ]);
        exit;
    }
    
    $referralCode = trim(strtoupper($_POST['referral_code']));
    
    // Validate referral code format
    if (!preg_match('/^DM\d{4}$/', $referralCode)) {
        echo json_encode([
            'valid' => false,
            'message' => 'Invalid referral code format'
        ]);
        exit;
    }
    
    // Test database connection first
    $testStmt = $pdo->query("SELECT 1");
    if (!$testStmt) {
        throw new Exception('Database connection test failed');
    }
    
    // Check if referral code exists in database (removed status condition for now)
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE referral_id = ? LIMIT 1");
    
    if (!$stmt) {
        throw new Exception('Failed to prepare database statement');
    }
    
    $executed = $stmt->execute([$referralCode]);
    
    if (!$executed) {
        $errorInfo = $stmt->errorInfo();
        throw new Exception('Query execution failed: ' . $errorInfo[2]);
    }
    
    $referrer = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($referrer && !empty($referrer['name'])) {
        echo json_encode([
            'valid' => true,
            'referrer_id' => $referrer['id'],
            'referrer_name' => htmlspecialchars($referrer['name'], ENT_QUOTES, 'UTF-8'),
            'message' => 'Valid referral code'
        ]);
    } else {
        echo json_encode([
            'valid' => false,
            'message' => 'Referral code not found'
        ]);
    }
    
} catch (PDOException $e) {
    error_log('PDO Error in validate_referral.php: ' . $e->getMessage());
    echo json_encode([
        'valid' => false,
        'message' => 'Database connection error: ' . $e->getMessage(),
        'debug' => true
    ]);
} catch (Exception $e) {
    error_log('General Error in validate_referral.php: ' . $e->getMessage());
    echo json_encode([
        'valid' => false,
        'message' => $e->getMessage(),
        'debug' => true
    ]);
}
?>