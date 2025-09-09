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
    
    // Count total participated videos
    $total_videos = count($participated_videos);
    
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
    <title>My Participated Videos</title>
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

        .header {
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

        .nav-links {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .nav-link {
            color: #ffd700;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 20px;
            border: 2px solid transparent;
            transition: all 0.3s ease;
            font-weight: 600;
        }

        .nav-link:hover,
        .nav-link.active {
            border-color: #ffd700;
            background: rgba(255, 215, 0, 0.1);
        }

        .back-btn {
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

        .back-btn:hover {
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

        .page-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .page-title {
            font-size: 36px;
            margin-bottom: 10px;
            background: linear-gradient(45deg, #ffd700, #ffed4e);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }

        .page-subtitle {
            font-size: 18px;
            color: #ccc;
            margin-bottom: 20px;
        }

        .stats-summary {
            background: linear-gradient(135deg, #1a1a1a 0%, #2a2a2a 100%);
            border: 2px solid #ffd700;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            margin-bottom: 30px;
            box-shadow: 0 8px 25px rgba(255, 215, 0, 0.2);
        }

        .total-count {
            font-size: 48px;
            font-weight: bold;
            color: #ffd700;
            margin-bottom: 10px;
        }

        .count-label {
            font-size: 18px;
            color: #ccc;
        }

        .videos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }

        .video-card {
            background: linear-gradient(135deg, #1a1a1a 0%, #2a2a2a 100%);
            border: 2px solid #333;
            border-radius: 15px;
            padding: 25px;
            transition: all 0.3s ease;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
            position: relative;
            overflow: hidden;
        }

        .video-card:hover {
            transform: translateY(-5px);
            border-color: #ffd700;
            box-shadow: 0 15px 35px rgba(255, 215, 0, 0.2);
        }

        .contest-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .badge-video {
            background: linear-gradient(135deg, #ff6b6b, #ee5a24);
            color: white;
        }

        .status-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-upcoming { background: #3742fa; }
        .status-active { background: #2ed573; }
        .status-judging { background: #ffa502; }
        .status-completed { background: #747d8c; }

        .contest-info {
            margin-bottom: 20px;
        }

        .contest-name {
            font-size: 20px;
            font-weight: bold;
            color: #ffd700;
            margin-bottom: 8px;
        }

        .contest-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 15px;
        }

        .detail-item {
            font-size: 14px;
            color: #ccc;
        }

        .detail-label {
            color: #ffd700;
            font-weight: 600;
        }

        .video-info {
            background: #0a0a0a;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 15px;
        }

        .video-title {
            color: #ffd700;
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .video-content {
            color: #fff;
            font-size: 14px;
            word-break: break-all;
            line-height: 1.4;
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

        .position-badge {
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .position-1st {
            background: linear-gradient(135deg, #ffd700, #ffed4e);
            color: #000;
        }

        .position-2nd {
            background: linear-gradient(135deg, #c0c0c0, #e8e8e8);
            color: #000;
        }

        .position-3rd {
            background: linear-gradient(135deg, #cd7f32, #daa520);
            color: #fff;
        }

        .position-none {
            background: #333;
            color: #ccc;
        }

        .no-videos {
            text-align: center;
            padding: 60px 20px;
            color: #ccc;
        }

        .no-videos-icon {
            font-size: 80px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .no-videos-title {
            font-size: 24px;
            margin-bottom: 10px;
            color: #ffd700;
        }

        .no-videos-message {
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

        .prizes-info {
            display: flex;
            justify-content: space-between;
            margin-top: 10px;
            font-size: 12px;
        }

        .prize-item {
            color: #ffd700;
        }

        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 15px;
            }
            
            .page-title {
                font-size: 28px;
            }
            
            .videos-grid {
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
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div class="logo">📺 My Videos</div>
            <div class="nav-links">
                <a href="dashboard.php" class="back-btn">← Back</a>
            </div>
        </div>
    </div>

    <div class="main-content">
        <div class="page-header">
            <h1 class="page-title">My Participated Videos</h1>
            <p class="page-subtitle">Track all your video contest submissions</p>
        </div>

        <div class="stats-summary">
            <div class="total-count"><?= $total_videos ?></div>
            <div class="count-label">Total Videos Submitted</div>
        </div>

        <?php if (empty($participated_videos)): ?>
            <div class="no-videos">
                <div class="no-videos-icon">🎬</div>
                <h2 class="no-videos-title">No Videos Yet!</h2>
                <p class="no-videos-message">You haven't participated in any video contests yet. Start your journey and showcase your talent!</p>
                <a href="upcoming_contests.php" class="browse-contests-btn">Browse Contests</a>
            </div>
        <?php else: ?>
            <div class="videos-grid">
                <?php foreach ($participated_videos as $video): ?>
                    <div class="video-card">
                        <span class="contest-badge badge-video">Video</span>
                        <span class="status-badge status-<?= strtolower($video['contest_status']) ?>">
                            <?= htmlspecialchars($video['contest_status']) ?>
                        </span>

                        <div class="contest-info">
                            <div class="contest-name"><?= htmlspecialchars($video['contest_name']) ?></div>
                            
                            <div class="contest-details">
                                <div class="detail-item">
                                    <span class="detail-label">Category:</span> 
                                    <?= htmlspecialchars($video['interest_type']) ?>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Type:</span> 
                                    <?= htmlspecialchars($video['contest_category']) ?>
                                </div>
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
                        </div>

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
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Add some interactive effects
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.video-card');
            
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-8px) scale(1.02)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });
        });

        // Optional: Add click functionality to cards
        function viewVideoDetails(videoId) {
            // You can implement this to show more details or redirect to a detail page
            console.log('Viewing details for video:', videoId);
        }
    </script>
</body>
</html>