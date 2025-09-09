<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_email'])) {
    header('Location: login.php');
    exit();
}

$userEmail = $_SESSION['user_email'];

// Get current user ID
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$userEmail]);
$user = $stmt->fetch();

if (!$user) {
    die("User not found.");
}
$userId = $user['id'];

// Get all contests (not just upcoming)
$stmt = $pdo->prepare("SELECT * FROM contests ORDER BY start_date ASC");
$stmt->execute();
$contests = $stmt->fetchAll();

// Get all contest IDs the user has submitted to
$stmt = $pdo->prepare("SELECT contest_id FROM participants WHERE user_id = ?");
$stmt->execute([$userId]);
$submitted = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Function to determine contest status
function getContestStatus($startDate, $endDate) {
    $today = date('Y-m-d');
    $start = date('Y-m-d', strtotime($startDate));
    $end = date('Y-m-d', strtotime($endDate));
    
    if ($today < $start) {
        return 'upcoming';
    } elseif ($today >= $start && $today <= $end) {
        return 'ongoing';
    } else {
        return 'ended';
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>All Contests</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #000000 0%, #1a1a1a 50%, #000000 100%);
            color: #ffffff;
            min-height: 100vh;
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
            padding: 30px 0;
            background: linear-gradient(45deg, #FFD700, #FFA500, #FFD700);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .header h2 {
            font-size: 2.5rem;
            font-weight: 700;
            text-shadow: 2px 2px 4px rgba(255, 215, 0, 0.3);
            letter-spacing: 1px;
        }

        .no-contests {
            text-align: center;
            padding: 60px 20px;
            background: rgba(255, 215, 0, 0.1);
            border: 2px solid #FFD700;
            border-radius: 15px;
            margin: 40px 0;
        }

        .no-contests p {
            font-size: 1.2rem;
            color: #FFD700;
        }

        .contests-grid {
            display: grid;
            gap: 25px;
            margin-bottom: 40px;
        }

        .contest-card {
            background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
            border: 2px solid #FFD700;
            border-radius: 15px;
            padding: 25px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .contest-card.ended {
            opacity: 0.7;
            border-color: #666;
        }

        .contest-card.ongoing {
            border-color: #00FF00;
            box-shadow: 0 0 15px rgba(0, 255, 0, 0.3);
        }

        .contest-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 215, 0, 0.1), transparent);
            transition: left 0.5s ease;
        }

        .contest-card:hover::before {
            left: 100%;
        }

        .contest-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(255, 215, 0, 0.3);
        }

        .contest-card.ongoing:hover {
            box-shadow: 0 10px 30px rgba(0, 255, 0, 0.3);
        }

        .contest-title {
            font-size: 1.4rem;
            font-weight: 600;
            color: #FFD700;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .contest-type {
            display: inline-block;
            background: linear-gradient(45deg, #FFD700, #FFA500);
            color: #000000;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 15px;
            text-transform: uppercase;
        }

        .contest-status {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-left: 10px;
            text-transform: uppercase;
        }

        .status-upcoming {
            background: rgba(255, 165, 0, 0.2);
            color: #FFA500;
            border: 1px solid #FFA500;
        }

        .status-ongoing {
            background: rgba(0, 255, 0, 0.2);
            color: #00FF00;
            border: 1px solid #00FF00;
            animation: pulse 2s infinite;
        }

        .status-ended {
            background: rgba(255, 0, 0, 0.2);
            color: #FF4444;
            border: 1px solid #FF4444;
        }

        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.6; }
            100% { opacity: 1; }
        }

        .contest-dates {
            color: #cccccc;
            margin-bottom: 20px;
            font-size: 0.95rem;
        }

        .contest-dates strong {
            color: #FFD700;
        }

        .contest-actions {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            margin-top: 20px;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 25px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-enroll {
            background: linear-gradient(45deg, #00FF00, #00CC00);
            color: #000000;
            box-shadow: 0 4px 15px rgba(0, 255, 0, 0.3);
        }

        .btn-enroll:hover {
            background: linear-gradient(45deg, #00CC00, #00FF00);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 255, 0, 0.4);
        }

        .btn-submitted {
            background: rgba(255, 215, 0, 0.2);
            color: #FFD700;
            border: 2px solid #FFD700;
            cursor: not-allowed;
        }

        .btn-submitted:before {
            content: '✅ ';
            margin-right: 8px;
        }

        .btn-disabled {
            background: rgba(102, 102, 102, 0.3);
            color: #666666;
            border: 2px solid #666666;
            cursor: not-allowed;
        }

        .btn-upcoming {
            background: rgba(255, 165, 0, 0.2);
            color: #FFA500;
            border: 2px solid #FFA500;
            cursor: not-allowed;
        }

        .btn-ended {
            background: rgba(255, 68, 68, 0.2);
            color: #FF4444;
            border: 2px solid #FF4444;
            cursor: not-allowed;
        }

        .divider {
            height: 2px;
            background: linear-gradient(90deg, transparent, #FFD700, transparent);
            margin: 20px 0;
            border: none;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            text-decoration: none;
            color: #FFD700;
            font-size: 1.1rem;
            font-weight: 600;
            padding: 12px 24px;
            border: 2px solid #FFD700;
            border-radius: 25px;
            transition: all 0.3s ease;
            background: rgba(255, 215, 0, 0.1);
        }

        .back-link:hover {
            background: #FFD700;
            color: #000000;
            transform: translateX(-5px);
            box-shadow: 0 4px 15px rgba(255, 215, 0, 0.3);
        }

        .back-link:before {
            content: '← ';
            margin-right: 8px;
            font-size: 1.2rem;
        }

        .contest-form {
            display: inline;
        }

        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }

            .header h2 {
                font-size: 2rem;
            }

            .contest-card {
                padding: 20px;
            }

            .contest-title {
                font-size: 1.2rem;
            }

            .contest-actions {
                justify-content: center;
            }

            .btn {
                padding: 10px 20px;
                font-size: 0.9rem;
            }

            .contest-status {
                margin-left: 0;
                margin-top: 5px;
                display: block;
                width: fit-content;
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .contest-card {
            animation: fadeIn 0.6s ease forwards;
        }

        .contest-card:nth-child(2) { animation-delay: 0.1s; }
        .contest-card:nth-child(3) { animation-delay: 0.2s; }
        .contest-card:nth-child(4) { animation-delay: 0.3s; }
        .contest-card:nth-child(5) { animation-delay: 0.4s; }
    </style>
</head>
<body>
    <div style="text-align: center; margin-top: 40px;">
        <a href="dashboard.php" class="back-link">Back</a>
    </div>
    <div class="container">


        <div class="header">
            <h2>All Contests</h2>
        </div>

        <?php if (count($contests) === 0): ?>
            <div class="no-contests">
                <p>No contests available at the moment.</p>
            </div>
        <?php else: ?>
            <div class="contests-grid">
                <?php foreach ($contests as $contest): ?>
                    <?php 
                        $status = getContestStatus($contest['start_date'], $contest['end_date']);
                        $isEnrolled = in_array($contest['id'], $submitted);
                        $canEnroll = ($status === 'ongoing' && !$isEnrolled);
                    ?>
                    <div class="contest-card <?= $status ?>">
                        <div class="contest-title">
                            <?= htmlspecialchars($contest['contest_name']) ?>
                        </div>
                        
                        <div class="contest-type">
                            <?= $contest['contest_type'] ?> | <?= $contest['type'] ?>
                            <span class="contest-status status-<?= $status ?>">
                                <?= ucfirst($status) ?>
                            </span>
                        </div>

                        <div class="contest-dates">
                            <strong>Start:</strong> <?= $contest['start_date'] ?> | 
                            <strong>End:</strong> <?= $contest['end_date'] ?>
                        </div>

                        <div class="contest-actions">
                            <?php if ($isEnrolled): ?>
                                <button class="btn btn-submitted" disabled>Enrolled</button>
                            <?php elseif ($canEnroll): ?>
                                <form class="contest-form" action="contest_entry.php" method="get">
                                    <input type="hidden" name="contest_id" value="<?= $contest['id'] ?>">
                                    <button type="submit" class="btn btn-enroll">Enroll Now</button>
                                </form>
                            <?php elseif ($status === 'upcoming'): ?>
                                <button class="btn btn-upcoming" disabled>Not Started Yet</button>
                            <?php else: ?>
                                <button class="btn btn-ended" disabled>Contest Ended</button>
                            <?php endif; ?>
                        </div>

                        <hr class="divider">
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- <div style="text-align: center; margin-top: 40px;">
            <a href="dashboard.php" class="back-link">Back to Dashboard</a>
        </div> -->
    </div>
</body>
</html>