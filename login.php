<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// If already logged in, go to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    if(empty($username) || empty($password)) {
        $error = "Please fill all fields";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Invalid username or password";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>Cute Lamp 💡 with Login Form</title>
        <style>
            *,
            *:after,
            *:before {
                box-sizing: border-box;
            }

            :root {
                --cord: hsl(210, 0%, calc((40 + (1 * 50)) * 1%));
                --opening: hsl(
                    50,
                    calc((10 + (1 * 80)) * 1%),
                    calc((20 + (1 * 70)) * 1%)
                );
                --feature: #0a0a0a;
                --accent: 210;
                --tongue: #e06952;
                --base-top: hsl(
                    var(--accent),
                    0%,
                    calc((40 + (1 * 40)) * 1%)
                );
                --base-side: hsl(
                    var(--accent),
                    0%,
                    calc((20 + (1 * 40)) * 1%)
                );
                --post: hsl(
                    var(--accent),
                    0%,
                    calc((20 + (1 * 40)) * 1%)
                );
                --b-1: hsla(
                    45,
                    calc((0 + (1 * 0)) * 1%),
                    calc((50 + (1 * 50)) * 1%),
                    0.85
                );
                --b-2: hsla(
                    45,
                    calc((0 + (1 * 0)) * 1%),
                    calc((20 + (1 * 30)) * 1%),
                    0.25
                );
                --b-3: hsla(
                    45,
                    calc((0 + (1 * 0)) * 1%),
                    calc((20 + (1 * 30)) * 1%),
                    0.5
                );
                --b-4: hsla(
                    45,
                    calc((0 + (1 * 0)) * 1%),
                    calc((20 + (1 * 30)) * 1%),
                    0.25
                );
                --l-1: hsla(
                    45,
                    calc((0 + (1 * 20)) * 1%),
                    calc((50 + (1 * 50)) * 1%),
                    0.85
                );
                --l-2: hsla(
                    45,
                    calc((0 + (1 * 20)) * 1%),
                    calc((50 + (1 * 50)) * 1%),
                    0.85
                );
                --shade-hue: 320;
                --t-1: hsl(
                    var(--shade-hue),
                    calc((0 + (1 * 20)) * 1%),
                    calc((30 + (1 * 60)) * 1%)
                );
                --t-2: hsl(
                    var(--shade-hue),
                    calc((0 + (1 * 20)) * 1%),
                    calc((20 + (1 * 35)) * 1%)
                );
                --t-3: hsl(
                    var(--shade-hue),
                    calc((0 + (1 * 20)) * 1%),
                    calc((10 + (1 * 20)) * 1%)
                );
                --glow-color: hsl(320, 40%, 45%);
                --glow-color-dark: hsl(320, 40%, 35%);
                --on: 1;  /* Force lamp to be ON */
            }

            body {
                min-height: 100vh;
                display: grid;
                place-items: center;
                background: #121921;
                margin: 0;
                font-family: system-ui, -apple-system, sans-serif;
            }

            .container {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 8vmin;
                flex-wrap: wrap;
                padding: 2rem;
            }

            .login-form {
                background: rgba(18, 25, 33, 0.9);
                padding: 3rem 2.5rem;
                border-radius: 20px;
                min-width: 320px;
                opacity: 1;
                transform: scale(1) translateY(0);
                pointer-events: all;
                border: 2px solid var(--glow-color);
                box-shadow: 0 0 30px var(--glow-color), inset 0 0 15px rgba(255, 255, 255, 0.05);
                animation: pulse 3s infinite;
            }

            @keyframes pulse {
                0% { box-shadow: 0 0 30px var(--glow-color); }
                50% { box-shadow: 0 0 50px var(--glow-color), 0 0 20px var(--glow-color-dark); }
                100% { box-shadow: 0 0 30px var(--glow-color); }
            }

            .login-form h2 {
                color: #fff;
                font-size: 2rem;
                margin: 0 0 2rem 0;
                text-align: center;
                text-shadow: 0 0 8px var(--glow-color);
                animation: glow 3s infinite;
            }

            @keyframes glow {
                0% { text-shadow: 0 0 8px var(--glow-color); }
                50% { text-shadow: 0 0 20px var(--glow-color), 0 0 30px var(--glow-color-dark); }
                100% { text-shadow: 0 0 8px var(--glow-color); }
            }

            .error-message {
                background: rgba(220, 53, 69, 0.2);
                color: #ff8b94;
                padding: 0.75rem;
                border-radius: 10px;
                margin-bottom: 1.5rem;
                text-align: center;
                border: 1px solid #dc3545;
                font-size: 0.9rem;
                animation: shake 0.5s ease;
            }

            @keyframes shake {
                0%, 100% { transform: translateX(0); }
                25% { transform: translateX(-5px); }
                75% { transform: translateX(5px); }
            }

            .form-group {
                margin-bottom: 1.5rem;
            }

            .form-group label {
                display: block;
                color: #aaa;
                font-size: 0.9rem;
                margin-bottom: 0.5rem;
                text-shadow: 0 0 5px var(--glow-color);
            }

            .form-group input {
                width: 100%;
                padding: 0.75rem 1rem;
                background: rgba(255, 255, 255, 0.05);
                border: 2px solid rgba(255, 255, 255, 0.1);
                border-radius: 10px;
                color: #fff;
                font-size: 1rem;
                transition: all 0.3s ease;
            }

            .form-group input:focus {
                outline: none;
                border-color: var(--glow-color);
                box-shadow: 0 0 10px var(--glow-color);
                background: rgba(255, 255, 255, 0.08);
            }

            .form-group input::placeholder {
                color: #666;
            }

            .login-btn {
                width: 100%;
                padding: 0.875rem;
                background: linear-gradient(
                    135deg,
                    var(--glow-color),
                    var(--glow-color-dark)
                );
                border: none;
                border-radius: 10px;
                color: #fff;
                font-size: 1rem;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.3s ease;
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
                margin-top: 0.5rem;
                position: relative;
                overflow: hidden;
            }

            .login-btn:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3),
                    0 0 20px var(--glow-color);
            }

            .login-btn:active {
                transform: translateY(0);
            }

            .login-btn::after {
                content: '';
                position: absolute;
                top: -50%;
                left: -50%;
                width: 200%;
                height: 200%;
                background: rgba(255, 255, 255, 0.1);
                transform: rotate(45deg);
                animation: shine 3s infinite;
            }

            @keyframes shine {
                0% { transform: translateX(-100%) rotate(45deg); }
                20% { transform: translateX(100%) rotate(45deg); }
                100% { transform: translateX(100%) rotate(45deg); }
            }

            .form-footer {
                margin-top: 1.5rem;
                text-align: center;
            }

            .forgot-link {
                color: #888;
                font-size: 0.9rem;
                text-decoration: none;
                transition: all 0.3s ease;
                margin-right: 0.5rem;
            }

            .forgot-link:hover {
                color: var(--glow-color);
                text-shadow: 0 0 10px var(--glow-color);
            }

            .register-link {
                color: var(--glow-color);
                font-size: 0.9rem;
                text-decoration: none;
                transition: all 0.3s ease;
                margin-left: 0.5rem;
            }

            .register-link:hover {
                text-shadow: 0 0 10px var(--glow-color);
                text-decoration: underline;
            }

            .separator {
                color: #888;
            }

            .back-home {
                margin-top: 1rem;
                text-align: center;
            }

            .back-home a {
                color: #888;
                text-decoration: none;
                font-size: 0.9rem;
                display: inline-flex;
                align-items: center;
                gap: 5px;
                transition: all 0.3s ease;
            }

            .back-home a:hover {
                color: var(--glow-color);
                text-shadow: 0 0 10px var(--glow-color);
            }

            .back-home i {
                font-size: 0.8rem;
            }

            .radio-controls {
                display: none; /* Hide the radio controls since lamp is always ON */
            }

            .lamp {
                display: block;
                height: 40vmin;
                overflow: visible !important;
                filter: drop-shadow(0 0 20px var(--glow-color));
                animation: lampPulse 3s infinite;
            }

            @keyframes lampPulse {
                0% { filter: drop-shadow(0 0 20px var(--glow-color)); }
                50% { filter: drop-shadow(0 0 40px var(--glow-color)); }
                100% { filter: drop-shadow(0 0 20px var(--glow-color)); }
            }

            .cord {
                stroke: var(--cord);
            }

            .cord--rig {
                display: block;
            }

            .lamp__tongue {
                fill: var(--tongue);
            }

            .lamp__hit {
                display: none; /* Hide the hit area since lamp is always ON */
            }

            .lamp__feature {
                fill: var(--feature);
            }

            .lamp__stroke {
                stroke: var(--feature);
            }

            .lamp__mouth,
            .lamp__light {
                opacity: 1; /* Always on */
            }

            .shade__opening {
                fill: var(--opening);
            }

            .shade__opening-shade {
                opacity: 0;
            }

            .post__body {
                fill: var(--post);
            }

            .base__top {
                fill: var(--base-top);
            }

            .base__side {
                fill: var(--base-side);
            }

            .top__body {
                fill: var(--t-3);
            }

            /* Add floating animation to lamp */
            .lamp {
                animation: float 6s ease-in-out infinite;
            }

            @keyframes float {
                0% { transform: translateY(0px); }
                50% { transform: translateY(-20px); }
                100% { transform: translateY(0px); }
            }
        </style>
        <!-- Font Awesome for back arrow -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    </head>
    <body>
        <form class="radio-controls">
            <!-- Hidden radio controls - not used -->
        </form>

        <div class="container">
            <svg
                class="lamp"
                viewBox="0 0 333 484"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
            >
                <g class="lamp__shade shade">
                    <ellipse
                        class="shade__opening"
                        cx="165"
                        cy="220"
                        rx="130"
                        ry="20"
                    />
                    <ellipse
                        class="shade__opening-shade"
                        cx="165"
                        cy="220"
                        rx="130"
                        ry="20"
                        fill="url(#opening-shade)"
                    />
                </g>
                <g class="lamp__base base">
                    <path
                        class="base__side"
                        d="M165 464c44.183 0 80-8.954 80-20v-14h-22.869c-14.519-3.703-34.752-6-57.131-6-22.379 0-42.612 2.297-57.131 6H85v14c0 11.046 35.817 20 80 20z"
                    />
                    <path
                        d="M165 464c44.183 0 80-8.954 80-20v-14h-22.869c-14.519-3.703-34.752-6-57.131-6-22.379 0-42.612 2.297-57.131 6H85v14c0 11.046 35.817 20 80 20z"
                        fill="url(#side-shading)"
                    />
                    <ellipse
                        class="base__top"
                        cx="165"
                        cy="430"
                        rx="80"
                        ry="20"
                    />
                    <ellipse
                        cx="165"
                        cy="430"
                        rx="80"
                        ry="20"
                        fill="url(#base-shading)"
                    />
                </g>
                <g class="lamp__post post">
                    <path
                        class="post__body"
                        d="M180 142h-30v286c0 3.866 6.716 7 15 7 8.284 0 15-3.134 15-7V142z"
                    />
                    <path
                        d="M180 142h-30v286c0 3.866 6.716 7 15 7 8.284 0 15-3.134 15-7V142z"
                        fill="url(#post-shading)"
                    />
                </g>
                <g class="lamp__cords cords">
                    <path
                        class="cord cord--rig"
                        d="M124 187.033V347"
                        stroke-width="6"
                        stroke-linecap="round"
                    />
                    <path
                        class="cord cord--rig"
                        d="M124 187.023s17.007 21.921 17.007 34.846c0 12.925-11.338 23.231-17.007 34.846-5.669 11.615-17.007 21.921-17.007 34.846 0 12.925 17.007 34.846 17.007 34.846"
                        stroke-width="6"
                        stroke-linecap="round"
                    />
                    <path
                        class="cord cord--rig"
                        d="M124 187.017s-21.259 17.932-21.259 30.26c0 12.327 14.173 20.173 21.259 30.26 7.086 10.086 21.259 17.933 21.259 30.26 0 12.327-21.259 30.26-21.259 30.26"
                        stroke-width="6"
                        stroke-linecap="round"
                    />
                    <path
                        class="cord cord--rig"
                        d="M124 187s29.763 8.644 29.763 20.735-19.842 13.823-29.763 20.734c-9.921 6.912-29.763 8.644-29.763 20.735S124 269.939 124 269.939"
                        stroke-width="6"
                        stroke-linecap="round"
                    />
                    <path
                        class="cord cord--rig"
                        d="M124 187.029s-10.63 26.199-10.63 39.992c0 13.794 7.087 26.661 10.63 39.992 3.543 13.331 10.63 26.198 10.63 39.992 0 13.793-10.63 39.992-10.63 39.992"
                        stroke-width="6"
                        stroke-linecap="round"
                    />
                    <path
                        class="cord cord--rig"
                        d="M124 187.033V347"
                        stroke-width="6"
                        stroke-linecap="round"
                    />
                    <line
                        class="cord cord--dummy"
                        x1="124"
                        y2="348"
                        x2="124"
                        y1="190"
                        stroke-width="6"
                        stroke-linecap="round"
                    />
                </g>
                <path
                    class="lamp__light"
                    d="M290.5 193H39L0 463.5c0 11.046 75.478 20 165.5 20s167-11.954 167-23l-42-267.5z"
                    fill="url(#light)"
                />
                <g class="lamp__top top">
                    <path
                        class="top__body"
                        fill-rule="evenodd"
                        clip-rule="evenodd"
                        d="M164.859 0c55.229 0 100 8.954 100 20l29.859 199.06C291.529 208.451 234.609 200 164.859 200S38.189 208.451 35 219.06L64.859 20c0-11.046 44.772-20 100-20z"
                    />
                    <path
                        class="top__shading"
                        fill-rule="evenodd"
                        clip-rule="evenodd"
                        d="M164.859 0c55.229 0 100 8.954 100 20l29.859 199.06C291.529 208.451 234.609 200 164.859 200S38.189 208.451 35 219.06L64.859 20c0-11.046 44.772-20 100-20z"
                        fill="url(#top-shading)"
                    />
                </g>
                <g class="lamp__face face">
                    <g class="lamp__mouth">
                        <path
                            d="M165 178c19.882 0 36-16.118 36-36h-72c0 19.882 16.118 36 36 36z"
                            fill="#141414"
                        />
                        <clipPath
                            class="lamp__feature"
                            id="mouth"
                            x="129"
                            y="142"
                            width="72"
                            height="36"
                        >
                            <path
                                d="M165 178c19.882 0 36-16.118 36-36h-72c0 19.882 16.118 36 36 36z"
                                fill="#141414"
                            />
                        </clipPath>
                        <g clip-path="url(#mouth)">
                            <circle
                                class="lamp__tongue"
                                cx="179.4"
                                cy="172.6"
                                r="18"
                            />
                        </g>
                    </g>
                    <g class="lamp__eyes">
                        <path
                            class="lamp__eye lamp__stroke"
                            d="M115 135c0-5.523-5.82-10-13-10s-13 4.477-13 10"
                            stroke-width="4"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                        <path
                            class="lamp__eye lamp__stroke"
                            d="M241 135c0-5.523-5.82-10-13-10s-13 4.477-13 10"
                            stroke-width="4"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </g>
                </g>
                <defs>
                    <linearGradient
                        id="opening-shade"
                        x1="35"
                        y1="220"
                        x2="295"
                        y2="220"
                        gradientUnits="userSpaceOnUse"
                    >
                        <stop />
                        <stop
                            offset="1"
                            stop-color="var(--shade)"
                            stop-opacity="0"
                        />
                    </linearGradient>
                    <linearGradient
                        id="base-shading"
                        x1="85"
                        y1="444"
                        x2="245"
                        y2="444"
                        gradientUnits="userSpaceOnUse"
                    >
                        <stop stop-color="var(--b-1)" />
                        <stop
                            offset="0.8"
                            stop-color="var(--b-2)"
                            stop-opacity="0"
                        />
                    </linearGradient>
                    <linearGradient
                        id="side-shading"
                        x1="119"
                        y1="430"
                        x2="245"
                        y2="430"
                        gradientUnits="userSpaceOnUse"
                    >
                        <stop stop-color="var(--b-3)" />
                        <stop
                            offset="1"
                            stop-color="var(--b-4)"
                            stop-opacity="0"
                        />
                    </linearGradient>
                    <linearGradient
                        id="post-shading"
                        x1="150"
                        y1="288"
                        x2="180"
                        y2="288"
                        gradientUnits="userSpaceOnUse"
                    >
                        <stop stop-color="var(--b-1)" />
                        <stop
                            offset="1"
                            stop-color="var(--b-2)"
                            stop-opacity="0"
                        />
                    </linearGradient>
                    <linearGradient
                        id="light"
                        x1="165.5"
                        y1="218.5"
                        x2="165.5"
                        y2="483.5"
                        gradientUnits="userSpaceOnUse"
                    >
                        <stop stop-color="var(--l-1)" stop-opacity=".2" />
                        <stop
                            offset="1"
                            stop-color="var(--l-2)"
                            stop-opacity="0"
                        />
                    </linearGradient>
                    <linearGradient
                        id="top-shading"
                        x1="56"
                        y1="110"
                        x2="295"
                        y2="110"
                        gradientUnits="userSpaceOnUse"
                    >
                        <stop stop-color="var(--t-1)" stop-opacity=".8" />
                        <stop
                            offset="1"
                            stop-color="var(--t-2)"
                            stop-opacity="0"
                        />
                    </linearGradient>
                </defs>
                <circle
                    class="lamp__hit"
                    cx="124"
                    cy="347"
                    r="66"
                    fill="#C4C4C4"
                    fill-opacity=".1"
                />
            </svg>

            <div class="login-form">
                <h2>Welcome Back</h2>
                
                <?php if($error): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="username">Username or Email</label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            placeholder="Enter your username or email"
                            required
                        />
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            required
                        />
                    </div>
                    <button type="submit" class="login-btn">Login</button>
                    <div class="form-footer">
                        <a href="#" class="forgot-link">Forgot Password?</a>
                        <span class="separator">|</span>
                        <a href="register.php" class="register-link">Create Account</a>
                    </div>
                    <div class="back-home">
                        <a href="index.php"><i class="fas fa-arrow-left"></i> Back to Home</a>
                    </div>
                </form>
            </div>
        </div>
    </body>
</html>