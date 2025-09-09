<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    die("Access denied. Please log in.");
}

$user_id = $_SESSION['user_id'];

// Get balance or initialize
$stmt = $pdo->prepare("SELECT * FROM user_balance_table WHERE user_id = ?");
$stmt->execute([$user_id]);
$balance = $stmt->fetch();

if (!$balance) {
    $stmt = $pdo->prepare("INSERT INTO user_balance_table (user_id, total_deposit, total_withdrawal) VALUES (?, 0, 0)");
    $stmt->execute([$user_id]);
    $balance = ['total_deposit' => 0, 'total_withdrawal' => 0];
}

$total_deposit = $balance['total_deposit'];
$total_withdrawn = $balance['total_withdrawal'];
$available_balance = $total_deposit - $total_withdrawn;

// Check if withdrawals are blocked (when available balance is exactly 200)
$withdrawal_blocked = ($available_balance == 200);

// Handle form POST safely (PRG pattern)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $amount = $_POST['amount'];

    if (!is_numeric($amount) || $amount <= 0) {
        $_SESSION['message'] = "❌ Invalid amount.";
    } else {
        if (isset($_POST['deposit'])) {
            $stmt = $pdo->prepare("INSERT INTO deposits (user_id, amount, status) VALUES (?, ?, 'approved')");
            $stmt->execute([$user_id, $amount]);

            $stmt = $pdo->prepare("UPDATE user_balance_table SET total_deposit = total_deposit + ? WHERE user_id = ?");
            $stmt->execute([$amount, $user_id]);

            $_SESSION['message'] = "💰 Deposit of ₹$amount added successfully.";
        } elseif (isset($_POST['withdraw'])) {
            // Recalculate available balance after potential deposits
            $stmt = $pdo->prepare("SELECT * FROM user_balance_table WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $updated_balance = $stmt->fetch();
            $current_available = $updated_balance['total_deposit'] - $updated_balance['total_withdrawal'];
            
            // Check if withdrawals are blocked due to 200 available balance restriction
            if ($current_available == 200) {
                $_SESSION['message'] = "🚫 Withdrawals are currently blocked when your available balance is exactly ₹200. Please contact support for assistance.";
            } elseif ($amount > $current_available) {
                $_SESSION['message'] = "🛑 You can only withdraw up to ₹" . number_format($current_available, 2);
            } else {
                // Check if withdrawal would result in exactly 200 balance
                $balance_after_withdrawal = $current_available - $amount;
                if ($balance_after_withdrawal == 199) {
                    $_SESSION['message'] = "🚫 This withdrawal would leave your balance at exactly ₹200, which is not allowed. Please withdraw a different amount.";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO withdrawals (user_id, amount, status) VALUES (?, ?, 'pending')");
                    $stmt->execute([$user_id, $amount]);

                    $stmt = $pdo->prepare("UPDATE user_balance_table SET total_withdrawal = total_withdrawal + ? WHERE user_id = ?");
                    $stmt->execute([$amount, $user_id]);

                    $_SESSION['message'] = "💸 Withdrawal of ₹$amount submitted successfully.";
                }
            }
        }
    }

    header("Location: wallet.php");
    exit;
}

// Refresh balance
$stmt = $pdo->prepare("SELECT * FROM user_balance_table WHERE user_id = ?");
$stmt->execute([$user_id]);
$balance = $stmt->fetch();
$total_deposit = $balance['total_deposit'];
$total_withdrawn = $balance['total_withdrawal'];
$available_balance = $total_deposit - $total_withdrawn;

// Re-check withdrawal block status after refresh
$withdrawal_blocked = ($available_balance == 200);

