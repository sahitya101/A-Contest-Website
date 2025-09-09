<?php
// Offers.php (User Panel)

// Include DB connection
include 'db.php';
session_start();

// Example: Assume you store logged in user id in session
$userId = $_SESSION['user_id'] ?? null;

// Prepare SQL
if ($userId) {
    // Fetch both user-specific offers + global offers
    $sql = "SELECT * FROM offers 
            WHERE (type = 'user' AND user_id = :userId)
               OR (type = 'all')
            AND valid_from <= CURDATE() 
            AND valid_to >= CURDATE()
            ORDER BY created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['userId' => $userId]);
} else {
    // Fetch only global offers
    $sql = "SELECT * FROM offers 
            WHERE type = 'all'
              AND valid_from <= CURDATE() 
              AND valid_to >= CURDATE()
            ORDER BY created_at DESC";
    $stmt = $pdo->query($sql);
}

$offers = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Offers</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-gold: #FFD700;
            --dark-gold: #B8860B;
            --light-gold: #FFEC8C;
            --deep-black: #0D0D0D;
            --card-black: #1A1A1A;
            --text-gold: #F4E04D;
            --gradient-gold: linear-gradient(135deg, #FFD700 0%, #FFA500 100%);
            --gradient-dark: linear-gradient(135deg, #0D0D0D 0%, #2C2C2C 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--gradient-dark);
            min-height: 100vh;
            color: #fff;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 80%, rgba(255, 215, 0, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 165, 0, 0.1) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
        }

        .main-header {
            background: var(--gradient-gold);
            padding: 2rem 0;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .main-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: repeating-linear-gradient(
                45deg,
                transparent,
                transparent 10px,
                rgba(0, 0, 0, 0.05) 10px,
                rgba(0, 0, 0, 0.05) 20px
            );
            animation: shimmer 4s linear infinite;
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        .main-header h2 {
            color: var(--deep-black);
            font-weight: 700;
            font-size: 2.5rem;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
            position: relative;
            z-index: 2;
            margin: 0;
        }

        .main-header .subtitle {
            color: var(--deep-black);
            font-size: 1.1rem;
            font-weight: 400;
            margin-top: 0.5rem;
            position: relative;
            z-index: 2;
            opacity: 0.8;
        }

        .container {
            position: relative;
            z-index: 1;
        }

        .offers-grid {
            padding: 3rem 0;
        }

        .offer-card {
            background: var(--card-black);
            border: 2px solid transparent;
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            transition: all 0.4s ease;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
        }

        .offer-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--gradient-gold);
            border-radius: 18px;
            padding: 2px;
            z-index: -1;
            opacity: 0;
            transition: opacity 0.4s ease;
        }

        .offer-card:hover::before {
            opacity: 1;
        }

        .offer-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(255, 215, 0, 0.3);
        }

        .offer-card::after {
            content: '';
            position: absolute;
            top: 2px;
            left: 2px;
            right: 2px;
            bottom: 2px;
            background: var(--card-black);
            border-radius: 16px;
            z-index: -1;
        }

        .coupon-badge {
            background: var(--gradient-gold);
            color: var(--deep-black);
            padding: 0.8rem 1.5rem;
            border-radius: 25px;
            font-weight: 600;
            font-size: 1.1rem;
            display: inline-block;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 15px rgba(255, 215, 0, 0.4);
            border: none;
            position: relative;
            overflow: hidden;
        }

        .coupon-badge::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.6s ease;
        }

        .offer-card:hover .coupon-badge::before {
            left: 100%;
        }

        .discount-info {
            margin-bottom: 1.5rem;
        }

        .discount-amount, .discount-percent {
            background: rgba(255, 215, 0, 0.1);
            border: 1px solid var(--primary-gold);
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
            position: relative;
        }

        .discount-amount strong, .discount-percent strong {
            color: var(--primary-gold);
            font-weight: 600;
        }

        .discount-value {
            color: #fff;
            font-size: 1.2rem;
            font-weight: 700;
        }

        .validity-info {
            background: rgba(255, 215, 0, 0.05);
            border-left: 4px solid var(--primary-gold);
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 0 10px 10px 0;
        }

        .validity-info strong {
            color: var(--primary-gold);
        }

        .date-text {
            color: #ccc;
            font-weight: 500;
        }

        .offer-meta {
            text-align: center;
            padding-top: 1rem;
            border-top: 1px solid rgba(255, 215, 0, 0.2);
            margin-top: 1.5rem;
        }

        .offer-meta .text-muted {
            color: #888 !important;
            font-size: 0.9rem;
        }

        .no-offers {
            text-align: center;
            padding: 4rem 2rem;
            background: var(--card-black);
            border-radius: 20px;
            border: 2px solid rgba(255, 215, 0, 0.2);
            margin: 2rem 0;
        }

        .no-offers i {
            font-size: 4rem;
            color: var(--primary-gold);
            margin-bottom: 1.5rem;
            opacity: 0.7;
        }

        .no-offers h4 {
            color: var(--primary-gold);
            margin-bottom: 1rem;
            font-weight: 600;
        }

        .no-offers p {
            color: #ccc;
            font-size: 1.1rem;
        }

        .floating-elements {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
        }

        .floating-icon {
            position: absolute;
            color: rgba(255, 215, 0, 0.1);
            animation: float 6s ease-in-out infinite;
        }

        .floating-icon:nth-child(1) { top: 10%; left: 10%; animation-delay: 0s; }
        .floating-icon:nth-child(2) { top: 20%; right: 10%; animation-delay: 1s; }
        .floating-icon:nth-child(3) { bottom: 30%; left: 15%; animation-delay: 2s; }
        .floating-icon:nth-child(4) { bottom: 20%; right: 20%; animation-delay: 3s; }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            25% { transform: translateY(-20px) rotate(5deg); }
            50% { transform: translateY(-40px) rotate(0deg); }
            75% { transform: translateY(-20px) rotate(-5deg); }
        }

        .offer-icon {
            color: var(--primary-gold);
            font-size: 1.5rem;
            margin-right: 0.5rem;
            vertical-align: middle;
        }

        .btn-copy {
            background: var(--gradient-gold);
            color: var(--deep-black);
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
            font-size: 0.9rem;
        }

        .btn-copy:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(255, 215, 0, 0.4);
        }

        @media (max-width: 768px) {
            .main-header h2 {
                font-size: 2rem;
            }
            
            .offer-card {
                margin-bottom: 1.5rem;
                padding: 1.5rem;
            }
            
            .coupon-badge {
                font-size: 1rem;
                padding: 0.6rem 1.2rem;
            }
        }

        .pulse-animation {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
    </style>
</head>
<body>
    <!-- Floating Background Elements -->
    <div class="floating-elements">
        <i class="fas fa-tags floating-icon fa-3x"></i>
        <i class="fas fa-gift floating-icon fa-2x"></i>
        <i class="fas fa-star floating-icon fa-3x"></i>
        <i class="fas fa-crown floating-icon fa-2x"></i>
    </div>

    <!-- Header Section -->
    <div class="main-header">
        <div class="container">
            <h2><i class="fas fa-fire offer-icon"></i>Exclusive Offers</h2>
            <p class="subtitle">Discover amazing deals crafted just for you</p>
        </div>
    </div>

    <div class="container">
        <div class="offers-grid">
            <div class="row">
                <?php if (!empty($offers)): ?>
                    <?php foreach ($offers as $offer): ?>
                        <div class="col-lg-4 col-md-6">
                            <div class="offer-card">
                                <div class="text-center mb-3">
                                    <i class="fas fa-ticket-alt offer-icon fa-2x mb-3"></i>
                                    <div class="coupon-badge pulse-animation">
                                        <i class="fas fa-tag me-2"></i>
                                        <?php echo htmlspecialchars($offer['coupon_code']); ?>
                                        <button class="btn-copy ms-2" onclick="copyToClipboard('<?php echo htmlspecialchars($offer['coupon_code']); ?>')" title="Copy Code">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="discount-info">
                                    <?php if (!empty($offer['discount_amount'])): ?>
                                        <div class="discount-amount">
                                            <i class="fas fa-rupee-sign offer-icon"></i>
                                            <strong>Flat Discount:</strong>
                                            <div class="discount-value">₹<?php echo htmlspecialchars($offer['discount_amount']); ?> OFF</div>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($offer['discount_percent'])): ?>
                                        <div class="discount-percent">
                                            <i class="fas fa-percentage offer-icon"></i>
                                            <strong>Percentage Off:</strong>
                                            <div class="discount-value"><?php echo htmlspecialchars($offer['discount_percent']); ?>% OFF</div>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="validity-info">
                                    <i class="fas fa-calendar-alt offer-icon"></i>
                                    <strong>Valid Period:</strong><br>
                                    <span class="date-text">
                                        <?php echo date("d M Y", strtotime($offer['valid_from'])); ?> 
                                        <i class="fas fa-arrow-right mx-2" style="color: var(--primary-gold);"></i>
                                        <?php echo date("d M Y", strtotime($offer['valid_to'])); ?>
                                    </span>
                                </div>

                                <div class="offer-meta">
                                    <small class="text-muted">
                                        <i class="fas fa-clock me-1"></i>
                                        Added on: <?php echo date("d M Y H:i", strtotime($offer['created_at'])); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="no-offers">
                            <i class="fas fa-gift"></i>
                            <h4>No Active Offers</h4>
                            <p>Check back soon for exciting new deals and discounts!</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(function() {
                // Show success feedback
                const btn = event.target.closest('.btn-copy');
                const originalIcon = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check"></i>';
                btn.style.background = '#28a745';
                
                setTimeout(() => {
                    btn.innerHTML = originalIcon;
                    btn.style.background = '';
                }, 2000);
            }).catch(function() {
                // Fallback for older browsers
                const textArea = document.createElement('textarea');
                textArea.value = text;
                document.body.appendChild(textArea);
                textArea.select();
                document.execCommand('copy');
                document.body.removeChild(textArea);
                
                // Show success feedback
                const btn = event.target.closest('.btn-copy');
                const originalIcon = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check"></i>';
                btn.style.background = '#28a745';
                
                setTimeout(() => {
                    btn.innerHTML = originalIcon;
                    btn.style.background = '';
                }, 2000);
            });
        }

        // Add subtle animations on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        // Observe all offer cards for animation
        document.addEventListener('DOMContentLoaded', () => {
            const cards = document.querySelectorAll('.offer-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(30px)';
                card.style.transition = `opacity 0.6s ease ${index * 0.1}s, transform 0.6s ease ${index * 0.1}s`;
                observer.observe(card);
            });
        });
    </script>
</body>
</html>