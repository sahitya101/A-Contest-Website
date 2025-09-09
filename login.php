<?php 
$error_message = '';
if (isset($_GET['error']) && $_GET['error'] == 1) {
    $error_message = 'Invalid email/phone or password.';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>DhanMasti - Login</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" sizes="32x32" href="assets/images/loader.png" />
    <meta name="description" content="DhanMasti - Login to your account to access exclusive contests and financial opportunities." />

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Raleway:wght@300;400;500;600;700;800;900&family=Rubik:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Bootstrap CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- Animate.css -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-black: #000000;
            --deep-black: #0a0a0a;
            --golden: #ffd700;
            --dark-gold: #b8860b;
            --light-gold: #fff8dc;
            --error-red: #ff4757;
            --error-bg: rgba(255, 71, 87, 0.1);
            --golden-glow: rgba(255, 215, 0, 0.1);
            --golden-shadow: rgba(255, 215, 0, 0.3);
            --gradient-primary: linear-gradient(135deg, var(--primary-black) 0%, var(--deep-black) 100%);
            --gradient-golden: linear-gradient(135deg, var(--golden), var(--dark-gold));
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: var(--gradient-primary);
            min-height: 100vh;
            font-family: 'Raleway', sans-serif;
            color: var(--light-gold);
            line-height: 1.6;
        }

        /* Custom Cursor */
        .custom-cursor__cursor,
        .custom-cursor__cursor-two {
            position: fixed;
            width: 20px;
            height: 20px;
            border: 2px solid var(--golden);
            border-radius: 50%;
            pointer-events: none;
            z-index: 9999;
            transition: all 0.1s ease;
        }

        .custom-cursor__cursor-two {
            width: 40px;
            height: 40px;
            border-color: rgba(255, 215, 0, 0.3);
        }

        /* Preloader */
        .preloader {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            transition: opacity 0.5s ease;
        }

        .preloader.hide {
            opacity: 0;
            pointer-events: none;
        }

        .preloader__spinner {
            width: 60px;
            height: 60px;
            border: 3px solid rgba(255, 215, 0, 0.3);
            border-top: 3px solid var(--golden);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Header */
        .main-header {
            background: rgba(0, 0, 0, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--golden);
            box-shadow: 0 2px 20px var(--golden-glow);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            padding: 1rem 0;
        }

        .main-header__logo img {
            max-height: 50px;
            width: auto;
        }

        .main-menu__list {
            list-style: none;
            display: flex;
            align-items: center;
            gap: 2rem;
            margin: 0;
            padding: 0;
        }

        .main-menu__list li a {
            color: var(--light-gold);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            position: relative;
            padding: 0.5rem 0;
        }

        .main-menu__list li a:hover {
            color: var(--golden);
            text-shadow: 0 0 10px var(--golden-shadow);
        }

        .main-menu__list li a::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--gradient-golden);
            transition: width 0.3s ease;
        }

        .main-menu__list li a:hover::after {
            width: 100%;
        }

        .mobile-nav__btn {
            display: none;
            flex-direction: column;
            gap: 4px;
            cursor: pointer;
            padding: 0.5rem;
        }

        .mobile-nav__btn span {
            width: 25px;
            height: 3px;
            background: var(--golden);
            transition: all 0.3s ease;
        }

        /* Main Content */
        .main-content {
            padding-top: 100px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
        }

        .main-content::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 20%, var(--golden-glow) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, var(--golden-glow) 0%, transparent 50%);
            pointer-events: none;
        }

        /* Error Message */
        .error-message {
            background: var(--error-bg);
            border: 2px solid var(--error-red);
            color: var(--error-red);
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            text-align: center;
            font-weight: 500;
            position: relative;
            animation: shake 0.5s ease-in-out;
        }

        .error-message i {
            margin-right: 0.5rem;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        /* Login Form */
        .login-wrapper {
            background: linear-gradient(145deg, rgba(0, 0, 0, 0.9), rgba(10, 10, 10, 0.95));
            border: 2px solid var(--golden);
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 
                0 20px 60px rgba(0, 0, 0, 0.5),
                0 0 40px var(--golden-shadow),
                inset 0 1px 0 rgba(255, 215, 0, 0.2);
            position: relative;
            backdrop-filter: blur(10px);
            overflow: hidden;
            max-width: 500px;
            margin: 0 auto;
        }

        .login-wrapper::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: conic-gradient(from 0deg, transparent, var(--golden-glow), transparent);
            animation: rotate 20s linear infinite;
            z-index: -1;
        }

        @keyframes rotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .login-title {
            color: var(--golden);
            font-size: 2.5rem;
            font-weight: 700;
            text-align: center;
            margin-bottom: 2rem;
            position: relative;
            text-shadow: 0 0 20px var(--golden-shadow);
        }

        .login-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: var(--gradient-golden);
            border-radius: 2px;
        }

        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .form-control {
            width: 100%;
            padding: 1rem 1.5rem;
            background: rgba(0, 0, 0, 0.8);
            border: 2px solid rgba(255, 215, 0, 0.3);
            border-radius: 15px;
            color: var(--light-gold);
            font-size: 1rem;
            transition: all 0.3s ease;
            box-shadow: inset 0 2px 10px rgba(0, 0, 0, 0.3);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--golden);
            box-shadow: 
                inset 0 2px 10px rgba(0, 0, 0, 0.3),
                0 0 20px var(--golden-shadow);
            transform: translateY(-2px);
        }

        .form-control::placeholder {
            color: rgba(255, 248, 220, 0.6);
        }

        .checkbox-wrapper {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 1.5rem 0;
        }

        .checkbox-wrapper input[type="checkbox"] {
            width: 20px;
            height: 20px;
            accent-color: var(--golden);
        }

        .checkbox-wrapper label {
            color: var(--light-gold);
            font-size: 0.9rem;
            cursor: pointer;
        }

        .btn-primary {
            background: var(--gradient-golden);
            color: var(--primary-black);
            padding: 1rem 2.5rem;
            border: none;
            border-radius: 25px;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            text-transform: uppercase;
            letter-spacing: 1px;
            box-shadow: 0 8px 25px rgba(255, 215, 0, 0.3);
            width: 100%;
            margin-top: 1rem;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 35px rgba(255, 215, 0, 0.4);
            background: linear-gradient(135deg, var(--dark-gold), var(--golden));
        }

        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .btn-primary:hover::before {
            left: 100%;
        }

        .forgot-password {
            text-align: center;
            margin-top: 1rem;
        }

        .forgot-password a {
            color: var(--golden);
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .forgot-password a:hover {
            color: var(--light-gold);
            text-shadow: 0 0 10px var(--golden-shadow);
        }

        .register-link {
            text-align: center;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid rgba(255, 215, 0, 0.2);
        }

        .register-link p {
            color: var(--light-gold);
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .register-link a {
            color: var(--golden);
            text-decoration: none;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            position: relative;
            padding: 0.5rem 1.5rem;
            border: 2px solid var(--golden);
            border-radius: 20px;
            display: inline-block;
        }

        .register-link a:hover {
            background: var(--golden);
            color: var(--primary-black);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px var(--golden-shadow);
        }

        /* Newsletter Section */
        .newsletter {
            background: rgba(0, 0, 0, 0.95);
            border-top: 1px solid var(--golden);
            padding: 4rem 0;
        }

        .newsletter-title {
            color: var(--golden);
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .newsletter-text {
            color: var(--light-gold);
            margin-bottom: 2rem;
        }

        .newsletter-form {
            display: flex;
            gap: 1rem;
            max-width: 500px;
        }

        .newsletter-form input {
            flex: 1;
            padding: 1rem;
            background: rgba(0, 0, 0, 0.8);
            border: 2px solid rgba(255, 215, 0, 0.3);
            color: var(--light-gold);
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .newsletter-form input:focus {
            outline: none;
            border-color: var(--golden);
            box-shadow: 0 0 15px var(--golden-shadow);
        }

        .newsletter-form button {
            padding: 1rem 2rem;
            background: var(--gradient-golden);
            color: var(--primary-black);
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .newsletter-form button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px var(--golden-shadow);
        }

        /* Footer */
        .footer {
            background: var(--primary-black);
            border-top: 2px solid var(--golden);
            padding: 3rem 0 1rem;
        }

        .footer-widget {
            margin-bottom: 2rem;
        }

        .footer-logo img {
            max-height: 60px;
            width: auto;
        }

        .footer-title {
            color: var(--golden);
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .footer-info {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .footer-info li {
            color: var(--light-gold);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .footer-info li i {
            color: var(--golden);
            width: 20px;
        }

        .footer-info li a {
            color: var(--light-gold);
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .footer-info li a:hover {
            color: var(--golden);
        }

        .footer-social {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }

        .footer-social a {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: rgba(255, 215, 0, 0.1);
            color: var(--golden);
            border-radius: 50%;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .footer-social a:hover {
            background: var(--golden);
            color: var(--primary-black);
            transform: translateY(-3px);
        }

        .footer-bottom {
            border-top: 1px solid rgba(255, 215, 0, 0.2);
            padding-top: 2rem;
            margin-top: 2rem;
            text-align: center;
        }

        .footer-bottom p {
            color: var(--light-gold);
            margin: 0;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .main-menu__list {
                display: none;
            }
            
            .mobile-nav__btn {
                display: flex;
            }
            
            .login-wrapper {
                padding: 2rem 1.5rem;
                margin: 1rem;
            }
            
            .login-title {
                font-size: 2rem;
            }
            
            .newsletter-form {
                flex-direction: column;
            }
            
            .newsletter-form button {
                width: 100%;
            }
        }

        /* Utility Classes */
        .text-center {
            text-align: center;
        }

        .mt-4 {
            margin-top: 1.5rem;
        }

        .mb-4 {
            margin-bottom: 1.5rem;
        }

        .animate__animated {
            animation-duration: 1s;
            animation-fill-mode: both;
        }

        .animate__fadeInUp {
            animation-name: fadeInUp;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translate3d(0, 40px, 0);
            }
            to {
                opacity: 1;
                transform: translate3d(0, 0, 0);
            }
        }
    </style>
</head>

<body class="custom-cursor">
    <!-- Custom Cursor -->
    <div class="custom-cursor__cursor"></div>
    <div class="custom-cursor__cursor-two"></div>

    <!-- Preloader -->
    <div class="preloader" id="preloader">
        <div class="preloader__spinner"></div>
    </div>

    <!-- Header -->
    <header class="main-header">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-3">
                <div class="main-header__logo">
                    <a href="index.php">
                        <img src="assets/images/dhan.png" alt="DhanMasti" />
                    </a>
                </div>
            </div>
            <div class="col-lg-6">
                <!-- Empty space for layout -->
            </div>
            <div class="col-lg-3">
                <nav class="main-menu">
                    <ul class="main-menu__list">
                        <li><a href="index.php">Home</a></li>
                        <li><a href="about.php">About</a></li>
                        <li><a href="contest.php">Contest</a></li>
                        <li><a href="login.php">Login</a></li>
                    </ul>
                </nav>
                <div class="mobile-nav__btn">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </div>
        </div>
    </div>
</header>

    <!-- Main Content -->
    <main class="main-content">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="login-wrapper animate__animated animate__fadeInUp">
                        <h2 class="login-title">Welcome </h2>
                        
                        <?php if (!empty($error_message)): ?>
                            <div class="error-message">
                                <i class="fas fa-exclamation-triangle"></i>
                                <?php echo htmlspecialchars($error_message); ?>
                            </div>
                        <?php endif; ?>
                        
                        <form class="login-form" method="POST" action="logins.php">
                            <div class="form-group">
                                <input type="text" name="login_id" class="form-control" placeholder="Enter your email or phone number" required>
                            </div>
                            <div class="form-group">
                                <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
                            </div>
                            <div class="checkbox-wrapper">
                                <input type="checkbox" name="remember" id="remember">
                                <label for="remember">Remember me</label>
                            </div>
                            <button type="submit" class="btn-primary" name="login">
                                Login to Account
                            </button>
                            <div class="forgot-password">
                                <a href="forgot-password.php">Forgot your password?</a>
                            </div>
                        </form>

                        
                        <div class="register-link">
                            <p>Don't have an account yet?</p>
                            <a href="register.php">Create An Account</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Newsletter Section -->
    <!-- <section class="newsletter">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8 text-center">
                    <h3 class="newsletter-title">Stay Updated</h3>
                    <p class="newsletter-text">Subscribe to our newsletter for the latest contests and opportunities</p>
                    <form class="newsletter-form" action="#" method="POST">
                        <input type="email" name="newsletter_email" placeholder="Enter your email address" required>
                        <button type="submit">Subscribe</button>
                    </form>
                </div>
            </div>
        </div>
    </section> -->

    <!-- Footer -->
    <!-- <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4">
                    <div class="footer-widget">
                        <div class="footer-logo">
                            <img src="assets/images/logo-ligh.png" alt="DhanMasti" />
                        </div>
                        <p class="mt-4">DhanMasti is your gateway to exciting financial contests and opportunities. Join our community today!</p>
                        <div class="footer-social">
                            <a href="#" aria-label="Facebook">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="#" aria-label="Twitter">
                                <i class="fab fa-twitter"></i>
                            </a>
                            <a href="#" aria-label="Instagram">
                                <i class="fab fa-instagram"></i>
                            </a>
                            <a href="#" aria-label="LinkedIn">
                                <i class="fab fa-linkedin-in"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="footer-widget">
                        <h4 class="footer-title">Contact Info</h4>
                        <ul class="footer-info">
                            <li>
                                <i class="fas fa-envelope"></i>
                                <a href="mailto:info@dhanmasti.com">contact@dhanmasti.com</a>
                            </li>
                           
                        </ul>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="footer-widget">
                        <h4 class="footer-title">Quick Links</h4>
                        <ul class="footer-info">
                            <li><a href="about.php">About Us</a></li>
                            <li><a href="services.html">Services</a></li>
                            <li><a href="contests.html">Contests</a></li>
                            <li><a href="privacy.html">Privacy Policy</a></li>
                            <li><a href="terms.html">Terms of Service</a></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <span id="current-year"></span> DhanMasti. All rights reserved.</p>
            </div>
        </div>
    </footer> -->

    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Preloader
        window.addEventListener('load', function() {
            const preloader = document.getElementById('preloader');
            preloader.classList.add('hide');
            setTimeout(() => {
                preloader.style.display = 'none';
            }, 500);
        });

        // Custom cursor
        document.addEventListener('DOMContentLoaded', function() {
            const cursor = document.querySelector('.custom-cursor__cursor');
            const cursorTwo = document.querySelector('.custom-cursor__cursor-two');
            
            if (cursor && cursorTwo) {
                document.addEventListener('mousemove', function(e) {
                    cursor.style.left = e.clientX + 'px';
                    cursor.style.top = e.clientY + 'px';
                    
                    setTimeout(() => {
                        cursorTwo.style.left = e.clientX + 'px';
                        cursorTwo.style.top = e.clientY + 'px';
                    }, 100);
                });
            }
        });

        // Current year
        document.getElementById('current-year').textContent = new Date().getFullYear();

        // Form enhancement
        document.addEventListener('DOMContentLoaded', function() {
            const inputs = document.querySelectorAll('.form-control');
            
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.classList.add('focused');
                });
                
                input.addEventListener('blur', function() {
                    if (this.value === '') {
                        this.parentElement.classList.remove('focused');
                    }
                });
            });
        });

        // Mobile menu toggle
        document.addEventListener('DOMContentLoaded', function() {
            const mobileBtn = document.querySelector('.mobile-nav__btn');
            const mainMenu = document.querySelector('.main-menu');
            
            if (mobileBtn && mainMenu) {
                mobileBtn.addEventListener('click', function() {
                    mainMenu.classList.toggle('active');
                    this.classList.toggle('active');
                });
            }
        });

        // Smooth scrolling
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Form validation - Updated to remove alert since we now show inline errors
        document.querySelector('.login-form').addEventListener('submit', function(e) {
            const loginId = this.querySelector('input[name="login_id"]').value;
            const password = this.querySelector('input[name="password"]').value;
            
            if (!loginId || !password) {
                e.preventDefault();
                // You can add inline validation messages here if needed
                return false;
            }
        });

        function isValidEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }
    </script>
</body>
</html>