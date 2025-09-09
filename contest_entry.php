<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_email'])) {
    header('Location: login.php');
    exit();
}

$userEmail = $_SESSION['user_email'];

// Get user ID
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$userEmail]);
$user = $stmt->fetch();

if (!$user) {
    die("User not found.");
}
$userId = $user['id'];

// Validate and fetch contest
$contestId = $_GET['contest_id'] ?? null;
if (!$contestId || !is_numeric($contestId)) {
    die("Invalid contest.");
}

$stmt = $pdo->prepare("SELECT * FROM contests WHERE id = ?");
$stmt->execute([$contestId]);
$contest = $stmt->fetch();

if (!$contest) {
    die("Contest not found.");
}

// Check if already submitted
$stmt = $pdo->prepare("SELECT id FROM participants WHERE user_id = ? AND contest_id = ?");
$stmt->execute([$userId, $contestId]);
$alreadySubmitted = $stmt->fetch();

if ($alreadySubmitted) {
    die("❌ You have already submitted to this contest.");
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uploadContent = '';
    $now = date('Y-m-d H:i:s');

    if ($contest['contest_type'] === 'Photo') {
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
            $uploadDir = 'uploads/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $fileName = time() . '_' . basename($_FILES['photo']['name']);
            $filePath = $uploadDir . $fileName;

            if (move_uploaded_file($_FILES['photo']['tmp_name'], $filePath)) {
                $uploadContent = $filePath;
            } else {
                $error = "Failed to upload photo.";
            }
        } else {
            $error = "Please upload a photo.";
        }
    } elseif ($contest['contest_type'] === 'Video') {
        $channel = $_POST['channel'] ?? '';
        $link = trim($_POST['link'] ?? '');
        if (empty($channel) || empty($link)) {
            $error = "Please provide both channel and video link.";
        } else {
            $uploadContent = $channel . ': ' . $link;
        }
    }

    // Insert into participants
    if (!$error) {
        $stmt = $pdo->prepare("INSERT INTO participants (user_id, contest_id, contest_name, uploaded_video, submitted_at, created_at, updated_at)
                               VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $userId,
            $contestId,
            $contest['contest_name'],
            $uploadContent,
            $now,
            $now,
            $now
        ]);
        $success = "✅ Submission successful!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enter Contest - <?= htmlspecialchars($contest['contest_name']) ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #000000 0%, #1a1a1a 25%, #000000 50%, #2d2d2d 75%, #000000 100%);
            min-height: 100vh;
            color: #fff;
            padding: 20px;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            background: rgba(0, 0, 0, 0.8);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.5);
            border: 2px solid #d4af37;
            position: relative;
            overflow: hidden;
        }

        .container::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(212, 175, 55, 0.1) 0%, transparent 70%);
            animation: shimmer 8s linear infinite;
            pointer-events: none;
        }

        @keyframes shimmer {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
            position: relative;
            z-index: 1;
        }

        .header h2 {
            font-size: 2.5em;
            background: linear-gradient(45deg, #d4af37, #f4d03f, #d4af37);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: 0 0 20px rgba(212, 175, 55, 0.3);
            margin-bottom: 10px;
            font-weight: 700;
        }

        .contest-type {
            display: inline-block;
            background: linear-gradient(45deg, #d4af37, #f4d03f);
            color: #000;
            padding: 8px 20px;
            border-radius: 25px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 0.9em;
            box-shadow: 0 4px 15px rgba(212, 175, 55, 0.3);
        }

        .message {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            font-weight: 500;
            text-align: center;
            position: relative;
            z-index: 1;
        }

        .error {
            background: rgba(220, 53, 69, 0.2);
            border: 1px solid #dc3545;
            color: #ff6b6b;
        }

        .success {
            background: rgba(40, 167, 69, 0.2);
            border: 1px solid #28a745;
            color: #6bcf7f;
        }

        .form-container {
            position: relative;
            z-index: 1;
        }

        .form-group {
            margin-bottom: 30px;
        }

        label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: #d4af37;
            font-size: 1.1em;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        input[type="file"],
        input[type="url"],
        select {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid #d4af37;
            border-radius: 10px;
            background: rgba(0, 0, 0, 0.6);
            color: #fff;
            font-size: 1em;
            transition: all 0.3s ease;
        }

        input[type="file"]:focus,
        input[type="url"]:focus,
        select:focus {
            outline: none;
            border-color: #f4d03f;
            box-shadow: 0 0 15px rgba(212, 175, 55, 0.5);
            background: rgba(0, 0, 0, 0.8);
        }

        input[type="url"] {
            font-family: 'Courier New', monospace;
        }

        select {
            cursor: pointer;
        }

        select option {
            background: #000;
            color: #d4af37;
            padding: 10px;
        }

        .submit-btn {
            width: 100%;
            padding: 18px;
            background: linear-gradient(45deg, #d4af37, #f4d03f, #d4af37);
            color: #000;
            border: none;
            border-radius: 12px;
            font-size: 1.2em;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 8px 25px rgba(212, 175, 55, 0.3);
            margin-top: 20px;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 35px rgba(212, 175, 55, 0.5);
            background: linear-gradient(45deg, #f4d03f, #d4af37, #f4d03f);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        .back-link {
            display: inline-block;
            margin-top: 30px;
            color: #d4af37;
            text-decoration: none;
            font-weight: 600;
            font-size: 1.1em;
            padding: 12px 25px;
            border: 2px solid #d4af37;
            border-radius: 8px;
            transition: all 0.3s ease;
            background: rgba(0, 0, 0, 0.5);
        }

        .back-link:hover {
            background: rgba(212, 175, 55, 0.2);
            transform: translateX(-5px);
            box-shadow: 0 5px 15px rgba(212, 175, 55, 0.3);
        }

        .success-actions {
            text-align: center;
            margin-top: 30px;
        }

        .success-actions .back-link {
            background: linear-gradient(45deg, #28a745, #32cd32);
            color: #000;
            border: none;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .success-actions .back-link:hover {
            background: linear-gradient(45deg, #32cd32, #28a745);
            transform: translateY(-2px);
        }

        /* File input styling */
        input[type="file"] {
            position: relative;
            background: rgba(212, 175, 55, 0.1);
            border: 2px dashed #d4af37;
            cursor: pointer;
            padding: 25px;
            text-align: center;
        }

        input[type="file"]:hover {
            background: rgba(212, 175, 55, 0.2);
            border-color: #f4d03f;
        }

        /* Responsive design */
        @media (max-width: 768px) {
            .container {
                padding: 20px;
                margin: 10px;
            }

            .header h2 {
                font-size: 2em;
            }

            input[type="file"],
            input[type="url"],
            select {
                padding: 12px 15px;
            }

            .submit-btn {
                padding: 15px;
                font-size: 1.1em;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Submit for: <?= htmlspecialchars($contest['contest_name']) ?></h2>
            <span class="contest-type"><?= $contest['contest_type'] ?> Contest</span>
        </div>

        <?php if ($error): ?>
            <div class="message error"><?= htmlspecialchars($error) ?></div>
        <?php elseif ($success): ?>
            <div class="message success"><?= htmlspecialchars($success) ?></div>
            <div class="success-actions">
                <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
            </div>
            <?php exit(); ?>
        <?php endif; ?>

        <div class="form-container">
            <form method="post" enctype="multipart/form-data">
                <?php if ($contest['contest_type'] === 'Photo'): ?>
                    <div class="form-group">
                        <label for="photo">Upload Photo:</label>
                        <input type="file" name="photo" id="photo" accept="image/*" required>
                    </div>
                <?php elseif ($contest['contest_type'] === 'Video'): ?>
                    <div class="form-group">
                        <label for="channel">Channel:</label>
                        <select name="channel" id="channel" required>
                            <option value="">--Select Channel--</option>
                            <option value="YouTube">YouTube</option>
                            <option value="Instagram">Instagram</option>
                            <option value="Facebook">Facebook</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="link">Video Link:</label>
                        <input type="url" name="link" id="link" placeholder="https://..." required>
                    </div>
                <?php endif; ?>

                <button type="submit" class="submit-btn">Submit Entry</button>
            </form>
        </div>

        <a href="upcoming_contests.php" class="back-link">← Back to Contests</a>
    </div>
</body>
</html>