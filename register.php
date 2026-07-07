<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// If already logged in, go to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if(empty($username) || empty($email) || empty($password)) {
        $error = "Please fill all fields";
    } elseif($password !== $confirm_password) {
        $error = "Passwords do not match";
    } elseif(strlen($password) < 6) {
        $error = "Password must be at least 6 characters";
    } else {
        // Check if user exists
        $check = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check->execute([$username, $email]);
        
        if($check->rowCount() > 0) {
            $error = "Username or email already exists";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            
            if($stmt->execute([$username, $email, $hashed_password])) {
                $user_id = $pdo->lastInsertId();
                
                // Default categories with beautiful colors
                $default_cats = [
                    ['Salary', 'income', '#10b981'],      // Emerald
                    ['Freelance', 'income', '#3b82f6'],   // Blue
                    ['Investment', 'income', '#8b5cf6'],  // Purple
                    ['Food & Dining', 'expense', '#ef4444'], // Red
                    ['Transportation', 'expense', '#f59e0b'], // Amber
                    ['Shopping', 'expense', '#ec4899'],   // Pink
                    ['Bills & Utilities', 'expense', '#6b7280'], // Gray
                    ['Entertainment', 'expense', '#14b8a6'], // Teal
                    ['Healthcare', 'expense', '#06b6d4'], // Cyan
                    ['Education', 'expense', '#8b5cf6']   // Purple
                ];
                
                $cat_stmt = $pdo->prepare("INSERT INTO categories (user_id, name, type, color) VALUES (?, ?, ?, ?)");
                foreach ($default_cats as $cat) {
                    $cat_stmt->execute([$user_id, $cat[0], $cat[1], $cat[2]]);
                }
                
                $success = "Registration successful! Redirecting to login...";
                
                // Auto redirect after 2 seconds
                header("refresh:2;url=login.php");
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join ExpenseTracker - Create Account</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        /* Animated background bubbles */
        .bubbles {
            position: fixed;
            width: 100%;
            height: 100%;
            z-index: 0;
            overflow: hidden;
            top: 0;
            left: 0;
        }

        .bubble {
            position: absolute;
            bottom: -100px;
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: rise 10s infinite ease-in;
        }

        .bubble:nth-child(1) {
            left: 10%;
            width: 80px;
            height: 80px;
            animation-duration: 8s;
        }

        .bubble:nth-child(2) {
            left: 20%;
            width: 40px;
            height: 40px;
            animation-duration: 5s;
            animation-delay: 1s;
        }

        .bubble:nth-child(3) {
            left: 35%;
            width: 100px;
            height: 100px;
            animation-duration: 12s;
            animation-delay: 2s;
        }

        .bubble:nth-child(4) {
            left: 50%;
            width: 60px;
            height: 60px;
            animation-duration: 7s;
            animation-delay: 0s;
        }

        .bubble:nth-child(5) {
            left: 65%;
            width: 45px;
            height: 45px;
            animation-duration: 9s;
            animation-delay: 3s;
        }

        .bubble:nth-child(6) {
            left: 80%;
            width: 120px;
            height: 120px;
            animation-duration: 15s;
            animation-delay: 1s;
        }

        .bubble:nth-child(7) {
            left: 90%;
            width: 30px;
            height: 30px;
            animation-duration: 4s;
            animation-delay: 2s;
        }

        @keyframes rise {
            0% {
                bottom: -100px;
                transform: translateX(0) scale(1);
                opacity: 0;
            }
            10% {
                opacity: 0.5;
            }
            50% {
                transform: translateX(100px) scale(0.8);
            }
            100% {
                bottom: 100vh;
                transform: translateX(-200px) scale(0.2);
                opacity: 0;
            }
        }

        .main-container {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 1200px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 4rem;
            flex-wrap: wrap;
        }

        /* Left side - Info section */
        .info-section {
            flex: 1;
            min-width: 300px;
            color: white;
            animation: slideInLeft 0.8s ease;
        }

        @keyframes slideInLeft {
            from {
                opacity: 0;
                transform: translateX(-50px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .info-badge {
            display: inline-block;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(5px);
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.9rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .info-title {
            font-size: 3rem;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 1.5rem;
        }

        .info-title span {
            background: linear-gradient(135deg, #fff 0%, #e0e0e0 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .info-features {
            margin-top: 2rem;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
            animation: fadeInUp 0.5s ease;
            animation-fill-mode: both;
        }

        .feature-item:nth-child(1) { animation-delay: 0.1s; }
        .feature-item:nth-child(2) { animation-delay: 0.2s; }
        .feature-item:nth-child(3) { animation-delay: 0.3s; }
        .feature-item:nth-child(4) { animation-delay: 0.4s; }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .feature-icon {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        .feature-text {
            font-size: 1.1rem;
        }

        .feature-text small {
            display: block;
            font-size: 0.9rem;
            opacity: 0.7;
            margin-top: 0.2rem;
        }

        /* Right side - Register form */
        .register-container {
            flex: 1;
            min-width: 350px;
            max-width: 450px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 30px;
            padding: 2.5rem;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
            animation: slideInRight 0.8s ease;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(50px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .register-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .register-header h2 {
            font-size: 2rem;
            color: #2d3748;
            margin-bottom: 0.5rem;
        }

        .register-header p {
            color: #718096;
            font-size: 0.95rem;
        }

        .register-header p a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .register-header p a:hover {
            text-decoration: underline;
        }

        /* Alert messages */
        .alert {
            padding: 1rem 1.2rem;
            border-radius: 15px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.95rem;
            animation: shake 0.5s ease;
        }

        .alert.error {
            background: #fed7d7;
            border-left: 4px solid #f56565;
            color: #c53030;
        }

        .alert.success {
            background: #c6f6d5;
            border-left: 4px solid #48bb78;
            color: #276749;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        /* Form styles */
        .form-group {
            margin-bottom: 1.2rem;
            position: relative;
        }

        .form-group label {
            display: block;
            color: #4a5568;
            font-size: 0.9rem;
            margin-bottom: 0.3rem;
            font-weight: 500;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 1rem;
            color: #a0aec0;
            transition: color 0.3s ease;
            z-index: 1;
        }

        .input-wrapper input {
            width: 100%;
            padding: 0.8rem 1rem 0.8rem 2.8rem;
            border: 2px solid #e2e8f0;
            border-radius: 15px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }

        .input-wrapper input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .input-wrapper input:focus + .input-icon {
            color: #667eea;
        }

        .password-toggle {
            position: absolute;
            right: 1rem;
            cursor: pointer;
            color: #a0aec0;
            transition: color 0.3s ease;
            z-index: 1;
        }

        .password-toggle:hover {
            color: #667eea;
        }

        /* Password strength meter */
        .password-strength {
            margin-top: 0.5rem;
            height: 4px;
            background: #e2e8f0;
            border-radius: 2px;
            overflow: hidden;
        }

        .strength-bar {
            height: 100%;
            width: 0;
            transition: all 0.3s ease;
        }

        .strength-text {
            font-size: 0.8rem;
            margin-top: 0.3rem;
            text-align: right;
            color: #718096;
        }

        /* Terms checkbox */
        .terms-group {
            margin: 1.5rem 0;
        }

        .checkbox-wrapper {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
        }

        .checkbox-wrapper input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #667eea;
        }

        .checkbox-wrapper span {
            color: #4a5568;
            font-size: 0.95rem;
        }

        .checkbox-wrapper a {
            color: #667eea;
            text-decoration: none;
        }

        .checkbox-wrapper a:hover {
            text-decoration: underline;
        }

        /* Register button */
        .register-btn {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 15px;
            color: white;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .register-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }

        .register-btn:active {
            transform: translateY(0);
        }

        .register-btn.loading {
            pointer-events: none;
            opacity: 0.7;
        }

        .register-btn.loading::after {
            content: '';
            position: absolute;
            width: 20px;
            height: 20px;
            border: 2px solid white;
            border-top-color: transparent;
            border-radius: 50%;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: translate(-50%, -50%) rotate(360deg); }
        }

        /* Login link */
        .login-link {
            text-align: center;
            margin-top: 1.5rem;
        }

        .login-link a {
            color: #718096;
            text-decoration: none;
            font-size: 0.95rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: color 0.3s ease;
        }

        .login-link a:hover {
            color: #667eea;
        }

        .login-link i {
            font-size: 0.8rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .main-container {
                flex-direction: column;
                gap: 2rem;
            }

            .info-section {
                text-align: center;
            }

            .info-title {
                font-size: 2.5rem;
            }

            .feature-item {
                justify-content: center;
            }

            .register-container {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Animated background bubbles -->
    <div class="bubbles">
        <div class="bubble"></div>
        <div class="bubble"></div>
        <div class="bubble"></div>
        <div class="bubble"></div>
        <div class="bubble"></div>
        <div class="bubble"></div>
        <div class="bubble"></div>
    </div>

    <div class="main-container">
        <!-- Left side info section -->
        <div class="info-section">
            <div class="info-badge">
                <i class="fas fa-rocket"></i> Join 10,000+ users
            </div>
            <h1 class="info-title">
                Start Your<br><span>Financial Journey</span>
            </h1>
            <p style="font-size: 1.1rem; opacity: 0.9; margin-bottom: 2rem;">
                Create your free account and take control of your finances today.
            </p>

            <div class="info-features">
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="feature-text">
                        Smart Analytics
                        <small>Visualize your spending patterns</small>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div class="feature-text">
                        Budget Management
                        <small>Set and track monthly budgets</small>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div class="feature-text">
                        Secure & Private
                        <small>Your data is encrypted</small>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <div class="feature-text">
                        Mobile Friendly
                        <small>Access anywhere, anytime</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right side register form -->
        <div class="register-container">
            <div class="register-header">
                <h2>Create Account</h2>
                <p>Already have an account? <a href="login.php">Sign in</a></p>
            </div>

            <?php if($error): ?>
                <div class="alert error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if($success): ?>
                <div class="alert success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="registerForm">
                <div class="form-group">
                    <label>Username</label>
                    <div class="input-wrapper">
                        <i class="fas fa-user input-icon"></i>
                        <input 
                            type="text" 
                            name="username" 
                            placeholder="Choose a username"
                            value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                            required
                            minlength="3"
                            maxlength="50"
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <div class="input-wrapper">
                        <i class="fas fa-envelope input-icon"></i>
                        <input 
                            type="email" 
                            name="email" 
                            placeholder="Enter your email"
                            value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                            required
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock input-icon"></i>
                        <input 
                            type="password" 
                            name="password" 
                            id="password"
                            placeholder="Create a password"
                            required
                            minlength="6"
                        >
                        <i class="fas fa-eye password-toggle" onclick="togglePassword('password')"></i>
                    </div>
                    <!-- Password strength meter -->
                    <div class="password-strength">
                        <div class="strength-bar" id="strengthBar"></div>
                    </div>
                    <div class="strength-text" id="strengthText">Enter password</div>
                </div>

                <div class="form-group">
                    <label>Confirm Password</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock input-icon"></i>
                        <input 
                            type="password" 
                            name="confirm_password" 
                            id="confirm_password"
                            placeholder="Confirm your password"
                            required
                        >
                        <i class="fas fa-eye password-toggle" onclick="togglePassword('confirm_password')"></i>
                    </div>
                    <div class="strength-text" id="matchText"></div>
                </div>

                <div class="terms-group">
                    <label class="checkbox-wrapper">
                        <input type="checkbox" name="terms" required>
                        <span>I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a></span>
                    </label>
                </div>

                <button type="submit" class="register-btn" id="registerBtn">
                    Create Account
                </button>

                <div class="login-link">
                    <a href="index.php">
                        <i class="fas fa-arrow-left"></i> Back to Home
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Toggle password visibility
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = field.nextElementSibling;
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Password strength meter
        const password = document.getElementById('password');
        const confirmPassword = document.getElementById('confirm_password');
        const strengthBar = document.getElementById('strengthBar');
        const strengthText = document.getElementById('strengthText');
        const matchText = document.getElementById('matchText');

        password.addEventListener('input', checkPasswordStrength);
        confirmPassword.addEventListener('input', checkPasswordMatch);

        function checkPasswordStrength() {
            const pwd = password.value;
            let strength = 0;
            
            if (pwd.length >= 6) strength += 25;
            if (pwd.match(/[a-z]+/)) strength += 25;
            if (pwd.match(/[A-Z]+/)) strength += 25;
            if (pwd.match(/[0-9]+/) || pwd.match(/[$@#&!]+/)) strength += 25;
            
            strengthBar.style.width = strength + '%';
            
            if (strength <= 25) {
                strengthBar.style.background = '#f56565';
                strengthText.textContent = 'Weak password';
            } else if (strength <= 50) {
                strengthBar.style.background = '#ed8936';
                strengthText.textContent = 'Fair password';
            } else if (strength <= 75) {
                strengthBar.style.background = '#ecc94b';
                strengthText.textContent = 'Good password';
            } else {
                strengthBar.style.background = '#48bb78';
                strengthText.textContent = 'Strong password';
            }
        }

        function checkPasswordMatch() {
            const pwd = password.value;
            const confirm = confirmPassword.value;
            
            if (confirm.length === 0) {
                matchText.textContent = '';
            } else if (pwd === confirm) {
                matchText.textContent = '✓ Passwords match';
                matchText.style.color = '#48bb78';
            } else {
                matchText.textContent = '✗ Passwords do not match';
                matchText.style.color = '#f56565';
            }
        }

        // Form loading state
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('registerBtn');
            btn.classList.add('loading');
            btn.textContent = 'Creating Account...';
        });

        // Real-time username availability check (optional)
        let timeout;
        document.querySelector('input[name="username"]').addEventListener('input', function() {
            clearTimeout(timeout);
            const username = this.value;
            
            if (username.length >= 3) {
                timeout = setTimeout(() => {
                    // You can implement AJAX check here if needed
                    console.log('Check username:', username);
                }, 500);
            }
        });

        // Floating label effect
        document.querySelectorAll('.input-wrapper input').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.querySelector('.input-icon').style.color = '#667eea';
            });
            
            input.addEventListener('blur', function() {
                if (!this.value) {
                    this.parentElement.querySelector('.input-icon').style.color = '#a0aec0';
                }
            });
        });
    </script>
</body>
</html>