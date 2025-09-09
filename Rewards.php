<?php
// Reward.php (User Panel)

// Include your DB connection (PDO instance is $pdo)
include 'db.php';

// Fetch rewards from DB
$sql = "SELECT * FROM rewards ORDER BY created_at DESC";
$stmt = $pdo->query($sql);
$rewards = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Rewards</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        
        :root {
            --gold: #FFD700;
            --dark-gold: #B8860B;
            --light-gold: #FFF8DC;
            --black: #000000;
            --dark-gray: #1a1a1a;
            --light-gray: #333333;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, var(--dark-gray) 0%, var(--black) 100%);
            min-height: 100vh;
            color: #fff;
        }

        .golden-header {
            background: linear-gradient(45deg, var(--gold), var(--dark-gold));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-align: center;
            font-weight: 700;
            text-shadow: 0 0 30px rgba(255, 215, 0, 0.3);
            margin-bottom: 2rem;
            position: relative;
        }

        .golden-header::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 3px;
            background: linear-gradient(45deg, var(--gold), var(--dark-gold));
            border-radius: 2px;
        }

        .reward-card {
            background: linear-gradient(135deg, var(--light-gray) 0%, var(--dark-gray) 100%);
            border: 2px solid transparent;
            border-radius: 20px;
            padding: 25px;
            margin: 15px 0;
            text-align: center;
            box-shadow: 
                0 15px 35px rgba(0, 0, 0, 0.5),
                0 5px 15px rgba(0, 0, 0, 0.3),
                inset 0 1px 0 rgba(255, 215, 0, 0.1);
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
        }

        .reward-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 215, 0, 0.1), transparent);
            transition: left 0.5s ease;
        }

        .reward-card:hover::before {
            left: 100%;
        }

        .reward-card:hover {
            transform: translateY(-10px) scale(1.02);
            border: 2px solid var(--gold);
            box-shadow: 
                0 25px 50px rgba(0, 0, 0, 0.7),
                0 10px 30px rgba(255, 215, 0, 0.2),
                inset 0 1px 0 rgba(255, 215, 0, 0.2);
        }

        .reward-card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 15px;
            margin-bottom: 20px;
            border: 3px solid var(--gold);
            transition: all 0.3s ease;
            filter: brightness(0.9);
        }

        .reward-card:hover img {
            filter: brightness(1.1);
            transform: scale(1.05);
        }

        .reward-card h5 {
            color: var(--gold);
            font-weight: 600;
            margin-bottom: 15px;
            font-size: 1.3rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.5);
        }

        .reward-card p {
            color: #e0e0e0;
            line-height: 1.6;
            margin-bottom: 20px;
            font-weight: 300;
        }

        .reward-date {
            background: linear-gradient(45deg, var(--gold), var(--dark-gold));
            color: var(--black);
            padding: 8px 15px;
            border-radius: 25px;
            font-size: 0.85rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(255, 215, 0, 0.3);
        }

        .no-image-placeholder {
            width: 100%;
            height: 200px;
            background: linear-gradient(135deg, var(--dark-gray), var(--light-gray));
            border: 2px dashed var(--gold);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            color: var(--gold);
            font-size: 1.2rem;
            font-weight: 500;
        }

        .no-rewards {
            text-align: center;
            padding: 60px 20px;
            background: linear-gradient(135deg, var(--light-gray), var(--dark-gray));
            border-radius: 20px;
            border: 2px solid var(--gold);
            color: var(--gold);
            font-size: 1.2rem;
            font-weight: 500;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5);
        }

        .container {
            position: relative;
        }

        .floating-particles {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
        }

        .particle {
            position: absolute;
            width: 4px;
            height: 4px;
            background: var(--gold);
            border-radius: 50%;
            opacity: 0.6;
            animation: float 6s infinite ease-in-out;
        }

        .particle:nth-child(odd) {
            animation-delay: 1s;
        }

        .particle:nth-child(even) {
            animation-delay: 3s;
        }

        @keyframes float {
            0%, 100% {
                transform: translateY(0) rotate(0deg);
                opacity: 0.6;
            }
            50% {
                transform: translateY(-100px) rotate(180deg);
                opacity: 1;
            }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .reward-card {
                margin: 10px 0;
                padding: 20px;
            }
            
            .reward-card img,
            .no-image-placeholder {
                height: 150px;
            }
            
            .golden-header {
                font-size: 2rem;
            }
        }

        /* Loading animation for images */
        .reward-card img {
            opacity: 0;
            animation: fadeIn 0.5s ease forwards;
        }

        @keyframes fadeIn {
            to {
                opacity: 1;
            }
        }
    </style>
</head>
<body>
    <!-- Floating Particles Background -->
    <div class="floating-particles">
        <div class="particle" style="left: 10%; top: 20%; animation-delay: 0s;"></div>
        <div class="particle" style="left: 20%; top: 80%; animation-delay: 1s;"></div>
        <div class="particle" style="left: 60%; top: 30%; animation-delay: 2s;"></div>
        <div class="particle" style="left: 80%; top: 70%; animation-delay: 3s;"></div>
        <div class="particle" style="left: 30%; top: 60%; animation-delay: 4s;"></div>
        <div class="particle" style="left: 90%; top: 20%; animation-delay: 5s;"></div>
    </div>

    <div class="container mt-5">
        <h2 class="golden-header">
            <i class="fas fa-trophy"></i> Available Rewards <i class="fas fa-star"></i>
        </h2>
        
        <div class="row">
            <?php if (!empty($rewards)): ?>
                <?php foreach ($rewards as $reward): ?>
                    <div class="col-lg-4 col-md-6 col-sm-12">
                        <div class="reward-card">
                            <?php if (!empty($reward['image'])): ?>
                                <img src="api/getRewardImage.php?id=<?php echo $reward['id']; ?>" 
                                     alt="Reward Image"
                                     loading="lazy">
                            <?php else: ?>
                                <div class="no-image-placeholder">
                                    <i class="fas fa-image fa-2x"></i>
                                    <span style="margin-left: 10px;">No Image Available</span>
                                </div>
                            <?php endif; ?>
                            
                            <h5>
                                <i class="fas fa-gift"></i>
                                <?php echo htmlspecialchars($reward['title']); ?>
                            </h5>
                            
                            <p><?php echo nl2br(htmlspecialchars($reward['description'])); ?></p>
                            
                            <div class="reward-date">
                                <i class="fas fa-calendar-alt"></i>
                                <?php echo date("d M Y H:i", strtotime($reward['created_at'])); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="no-rewards">
                        <i class="fas fa-exclamation-triangle fa-3x mb-3"></i>
                        <p>No rewards available right now.</p>
                        <small>Check back soon for exciting new rewards!</small>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>