// Fetch withdrawal history
$stmt = $pdo->prepare("SELECT amount, status, created_at FROM withdrawals WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$withdrawals = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wallet</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #000000 0%, #1a1a1a 50%, #000000 100%);
            color: #FFD700;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            padding: 20px;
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
            background: radial-gradient(circle at 20% 50%, rgba(255, 215, 0, 0.1) 0%, transparent 50%),
                        radial-gradient(circle at 80% 20%, rgba(255, 215, 0, 0.1) 0%, transparent 50%),
                        radial-gradient(circle at 40% 80%, rgba(255, 215, 0, 0.05) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
            position: relative;
        }

        .header h1 {
            font-size: clamp(2.5rem, 5vw, 4rem);
            font-weight: 700;
            background: linear-gradient(45deg, #FFD700, #FFA500, #FFD700);
            background-size: 200% 200%;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: shimmer 3s ease-in-out infinite;
            margin-bottom: 10px;
            text-shadow: 0 0 30px rgba(255, 215, 0, 0.3);
        }

        .header .subtitle {
            font-size: 1.1rem;
            opacity: 0.8;
            font-weight: 300;
        }

        @keyframes shimmer {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        .balance-dashboard {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .balance-card {
            background: linear-gradient(145deg, rgba(255, 215, 0, 0.1), rgba(0, 0, 0, 0.8));
            border: 2px solid transparent;
            background-clip: padding-box;
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            position: relative;
            backdrop-filter: blur(10px);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            overflow: hidden;
        }

        .balance-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            border-radius: 20px;
            padding: 2px;
            background: linear-gradient(45deg, #FFD700, transparent, #FFD700);
            mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            mask-composite: exclude;
            -webkit-mask-composite: xor;
        }

        .balance-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(255, 215, 0, 0.2);
        }

        .balance-card .icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            background: linear-gradient(45deg, #FFD700, #FFA500);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .balance-card .label {
            font-size: 0.9rem;
            opacity: 0.7;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 500;
        }

        .balance-card .amount {
            font-size: 2rem;
            font-weight: 700;
            color: #FFD700;
            text-shadow: 0 0 20px rgba(255, 215, 0, 0.4);
        }

        .available-balance {
            border: 2px solid #FFD700;
            background: linear-gradient(145deg, rgba(255, 215, 0, 0.15), rgba(0, 0, 0, 0.9));
            animation: pulse-glow 2s ease-in-out infinite alternate;
        }

        @keyframes pulse-glow {
            0% { box-shadow: 0 0 20px rgba(255, 215, 0, 0.3); }
            100% { box-shadow: 0 0 30px rgba(255, 215, 0, 0.6); }
        }

        .message {
            background: linear-gradient(90deg, rgba(50, 205, 50, 0.1), rgba(50, 205, 50, 0.2));
            border: 1px solid #32CD32;
            color: #32CD32;
            padding: 15px 25px;
            border-radius: 12px;
            margin: 20px auto;
            font-size: 1.1rem;
            font-weight: 500;
            text-align: center;
            max-width: 600px;
            animation: slideIn 0.5s ease-out;
        }

        /* Error message styling */
        .message:contains("❌"), .message:contains("🛑"), .message:contains("🚫") {
            background: linear-gradient(90deg, rgba(255, 68, 68, 0.1), rgba(255, 68, 68, 0.2));
            border: 1px solid #FF4444;
            color: #FF4444;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .withdrawal-warning {
            background: linear-gradient(90deg, rgba(255, 68, 68, 0.1), rgba(255, 68, 68, 0.2));
            border: 2px solid #FF4444;
            color: #FF4444;
            padding: 20px 25px;
            border-radius: 15px;
            margin: 20px auto 30px;
            font-size: 1.1rem;
            font-weight: 600;
            text-align: center;
            max-width: 600px;
            animation: slideIn 0.5s ease-out;
        }

        .withdrawal-warning i {
            font-size: 1.5rem;
            margin-right: 10px;
        }

        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin: 40px 0;
            flex-wrap: wrap;
        }

        .action-btn {
            background: linear-gradient(145deg, transparent, rgba(255, 215, 0, 0.1));
            border: 2px solid #FFD700;
            color: #FFD700;
            padding: 18px 40px;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            overflow: hidden;
            min-width: 180px;
        }

        .action-btn.disabled {
            background: linear-gradient(145deg, rgba(128, 128, 128, 0.2), rgba(64, 64, 64, 0.3));
            border: 2px solid #666;
            color: #666;
            cursor: not-allowed;
            opacity: 0.5;
        }

        .action-btn.disabled:hover {
            transform: none;
            box-shadow: none;
            background: linear-gradient(145deg, rgba(128, 128, 128, 0.2), rgba(64, 64, 64, 0.3));
            border: 2px solid #666;
            color: #666;
        }

        .action-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 215, 0, 0.2), transparent);
            transition: left 0.5s;
        }

        .action-btn:not(.disabled):hover::before {
            left: 100%;
        }

        .action-btn:not(.disabled):hover {
            background: linear-gradient(145deg, #FFD700, #FFA500);
            color: #000;
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(255, 215, 0, 0.4);
        }

        .action-btn i {
            margin-right: 10px;
            font-size: 1.2rem;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.9);
            backdrop-filter: blur(5px);
            animation: fadeIn 0.3s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background: linear-gradient(145deg, #1a1a1a, #000);
            border: 2px solid #FFD700;
            margin: 8% auto;
            padding: 40px;
            width: 90%;
            max-width: 450px;
            border-radius: 25px;
            position: relative;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.8);
            animation: slideUp 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(50px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .modal-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .modal-header h2 {
            font-size: 1.8rem;
            color: #FFD700;
            margin-bottom: 10px;
        }

        .close {
            position: absolute;
            right: 20px;
            top: 20px;
            font-size: 2rem;
            color: #FFD700;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(255, 215, 0, 0.1);
        }

        .close:hover {
            background: #FFD700;
            color: #000;
            transform: rotate(90deg);
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #FFD700;
        }

        input[type="number"] {
            width: 100%;
            padding: 18px 20px;
            background: rgba(255, 215, 0, 0.05);
            border: 2px solid rgba(255, 215, 0, 0.3);
            border-radius: 12px;
            color: #FFD700;
            font-size: 1.1rem;
            transition: all 0.3s ease;
        }

        input[type="number"]:focus {
            outline: none;
            border-color: #FFD700;
            background: rgba(255, 215, 0, 0.1);
            box-shadow: 0 0 20px rgba(255, 215, 0, 0.2);
        }

        input[type="submit"] {
            width: 100%;
            padding: 18px;
            background: linear-gradient(145deg, #FFD700, #FFA500);
            border: none;
            border-radius: 12px;
            color: #000;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        input[type="submit"]:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(255, 215, 0, 0.4);
        }

        .history-section {
            margin-top: 60px;
        }

        .history-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .history-header h2 {
            font-size: 2rem;
            color: #FFD700;
            margin-bottom: 10px;
        }

        .withdrawals-table {
            width: 100%;
            border-collapse: collapse;
            background: linear-gradient(145deg, rgba(255, 215, 0, 0.05), rgba(0, 0, 0, 0.8));
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
        }

        .withdrawals-table th {
            background: linear-gradient(145deg, #FFD700, #FFA500);
            color: #000;
            padding: 20px 15px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            border-bottom: 2px solid #FFD700;
        }

        .withdrawals-table td {
            padding: 18px 15px;
            border-bottom: 1px solid rgba(255, 215, 0, 0.2);
            transition: background-color 0.3s ease;
        }

        .withdrawals-table tr:hover td {
            background: rgba(255, 215, 0, 0.1);
        }

        .status-pending {
            color: #FFA500;
            font-weight: 600;
        }

        .status-approved {
            color: #32CD32;
            font-weight: 600;
        }

        .status-rejected {
            color: #FF4444;
            font-weight: 600;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: rgba(255, 215, 0, 0.6);
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        @media (max-width: 768px) {
            body {
                padding: 15px;
            }
            
            .balance-dashboard {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .action-buttons {
                flex-direction: column;
                align-items: center;
                gap: 20px;
            }
            
            .action-btn {
                width: 100%;
                max-width: 300px;
            }
            
            .modal-content {
                margin: 15% auto;
                padding: 30px 25px;
            }
            
            .withdrawals-table {
                font-size: 0.9rem;
            }
            
            .withdrawals-table th,
            .withdrawals-table td {
                padding: 12px 8px;
            }
        }
        .top-right {
            position: absolute;
            top: 20px;
            right: 20px;
        }

        .back-link {
            background-color: black;
            color: gold;
            padding: 10px 20px;
            text-decoration: none;
            border: 2px solid gold;
            border-radius: 5px;
            font-weight: bold;
            transition: background-color 0.3s, color 0.3s;
        }

        .back-link:hover {
            background-color: gold;
            color: black;
        }

    </style>
</head>
<body>
     <div class="top-right">
        <a href="dashboard.php" class="back-link">Back</a>
    </div>
    <div class="container">
        
        <div class="header">
            <h1><i class="fas fa-wallet"></i>Wallet</h1>
            <p class="subtitle">Manage your finances with elegance</p>
        </div>

        <div class="balance-dashboard">
            <div class="balance-card">
                <div class="icon"><i class="fas fa-arrow-down"></i></div>
                <div class="label">Total Deposited</div>
                <div class="amount">₹<?= number_format($total_deposit, 2) ?></div>
            </div>
            
            <div class="balance-card">
                <div class="icon"><i class="fas fa-arrow-up"></i></div>
                <div class="label">Total Withdrawn</div>
                <div class="amount">₹<?= number_format($total_withdrawn, 2) ?></div>
            </div>
            
            <div class="balance-card available-balance">
                <div class="icon"><i class="fas fa-coins"></i></div>
                <div class="label">Available Balance</div>
                <div class="amount">₹<?= number_format($available_balance, 2) ?></div>
            </div>
        </div>

        <?php
        if (isset($_SESSION['message'])) {
            echo '<div class="message">' . htmlspecialchars($_SESSION['message']) . '</div>';
            unset($_SESSION['message']);
        }
        ?>

        <?php if ($withdrawal_blocked): ?>
            <div class="withdrawal-warning">
                <i class="fas fa-exclamation-triangle"></i>
                Withdrawals are currently restricted when your available balance is exactly ₹200. Please contact support for assistance.
            </div>
        <?php endif; ?>

        <div class="action-buttons">
            <button class="action-btn" onclick="document.getElementById('depositModal').style.display='block'">
                <i class="fas fa-plus-circle"></i> Add Deposit
            </button>
            <button class="action-btn <?= $withdrawal_blocked ? 'disabled' : '' ?>" 
                    <?= $withdrawal_blocked ? 'disabled title="Withdrawals are blocked when balance is ₹200"' : 'onclick="document.getElementById(\'withdrawModal\').style.display=\'block\'"' ?>>
                <i class="fas fa-money-bill-wave"></i> Withdraw
            </button>
        </div>

        <!-- Deposit Modal -->
        <div id="depositModal" class="modal">
            <div class="modal-content">
                <span class="close" onclick="document.getElementById('depositModal').style.display='none'">&times;</span>
                <div class="modal-header">
                    <h2><i class="fas fa-plus-circle"></i> Add Deposit</h2>
                    <p>Enter the amount you want to deposit</p>
                </div>
                <form method="post">
                    <div class="form-group">
                        <label for="deposit-amount">Amount (₹)</label>
                        <input type="number" id="deposit-amount" name="amount" step="0.01" placeholder="0.00" required>
                    </div>
                    <input type="submit" name="deposit" value="Confirm Deposit">
                </form>
            </div>
        </div>

        <!-- Withdraw Modal -->
        <div id="withdrawModal" class="modal">
            <div class="modal-content">
                <span class="close" onclick="document.getElementById('withdrawModal').style.display='none'">&times;</span>
                <div class="modal-header">
                    <h2><i class="fas fa-money-bill-wave"></i> Withdraw Funds</h2>
                    <p>Maximum withdrawal: ₹<?= number_format($available_balance, 2) ?></p>
                </div>
                <form method="post">
                    <div class="form-group">
                        <label for="withdraw-amount">Amount (₹)</label>
                        <input type="number" id="withdraw-amount" name="amount" step="0.01" placeholder="0.00" max="<?= $available_balance ?>" required>
                    </div>
                    <input type="submit" name="withdraw" value="Request Withdrawal">
                </form>
            </div>
        </div>

        <?php if (!empty($withdrawals)): ?>
            <div class="history-section">
                <div class="history-header">
                    <h2><i class="fas fa-history"></i> Withdrawal History</h2>
                    <p>Track your withdrawal requests and their status</p>
                </div>
                <table class="withdrawals-table">
                    <thead>
                        <tr>
                            <th><i class="fas fa-money-bill"></i> Amount</th>
                            <th><i class="fas fa-info-circle"></i> Status</th>
                            <th><i class="fas fa-calendar"></i> Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($withdrawals as $w): ?>
                            <tr>
                                <td>₹<?= number_format($w['amount'], 2) ?></td>
                                <td>
                                    <span class="status-<?= strtolower($w['status']) ?>">
                                        <?= htmlspecialchars(ucfirst($w['status'])) ?>
                                    </span>
                                </td>
                                <td><?= date('M d, Y - H:i', strtotime($w['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h3>No withdrawal history yet</h3>
                <p>Your withdrawal requests will appear here</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Modal functionality - only allow withdraw modal if withdrawals are not blocked
        function openWithdrawModal() {
            <?php if (!$withdrawal_blocked): ?>
            document.getElementById('withdrawModal').style.display = 'block';
            <?php else: ?>
            alert('Withdrawals are currently blocked when your available balance is exactly ₹200. Please contact support.');
            <?php endif; ?>
        }

        window.onclick = function(event) {
            const depositModal = document.getElementById('depositModal');
            const withdrawModal = document.getElementById('withdrawModal');
            
            if (event.target == depositModal) {
                depositModal.style.display = "none";
            }
            if (event.target == withdrawModal) {
                withdrawModal.style.display = "none";
            }
        }

        // Close modal with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                document.getElementById('depositModal').style.display = 'none';
                document.getElementById('withdrawModal').style.display = 'none';
            }
        });

        // Auto-hide success messages
        setTimeout(function() {
            const message = document.querySelector('.message');
            if (message) {
                message.style.opacity = '0';
                message.style.transform = 'translateY(-20px)';
                setTimeout(() => message.remove(), 300);
            }
        }, 5000);
    </script>
</body>
</html>