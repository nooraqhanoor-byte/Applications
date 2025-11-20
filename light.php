<!-- <?php
require_once 'config.php';
session_start();


$theme = $_COOKIE['theme'] ?? 'light';
if (isset($_GET['theme'])) {
    $theme = in_array($_GET['theme'], ['light', 'dark']) ? $_GET['theme'] : 'light';
    setcookie('theme', $theme, time() + (86400 * 30), '/'); // 30 روز
}


?>

<!DOCTYPE html>
<html lang="en" data-theme="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Rent Block System</title>
        <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <style>
        :root {
            --primary-color: rgba(53, 66, 74, 0.9);
            --secondary-color: rgba(232, 73, 29, 0.9);
            --glass-effect: rgba(255, 255, 255, 0.15);
            --glass-border: rgba(255, 255, 255, 0.2);
            --text-color: #333;
            --light-text: #f8f9fa;
            --bg-color: #f8f9fa;
            --overlay-color: rgba(0, 0, 0, 0.5);
        }

        [data-theme="dark"] {
            --primary-color: rgba(41, 128, 185, 0.9);
            --secondary-color: rgba(231, 76, 60, 0.9);
            --glass-effect: rgba(0, 0, 0, 0.3);
            --glass-border: rgba(255, 255, 255, 0.1);
            --text-color: #f8f9fa;
            --light-text: #f8f9fa;
            --bg-color: #121212;
            --overlay-color: rgba(0, 0, 0, 0.7);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            transition: background-color 0.3s, color 0.3s;
        }

        body {
            background: url('https://source.unsplash.com/random/1920x1080/?apartment,building') no-repeat center center fixed;
            background-size: cover;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            color: var(--text-color);
            position: relative;
            overflow: hidden;
            background-color: var(--bg-color);
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--overlay-color);
            z-index: 0;
        }

        .login-container {
            width: 100%;
            max-width: 420px;
            padding: 2.5rem;
            background: var(--glass-effect);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-radius: 15px;
            border: 1px solid var(--glass-border);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            z-index: 1;
            transition: all 0.3s ease;
            animation: fadeInUp 0.6s;
            color: var(--light-text);
        }


        .theme-switcher {
            position: absolute;
            top: 20px;
            right: 20px;
            z-index: 10;
        }

        .theme-btn {
            background: var(--glass-effect);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            border-radius: 70%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: var(--light-text);
            transition: all 0.9s;
        }

        .theme-btn:hover {
            transform: rotate(30deg) scale(1.1);
            background: var(--secondary-color);
        }
    </style>
</head>
<body>
    <div class="theme-switcher">
        <a href="?theme=<?php echo $theme === 'dark' ? 'light' : 'dark'; ?>" class="theme-btn">
            <i class="fas <?php echo $theme === 'dark' ? 'fa-sun' : 'fa-moon'; ?>"></i>
        </a>
    </div>

    <div class="login-container floating">
        <div class="login-header">
            <i class="fas fa-building"></i>
            <h2>Rent Block System</h2>
            <p>Admin Login Panel</p>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-dismissible fade show" role="alert">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <form method="POST" id="loginForm">
           
        </form>
    </div>

    <script>
        document.querySelector('.theme-btn').addEventListener('click', function(e) {
            e.preventDefault();
            document.body.style.opacity = '0.8';
            document.body.style.transition = 'opacity 0.3s';
            
            setTimeout(() => {
                window.location.href = this.href;
            }, 300);
        });

    </script>
</body>
</html> -->