<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    // Redirect to login page if not logged in
    header("Location: login.php");
    exit();
}

// Get user details from session
$user_id = $_SESSION['user_id'];
$user_email = $_SESSION['user_email'];

// Database connection
require_once 'db.php';

try {
    // Get user details
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        // User not found, destroy session and redirect
        session_destroy();
        header("Location: login.php");
        exit();
    }
    
    $user_name = $user['name'];
    
    // Get all participated videos for this user
    $stmt = $pdo->prepare("
        SELECT 
            p.*,
            c.contest_type,
            c.type as contest_category,
            c.start_date,
            c.end_date,
            c.winner_publish_date,
            c.first_prize,
            c.second_prize,
            c.third_prize,
            c.interest_type,
            CASE 
                WHEN CURDATE() < c.start_date THEN 'Upcoming'
                WHEN CURDATE() BETWEEN c.start_date AND c.end_date THEN 'Active'
                WHEN CURDATE() > c.end_date AND CURDATE() < c.winner_publish_date THEN 'Judging'
                WHEN CURDATE() >= c.winner_publish_date THEN 'Completed'
                ELSE 'Unknown'
            END as contest_status
        FROM participants p
        LEFT JOIN contests c ON p.contest_id = c.id
        WHERE p.user_id = ? AND c.contest_type = 'Video'
        ORDER BY p.submitted_at DESC
    ");
    $stmt->execute([$user_id]);
    $participated_videos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all participated photos for this user
    $stmt = $pdo->prepare("
        SELECT 
            p.id as participation_id,
            p.contest_name,
            p.uploaded_video as uploaded_file,
            p.submitted_at,
            p.position,
            c.contest_type,
            c.type as contest_duration_type,
            c.start_date,
            c.end_date,
            c.winner_publish_date,
            c.first_prize,
            c.second_prize,
            c.third_prize,
            c.interest_type,
            CASE 
                WHEN CURDATE() < c.start_date THEN 'Upcoming'
                WHEN CURDATE() BETWEEN c.start_date AND c.end_date THEN 'Active'
                WHEN CURDATE() > c.end_date AND CURDATE() < c.winner_publish_date THEN 'Judging'
                WHEN CURDATE() >= c.winner_publish_date THEN 'Completed'
                ELSE 'Unknown'
            END as contest_status
        FROM participants p
        LEFT JOIN contests c ON p.contest_id = c.id
        WHERE p.user_id = ? AND c.contest_type = 'Photo'
        ORDER BY p.submitted_at DESC
    ");
    $stmt->execute([$user_id]);
    $participated_photos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Count totals
    $total_videos = count($participated_videos);
    $total_photos = count($participated_photos);
    $total_participations = $total_videos + $total_photos;
    
    // Count won positions
    $won_videos = count(array_filter($participated_videos, function($p) { return !empty($p['position']); }));
    $won_photos = count(array_filter($participated_photos, function($p) { return !empty($p['position']); }));
    $total_won = $won_videos + $won_photos;
    
} catch (PDOException $e) {
    // Database error, redirect to dashboard
    header("Location: dashboard.php?error=database");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Contest Participations</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
            background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 50%, #1a1a1a 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: linear-gradient(135deg, #000000 0%, #1a1a1a 100%);
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(212, 175, 55, 0.3);
            overflow: hidden;
            border: 2px solid #d4af37;
        }

        .header {
            background: linear-gradient(135deg, #d4af37 0%, #b8941f 50%, #d4af37 100%);
            color: #000000;
            padding: 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 50% 50%, rgba(255,255,255,0.1) 0%, transparent 70%);
            pointer-events: none;
        }

        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            font-weight: bold;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            position: relative;
            z-index: 1;
        }

        .header p {
            font-size: 1.1rem;
            opacity: 0.8;
            position: relative;
            z-index: 1;
            font-weight: 500;
        }

        .content {
            padding: 30px;
            background: #000000;
        }

        .back-btn {
            display: inline-block;
            background: linear-gradient(135deg, #d4af37 0%, #b8941f 100%);
            color: #000000;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 25px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
            font-weight: bold;
            border: 2px solid #d4af37;
            box-shadow: 0 5px 15px rgba(212, 175, 55, 0.3);
        }

        .back-btn:hover {
            background: linear-gradient(135deg, #ffd700 0%, #d4af37 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(212, 175, 55, 0.5);
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
            background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
            padding: 25px;
            border-radius: 15px;
            border: 1px solid #d4af37;
            box-shadow: 0 5px 15px rgba(212, 175, 55, 0.2);
        }

        .stat-item {
            text-align: center;
            padding: 15px;
            background: rgba(212, 175, 55, 0.1);
            border-radius: 10px;
            border: 1px solid rgba(212, 175, 55, 0.3);
        }

        .stat-number {
            font-size: 2.2rem;
            font-weight: bold;
            color: #d4af37;
            display: block;
            text-shadow: 0 0 10px rgba(212, 175, 55, 0.5);
        }

        .stat-label {
            color: #cccccc;
            margin-top: 8px;
            font-weight: 500;
            font-size: 0.95rem;
        }

        .tabs-container {
            margin-bottom: 30px;
        }

        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            background: #1a1a1a;
            padding: 5px;
            border-radius: 12px;
            border: 1px solid #d4af37;
        }

        .tab-button {
            flex: 1;
            background: transparent;
            color: #cccccc;
            border: none;
            padding: 15px 25px;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .tab-button.active {
            background: linear-gradient(135deg, #d4af37 0%, #b8941f 100%);
            color: #000000;
            box-shadow: 0 4px 12px rgba(212, 175, 55, 0.4);
        }

        .tab-button:hover:not(.active) {
            background: rgba(212, 175, 55, 0.1);
            color: #d4af37;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .participation-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 25px;
        }

        .participation-card {
            background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(212, 175, 55, 0.3);
            overflow: hidden;
            transition: all 0.3s ease;
            border: 1px solid #d4af37;
            position: relative;
        }

        .participation-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(212, 175, 55, 0.5);
            border-color: #ffd700;
        }

        .card-header {
            background: linear-gradient(135deg, #d4af37 0%, #b8941f 50%, #d4af37 100%);
            color: #000000;
            padding: 20px;
            position: relative;
        }

        .card-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 30% 30%, rgba(255,255,255,0.1) 0%, transparent 50%);
            pointer-events: none;
        }

        .contest-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .badge-video {
            background: linear-gradient(135deg, #ff6b6b, #ee5a24);
            color: white;
        }

        .badge-photo {
            background: linear-gradient(135deg, #0abde3, #006ba6);
            color: white;
        }

        .status-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-upcoming { background: #3742fa; }
        .status-active { background: #2ed573; }
        .status-judging { background: #ffa502; }
        .status-completed { background: #747d8c; }
        .status-unknown { background: #57606f; }

        .contest-name {
            font-size: 1.3rem;
            font-weight: bold;
            margin-bottom: 8px;
            position: relative;
            z-index: 1;
            margin-top: 15px;
        }

        .contest-type {
            background: rgba(0,0,0,0.3);
            color: #ffffff;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            display: inline-block;
            border: 1px solid rgba(255,255,255,0.2);
            position: relative;
            z-index: 1;
        }

        .card-body {
            padding: 20px;
            background: #000000;
        }

        .media-container {
            margin-bottom: 15px;
            text-align: center;
        }

        .media-preview {
            max-width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 10px;
            border: 2px solid #d4af37;
            box-shadow: 0 5px 15px rgba(212, 175, 55, 0.3);
        }

        .video-link {
            display: block;
            background: linear-gradient(135deg, #d4af37 0%, #b8941f 100%);
            color: #000000;
            padding: 12px;
            text-decoration: none;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 15px;
            transition: all 0.3s ease;
            font-weight: bold;
            border: 1px solid #ffd700;
        }

        .video-link:hover {
            background: linear-gradient(135deg, #ffd700 0%, #d4af37 100%);
            box-shadow: 0 5px 15px rgba(212, 175, 55, 0.5);
            transform: translateY(-2px);
        }

        .contest-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 15px;
        }

        .detail-item {
            font-size: 13px;
            color: #ccc;
        }

        .detail-label {
            color: #d4af37;
            font-weight: 600;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding: 8px 0;
            border-bottom: 1px solid #333333;
        }

        .info-label {
            font-weight: bold;
            color: #d4af37;
        }

        .info-value {
            color: #cccccc;
        }

        .video-info {
            background: rgba(26, 26, 26, 0.8);
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 15px;
            border: 1px solid rgba(212, 175, 55, 0.2);
        }

        .video-title {
            color: #d4af37;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .video-content {
            color: #fff;
            font-size: 13px;
            word-break: break-all;
            line-height: 1.4;
        }

        .position-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 25px;
            font-weight: bold;
            font-size: 0.9rem;
            border: 2px solid;
        }

        .position-1st { 
            background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%); 
            color: #000000; 
            border-color: #ffd700;
            box-shadow: 0 0 15px rgba(255, 215, 0, 0.5);
        }
        .position-2nd { 
            background: linear-gradient(135deg, #c0c0c0 0%, #e8e8e8 100%); 
            color: #000000; 
            border-color: #c0c0c0;
            box-shadow: 0 0 10px rgba(192, 192, 192, 0.3);
        }
        .position-3rd { 
            background: linear-gradient(135deg, #cd7f32 0%, #e39c5a 100%); 
            color: #ffffff; 
            border-color: #cd7f32;
            box-shadow: 0 0 10px rgba(205, 127, 50, 0.3);
        }
        .position-default { 
            background: linear-gradient(135deg, #333333 0%, #4d4d4d 100%); 
            color: #d4af37; 
            border-color: #d4af37;
        }
        .position-none {
            background: #333;
            color: #ccc;
        }

        .submission-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #333;
        }

        .submitted-date {
            color: #ccc;
            font-size: 13px;
        }

        .prizes-info {
            display: flex;
            justify-content: space-between;
            margin-top: 10px;
            font-size: 11px;
        }

        .prize-item {
            color: #d4af37;
        }

        .prize-amount {
            color: #d4af37 !important;
            font-weight: bold !important;
            text-shadow: 0 0 5px rgba(212, 175, 55, 0.3);
        }

        .no-results {
            text-align: center;
            padding: 60px 20px;
            color: #cccccc;
            background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
            border-radius: 15px;
            border: 1px solid #d4af37;
        }

        .no-results-icon {
            font-size: 80px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .no-results h3 {
            font-size: 1.5rem;
            margin-bottom: 15px;
            color: #d4af37;
        }

        .no-results-message {
            font-size: 16px;
            margin-bottom: 30px;
        }

        .browse-contests-btn {
            background: linear-gradient(135deg, #ffd700, #ffed4e);
            color: #000;
            border: none;
            padding: 15px 30px;
            font-size: 16px;
            font-weight: bold;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .browse-contests-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(255, 215, 0, 0.4);
        }

        /* Golden glow effect */
        .golden-glow {
            animation: goldenGlow 2s ease-in-out infinite alternate;
        }

        @keyframes goldenGlow {
            from {
                text-shadow: 0 0 5px rgba(212, 175, 55, 0.5);
            }
            to {
                text-shadow: 0 0 20px rgba(212, 175, 55, 0.8), 0 0 30px rgba(212, 175, 55, 0.6);
            }
        }

        @media (max-width: 768px) {
            .participation-grid {
                grid-template-columns: 1fr;
            }
            
            .contest-details {
                grid-template-columns: 1fr;
            }

            .submission-info {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }
            
            .stats {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .header h1 {
                font-size: 2rem;
            }

            .tabs {
                flex-direction: column;
            }

            .tab-button {
                padding: 12px 20px;
            }
        }

        /* Scrollbar styling */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #1a1a1a;
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #d4af37 0%, #b8941f 100%);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, #ffd700 0%, #d4af37 100%);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1 class="golden-glow">My Contest Participations</h1>
            <p>Track all your photo and video contest submissions</p>
        </div>

        <div class="content">
            <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>

            <!-- Statistics Section -->
            <div class="stats">
                <div class="stat-item">
                    <span class="stat-number"><?php echo $total_participations; ?></span>
                    <div class="stat-label">Total Participations</div>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo $total_videos; ?></span>
                    <div class="stat-label">Video Contests</div>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo $total_photos; ?></span>
                    <div class="stat-label">Photo Contests</div>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo $total_won; ?></span>
                    <div class="stat-label">Won Positions</div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs-container">
                <div class="tabs">
                    <button class="tab-button active" onclick="showTab('all')">
                        🏆 All Participations (<?php echo $total_participations; ?>)
                    </button>
                    <button class="tab-button" onclick="showTab('videos')">
                        🎬 Videos (<?php echo $total_videos; ?>)
                    </button>
                    <button class="tab-button" onclick="showTab('photos')">
                        📸 Photos (<?php echo $total_photos; ?>)
                    </button>
                </div>

                <!-- All Participations Tab -->
                <div id="all-tab" class="tab-content active">
                    <?php if ($total_participations > 0): ?>
                        <div class="participation-grid">
                            <!-- Display Videos First -->
                            <?php foreach ($participated_videos as $video): ?>
                                <div class="participation-card">
                                    <span class="contest-badge badge-video">Video</span>
                                    <span class="status-badge status-<?= strtolower($video['contest_status']) ?>">
                                        <?= htmlspecialchars($video['contest_status']) ?>
                                    </span>

                                    <div class="card-header">
                                        <div class="contest-name"><?= htmlspecialchars($video['contest_name']) ?></div>
                                        <span class="contest-type">
                                            <?= htmlspecialchars($video['interest_type']) ?> - 
                                            <?= htmlspecialchars($video['contest_category']) ?>
                                        </span>
                                    </div>

                                    <div class="card-body">
                                        <div class="contest-details">
                                            <div class="detail-item">
                                                <span class="detail-label">Start:</span> 
                                                <?= date('M j, Y', strtotime($video['start_date'])) ?>
                                            </div>
                                            <div class="detail-item">
                                                <span class="detail-label">End:</span> 
                                                <?= date('M j, Y', strtotime($video['end_date'])) ?>
                                            </div>
                                        </div>

                                        <?php if ($video['first_prize'] || $video['second_prize'] || $video['third_prize']): ?>
                                            <div class="prizes-info">
                                                <?php if ($video['first_prize']): ?>
                                                    <span class="prize-item">1st: ₹<?= number_format($video['first_prize']) ?></span>
                                                <?php endif; ?>
                                                <?php if ($video['second_prize']): ?>
                                                    <span class="prize-item">2nd: ₹<?= number_format($video['second_prize']) ?></span>
                                                <?php endif; ?>
                                                <?php if ($video['third_prize']): ?>
                                                    <span class="prize-item">3rd: ₹<?= number_format($video['third_prize']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>

                                        <div class="video-info">
                                            <div class="video-title">📹 Submitted Video</div>
                                            <div class="video-content"><?= htmlspecialchars($video['uploaded_video']) ?></div>
                                        </div>

                                        <div class="submission-info">
                                            <div class="submitted-date">
                                                Submitted: <?= date('M j, Y \a\t g:i A', strtotime($video['submitted_at'])) ?>
                                            </div>
                                            <div class="position-badge <?php 
                                                if ($video['position'] == '1st') echo 'position-1st';
                                                elseif ($video['position'] == '2nd') echo 'position-2nd'; 
                                                elseif ($video['position'] == '3rd') echo 'position-3rd';
                                                else echo 'position-none';
                                            ?>">
                                                <?= $video['position'] ? htmlspecialchars($video['position']) . ' Place' : 'Pending Results' ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>

                            <!-- Display Photos -->
                            <?php foreach ($participated_photos as $photo): ?>
                                <div class="participation-card">
                                    <span class="contest-badge badge-photo">Photo</span>
                                    <span class="status-badge status-<?= strtolower($photo['contest_status']) ?>">
                                        <?= htmlspecialchars($photo['contest_status']) ?>
                                    </span>

                                    <div class="card-header">
                                        <div class="contest-name"><?php echo htmlspecialchars($photo['contest_name']); ?></div>
                                        <span class="contest-type">
                                            <?php echo htmlspecialchars($photo['contest_type'] ?? 'Contest'); ?> - 
                                            <?php echo htmlspecialchars($photo['interest_type'] ?? 'General'); ?>
                                        </span>
                                    </div>

                                    <div class="card-body">
                                        <!-- Media Display -->
                                        <div class="media-container">
                                            <?php 
                                            $uploadedFile = $photo['uploaded_file'];
                                            
                                            // Check if it's a file path (image)
                                            if (strpos($uploadedFile, 'uploads/') === 0): ?>
                                                <img src="<?php echo htmlspecialchars($uploadedFile); ?>" 
                                                     alt="Participated Image" 
                                                     class="media-preview"
                                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                                <div style="display:none; padding: 20px; background: #1a1a1a; border-radius: 10px; border: 1px solid #d4af37;">
                                                    <strong style="color: #d4af37;">Image not available</strong><br>
                                                    <span style="color: #cccccc;">File: <?php echo htmlspecialchars(basename($uploadedFile)); ?></span>
                                                </div>
                                            <?php elseif (strpos($uploadedFile, 'http') === 0): ?>
                                                <a href="<?php echo htmlspecialchars($uploadedFile); ?>" 
                                                   target="_blank" 
                                                   class="video-link">
                                                    🎥 View Video/Link
                                                </a>
                                            <?php else: ?>
                                                <div style="padding: 20px; background: #1a1a1a; border-radius: 10px; text-align: center; border: 1px solid #d4af37;">
                                                    <strong style="color: #d4af37;">Media File</strong><br>
                                                    <span style="color: #cccccc;"><?php echo htmlspecialchars($uploadedFile); ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Contest Information -->
                                        <div class="info-row">
                                            <span class="info-label">Submitted:</span>
                                            <span class="info-value">
                                                <?php echo date('M j, Y g:i A', strtotime($photo['submitted_at'])); ?>
                                            </span>
                                        </div>

                                        <?php if ($photo['start_date']): ?>
                                        <div class="info-row">
                                            <span class="info-label">Contest Period:</span>
                                            <span class="info-value">
                                                <?php echo date('M j', strtotime($photo['start_date'])); ?> - 
                                                <?php echo date('M j, Y', strtotime($photo['end_date'])); ?>
                                            </span>
                                        </div>
                                        <?php endif; ?>

                                        <?php if ($photo['winner_publish_date']): ?>
                                        <div class="info-row">
                                            <span class="info-label">Results:</span>
                                            <span class="info-value">
                                                <?php echo date('M j, Y', strtotime($photo['winner_publish_date'])); ?>
                                            </span>
                                        </div>
                                        <?php endif; ?>

                                        <!-- Position/Prize Display -->
                                        <?php if (!empty($photo['position'])): ?>
                                            <div class="info-row">
                                                <span class="info-label">Position:</span>
                                                <span class="position-badge position-<?php echo strtolower($photo['position']); ?>">
                                                    <?php echo htmlspecialchars($photo['position']); ?> Place
                                                </span>
                                            </div>
                                            
                                            <?php 
                                            $prizeAmount = '';
                                            if ($photo['position'] === '1st' && $photo['first_prize']) {
                                                $prizeAmount = '₹' . number_format($photo['first_prize'], 2);
                                            } elseif ($photo['position'] === '2nd' && $photo['second_prize']) {
                                                $prizeAmount = '₹' . number_format($photo['second_prize'], 2);
                                            } elseif ($photo['position'] === '3rd' && $photo['third_prize']) {
                                                $prizeAmount = '₹' . number_format($photo['third_prize'], 2);
                                            }
                                            
                                            if ($prizeAmount): ?>
                                                <div class="info-row">
                                                    <span class="info-label">Prize:</span>
                                                    <span class="info-value prize-amount">
                                                        <?php echo $prizeAmount; ?>
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <div class="info-row">
                                                <span class="info-label">Status:</span>
                                                <span class="position-badge position-default">Participated</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="no-results">
                            <div class="no-results-icon">🏆</div>
                            <h3>No Participations Yet!</h3>
                            <p class="no-results-message">You haven't participated in any contests yet. Start your journey and showcase your talent!</p>
                            <a href="upcoming_contests.php" class="browse-contests-btn">Browse Contests</a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Videos Only Tab -->
                <div id="videos-tab" class="tab-content">
                    <?php if ($total_videos > 0): ?>
                        <div class="participation-grid">
                            <?php foreach ($participated_videos as $video): ?>
                                <div class="participation-card">
                                    <span class="contest-badge badge-video">Video</span>
                                    <span class="status-badge status-<?= strtolower($video['contest_status']) ?>">
                                        <?= htmlspecialchars($video['contest_status']) ?>
                                    </span>

                                    <div class="card-header">
                                        <div class="contest-name"><?= htmlspecialchars($video['contest_name']) ?></div>
                                        <span class="contest-type">
                                            <?= htmlspecialchars($video['interest_type']) ?> - 
                                            <?= htmlspecialchars($video['contest_category']) ?>
                                        </span>
                                    </div>

                                    <div class="card-body">
                                        <div class="contest-details">
                                            <div class="detail-item">
                                                <span class="detail-label">Start:</span> 
                                                <?= date('M j, Y', strtotime($video['start_date'])) ?>
                                            </div>
                                            <div class="detail-item">
                                                <span class="detail-label">End:</span> 
                                                <?= date('M j, Y', strtotime($video['end_date'])) ?>
                                            </div>
                                        </div>

                                        <?php if ($video['first_prize'] || $video['second_prize'] || $video['third_prize']): ?>
                                            <div class="prizes-info">
                                                <?php if ($video['first_prize']): ?>
                                                    <span class="prize-item">1st: ₹<?= number_format($video['first_prize']) ?></span>
                                                <?php endif; ?>
                                                <?php if ($video['second_prize']): ?>
                                                    <span class="prize-item">2nd: ₹<?= number_format($video['second_prize']) ?></span>
                                                <?php endif; ?>
                                                <?php if ($video['third_prize']): ?>
                                                    <span class="prize-item">3rd: ₹<?= number_format($video['third_prize']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>

                                        <div class="video-info">
                                            <div class="video-title">📹 Submitted Video</div>
                                            <div class="video-content"><?= htmlspecialchars($video['uploaded_video']) ?></div>
                                        </div>

                                        <div class="submission-info">
                                            <div class="submitted-date">
                                                Submitted: <?= date('M j, Y \a\t g:i A', strtotime($video['submitted_at'])) ?>
                                            </div>
                                            <div class="position-badge <?php 
                                                if ($video['position'] == '1st') echo 'position-1st';
                                                elseif ($video['position'] == '2nd') echo 'position-2nd'; 
                                                elseif ($video['position'] == '3rd') echo 'position-3rd';
                                                else echo 'position-none';
                                            ?>">
                                                <?= $video['position'] ? htmlspecialchars($video['position']) . ' Place' : 'Pending Results' ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>

                            <!-- Display Photos -->
                            <?php foreach ($participated_photos as $photo): ?>
                                <div class="participation-card">
                                    <span class="contest-badge badge-photo">Photo</span>
                                    <span class="status-badge status-<?= strtolower($photo['contest_status']) ?>">
                                        <?= htmlspecialchars($photo['contest_status']) ?>
                                    </span>

                                    <div class="card-header">
                                        <div class="contest-name"><?php echo htmlspecialchars($photo['contest_name']); ?></div>
                                        <span class="contest-type">
                                            <?php echo htmlspecialchars($photo['contest_type'] ?? 'Contest'); ?> - 
                                            <?php echo htmlspecialchars($photo['interest_type'] ?? 'General'); ?>
                                        </span>
                                    </div>

                                    <div class="card-body">
                                        <!-- Media Display -->
                                        <div class="media-container">
                                            <?php 
                                            $uploadedFile = $photo['uploaded_file'];
                                            
                                            // Check if it's a file path (image)
                                            if (strpos($uploadedFile, 'uploads/') === 0): ?>
                                                <img src="<?php echo htmlspecialchars($uploadedFile); ?>" 
                                                     alt="Participated Image" 
                                                     class="media-preview"
                                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                                <div style="display:none; padding: 20px; background: #1a1a1a; border-radius: 10px; border: 1px solid #d4af37;">
                                                    <strong style="color: #d4af37;">Image not available</strong><br>
                                                    <span style="color: #cccccc;">File: <?php echo htmlspecialchars(basename($uploadedFile)); ?></span>
                                                </div>
                                            <?php elseif (strpos($uploadedFile, 'http') === 0): ?>
                                                <a href="<?php echo htmlspecialchars($uploadedFile); ?>" 
                                                   target="_blank" 
                                                   class="video-link">
                                                    🎥 View Video/Link
                                                </a>
                                            <?php else: ?>
                                                <div style="padding: 20px; background: #1a1a1a; border-radius: 10px; text-align: center; border: 1px solid #d4af37;">
                                                    <strong style="color: #d4af37;">Media File</strong><br>
                                                    <span style="color: #cccccc;"><?php echo htmlspecialchars($uploadedFile); ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Contest Information -->
                                        <div class="info-row">
                                            <span class="info-label">Submitted:</span>
                                            <span class="info-value">
                                                <?php echo date('M j, Y g:i A', strtotime($photo['submitted_at'])); ?>
                                            </span>
                                        </div>

                                        <?php if ($photo['start_date']): ?>
                                        <div class="info-row">
                                            <span class="info-label">Contest Period:</span>
                                            <span class="info-value">
                                                <?php echo date('M j', strtotime($photo['start_date'])); ?> - 
                                                <?php echo date('M j, Y', strtotime($photo['end_date'])); ?>
                                            </span>
                                        </div>
                                        <?php endif; ?>

                                        <?php if ($photo['winner_publish_date']): ?>
                                        <div class="info-row">
                                            <span class="info-label">Results:</span>
                                            <span class="info-value">
                                                <?php echo date('M j, Y', strtotime($photo['winner_publish_date'])); ?>
                                            </span>
                                        </div>
                                        <?php endif; ?>

                                        <!-- Position/Prize Display -->
                                        <?php if (!empty($photo['position'])): ?>
                                            <div class="info-row">
                                                <span class="info-label">Position:</span>
                                                <span class="position-badge position-<?php echo strtolower($photo['position']); ?>">
                                                    <?php echo htmlspecialchars($photo['position']); ?> Place
                                                </span>
                                            </div>
                                            
                                            <?php 
                                            $prizeAmount = '';
                                            if ($photo['position'] === '1st' && $photo['first_prize']) {
                                                $prizeAmount = '₹' . number_format($photo['first_prize'], 2);
                                            } elseif ($photo['position'] === '2nd' && $photo['second_prize']) {
                                                $prizeAmount = '₹' . number_format($photo['second_prize'], 2);
                                            } elseif ($photo['position'] === '3rd' && $photo['third_prize']) {
                                                $prizeAmount = '₹' . number_format($photo['third_prize'], 2);
                                            }
                                            
                                            if ($prizeAmount): ?>
                                                <div class="info-row">
                                                    <span class="info-label">Prize:</span>
                                                    <span class="info-value prize-amount">
                                                        <?php echo $prizeAmount; ?>
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <div class="info-row">
                                                <span class="info-label">Status:</span>
                                                <span class="position-badge position-default">Participated</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="no-results">
                            <div class="no-results-icon">🏆</div>
                            <h3>No Participations Yet!</h3>
                            <p class="no-results-message">You haven't participated in any contests yet. Start your journey and showcase your talent!</p>
                            <a href="upcoming_contests.php" class="browse-contests-btn">Browse Contests</a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Videos Only Tab -->
                <!-- Replace the duplicate Videos Only Tab section (around line 300) with this corrected version -->

                <!-- Videos Only Tab -->
                <div id="videos-tab" class="tab-content">
                    <?php if ($total_videos > 0): ?>
                        <div class="participation-grid">
                            <?php foreach ($participated_videos as $video): ?>
                                <div class="participation-card">
                                    <span class="contest-badge badge-video">Video</span>
                                    <span class="status-badge status-<?= strtolower($video['contest_status']) ?>">
                                        <?= htmlspecialchars($video['contest_status']) ?>
                                    </span>

                                    <div class="card-header">
                                        <div class="contest-name"><?= htmlspecialchars($video['contest_name']) ?></div>
                                        <span class="contest-type">
                                            <?= htmlspecialchars($video['interest_type']) ?> - 
                                            <?= htmlspecialchars($video['contest_category']) ?>
                                        </span>
                                    </div>

                                    <div class="card-body">
                                        <div class="contest-details">
                                            <div class="detail-item">
                                                <span class="detail-label">Start:</span> 
                                                <?= date('M j, Y', strtotime($video['start_date'])) ?>
                                            </div>
                                            <div class="detail-item">
                                                <span class="detail-label">End:</span> 
                                                <?= date('M j, Y', strtotime($video['end_date'])) ?>
                                            </div>
                                        </div>

                                        <?php if ($video['first_prize'] || $video['second_prize'] || $video['third_prize']): ?>
                                            <div class="prizes-info">
                                                <?php if ($video['first_prize']): ?>
                                                    <span class="prize-item">1st: ₹<?= number_format($video['first_prize']) ?></span>
                                                <?php endif; ?>
                                                <?php if ($video['second_prize']): ?>
                                                    <span class="prize-item">2nd: ₹<?= number_format($video['second_prize']) ?></span>
                                                <?php endif; ?>
                                                <?php if ($video['third_prize']): ?>
                                                    <span class="prize-item">3rd: ₹<?= number_format($video['third_prize']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>

                                        <div class="video-info">
                                            <div class="video-title">📹 Submitted Video</div>
                                            <div class="video-content"><?= htmlspecialchars($video['uploaded_video']) ?></div>
                                        </div>

                                        <div class="submission-info">
                                            <div class="submitted-date">
                                                Submitted: <?= date('M j, Y \a\t g:i A', strtotime($video['submitted_at'])) ?>
                                            </div>
                                            <div class="position-badge <?php 
                                                if ($video['position'] == '1st') echo 'position-1st';
                                                elseif ($video['position'] == '2nd') echo 'position-2nd'; 
                                                elseif ($video['position'] == '3rd') echo 'position-3rd';
                                                else echo 'position-none';
                                            ?>">
                                                <?= $video['position'] ? htmlspecialchars($video['position']) . ' Place' : 'Pending Results' ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="no-results">
                            <div class="no-results-icon">🎬</div>
                            <h3>No Video Participations Yet!</h3>
                            <p class="no-results-message">You haven't participated in any video contests yet. Start showcasing your video talent!</p>
                            <a href="upcoming_contests.php" class="browse-contests-btn">Browse Video Contests</a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Photos Only Tab -->
                <div id="photos-tab" class="tab-content">
                    <?php if ($total_photos > 0): ?>
                        <div class="participation-grid">
                            <?php foreach ($participated_photos as $photo): ?>
                                <div class="participation-card">
                                    <span class="contest-badge badge-photo">Photo</span>
                                    <span class="status-badge status-<?= strtolower($photo['contest_status']) ?>">
                                        <?= htmlspecialchars($photo['contest_status']) ?>
                                    </span>

                                    <div class="card-header">
                                        <div class="contest-name"><?php echo htmlspecialchars($photo['contest_name']); ?></div>
                                        <span class="contest-type">
                                            <?php echo htmlspecialchars($photo['contest_type'] ?? 'Contest'); ?> - 
                                            <?php echo htmlspecialchars($photo['interest_type'] ?? 'General'); ?>
                                        </span>
                                    </div>

                                    <div class="card-body">
                                        <!-- Media Display -->
                                        <div class="media-container">
                                            <?php 
                                            $uploadedFile = $photo['uploaded_file'];
                                            
                                            // Check if it's a file path (image)
                                            if (strpos($uploadedFile, 'uploads/') === 0): ?>
                                                <img src="<?php echo htmlspecialchars($uploadedFile); ?>" 
                                                     alt="Participated Image" 
                                                     class="media-preview"
                                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                                <div style="display:none; padding: 20px; background: #1a1a1a; border-radius: 10px; border: 1px solid #d4af37;">
                                                    <strong style="color: #d4af37;">Image not available</strong><br>
                                                    <span style="color: #cccccc;">File: <?php echo htmlspecialchars(basename($uploadedFile)); ?></span>
                                                </div>
                                            <?php elseif (strpos($uploadedFile, 'http') === 0): ?>
                                                <a href="<?php echo htmlspecialchars($uploadedFile); ?>" 
                                                   target="_blank" 
                                                   class="video-link">
                                                    🎥 View Video/Link
                                                </a>
                                            <?php else: ?>
                                                <div style="padding: 20px; background: #1a1a1a; border-radius: 10px; text-align: center; border: 1px solid #d4af37;">
                                                    <strong style="color: #d4af37;">Media File</strong><br>
                                                    <span style="color: #cccccc;"><?php echo htmlspecialchars($uploadedFile); ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Contest Information -->
                                        <div class="info-row">
                                            <span class="info-label">Submitted:</span>
                                            <span class="info-value">
                                                <?php echo date('M j, Y g:i A', strtotime($photo['submitted_at'])); ?>
                                            </span>
                                        </div>

                                        <?php if ($photo['start_date']): ?>
                                        <div class="info-row">
                                            <span class="info-label">Contest Period:</span>
                                            <span class="info-value">
                                                <?php echo date('M j', strtotime($photo['start_date'])); ?> - 
                                                <?php echo date('M j, Y', strtotime($photo['end_date'])); ?>
                                            </span>
                                        </div>
                                        <?php endif; ?>

                                        <?php if ($photo['winner_publish_date']): ?>
                                        <div class="info-row">
                                            <span class="info-label">Results:</span>
                                            <span class="info-value">
                                                <?php echo date('M j, Y', strtotime($photo['winner_publish_date'])); ?>
                                            </span>
                                        </div>
                                        <?php endif; ?>

                                        <!-- Position/Prize Display -->
                                        <?php if (!empty($photo['position'])): ?>
                                            <div class="info-row">
                                                <span class="info-label">Position:</span>
                                                <span class="position-badge position-<?php echo strtolower($photo['position']); ?>">
                                                    <?php echo htmlspecialchars($photo['position']); ?> Place
                                                </span>
                                            </div>
                                            
                                            <?php 
                                            $prizeAmount = '';
                                            if ($photo['position'] === '1st' && $photo['first_prize']) {
                                                $prizeAmount = '₹' . number_format($photo['first_prize'], 2);
                                            } elseif ($photo['position'] === '2nd' && $photo['second_prize']) {
                                                $prizeAmount = '₹' . number_format($photo['second_prize'], 2);
                                            } elseif ($photo['position'] === '3rd' && $photo['third_prize']) {
                                                $prizeAmount = '₹' . number_format($photo['third_prize'], 2);
                                            }
                                            
                                            if ($prizeAmount): ?>
                                                <div class="info-row">
                                                    <span class="info-label">Prize:</span>
                                                    <span class="info-value prize-amount">
                                                        <?php echo $prizeAmount; ?>
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <div class="info-row">
                                                <span class="info-label">Status:</span>
                                                <span class="position-badge position-default">Participated</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="no-results">
                            <div class="no-results-icon">📸</div>
                            <h3>No Photo Participations Yet!</h3>
                            <p class="no-results-message">You haven't participated in any photo contests yet. Start showcasing your photography skills!</p>
                            <a href="upcoming_contests.php" class="browse-contests-btn">Browse Photo Contests</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Tab functionality
        function showTab(tabName) {
            // Hide all tab contents
            const tabContents = document.querySelectorAll('.tab-content');
            tabContents.forEach(content => {
                content.classList.remove('active');
            });
            
            // Remove active class from all tab buttons
            const tabButtons = document.querySelectorAll('.tab-button');
            tabButtons.forEach(button => {
                button.classList.remove('active');
            });
            
            // Show selected tab content
            document.getElementById(tabName + '-tab').classList.add('active');
            
            // Add active class to clicked button
            event.target.classList.add('active');
        }

        // Add interactive effects
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.participation-card');
            
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-8px) scale(1.02)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });

            // Initialize first tab as active
            const firstTabButton = document.querySelector('.tab-button');
            const firstTabContent = document.querySelector('.tab-content');
            
            if (firstTabButton && firstTabContent) {
                firstTabButton.classList.add('active');
                firstTabContent.classList.add('active');
            }
        });
    </script>
</body>
</html>