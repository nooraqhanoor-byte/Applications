<?php
require_once 'config.php';
session_start();
 
$theme = $_COOKIE['theme'] ?? 'light';
if (isset($_GET['theme'])) {
    $theme = in_array($_GET['theme'], ['light', 'dark']) ? $_GET['theme'] : 'light';
    setcookie('theme', $theme, time() + (86400 * 30), '/'); 
}


if (isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['last_attempt'] = 0;
}


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    if ($_SESSION['login_attempts'] >= 3) {
        $wait_time = 60 - (time() - $_SESSION['last_attempt']);
        if ($wait_time > 0) {
            $error = "Too many attempts. Please wait $wait_time seconds.";
        } else {
            $_SESSION['login_attempts'] = 0;
        }
    }

    if (!isset($error)) {
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($admin) {
            if ($admin['password'] === $password) {
                
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['full_name'];
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['last_activity'] = time();
                
               
                unset($_SESSION['login_attempts']);
                unset($_SESSION['last_attempt']);
                
               
                if (isset($_POST['remember'])) {
                    $token = bin2hex(random_bytes(32));
                    $expire = time() + 60 * 60 * 24 * 30; // 30 days
                    
                    setcookie('remember_token', $token, [
                        'expires' => $expire,
                        'path' => '/',
                        'secure' => true,
                        'httponly' => true,
                        'samesite' => 'Strict'
                    ]);
                    
                    $stmt = $pdo->prepare("UPDATE admins SET remember_token = ?, token_expire = ? WHERE id = ?");
                    $stmt->execute([$token, date('Y-m-d H:i:s', $expire), $admin['id']]);
                }
                
                header("Location: index.php");
                exit();
            } else {
           
                $_SESSION['login_attempts']++;
                $_SESSION['last_attempt'] = time();
                $error = "Invalid username or password";
            }
        } else {
            $_SESSION['login_attempts']++;
            $_SESSION['last_attempt'] = time();
            $error = "Invalid username or password";
        }
    }
}

if (empty($_SESSION['admin_id']) && isset($_COOKIE['remember_token'])) {
    $token = $_COOKIE['remember_token'];
    
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE remember_token = ? AND token_expire > NOW()");
    $stmt->execute([$token]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['full_name'];
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['last_activity'] = time();
        
        header("Location: index.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl" data-theme="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سیستم مدیریت بلوک حاجی نوروز</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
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
        }
        
        body {
            background: url('./Bg-image/bulding.jpg') no-repeat center center fixed;
            background-size: cover;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            color: var(--text-color);
            position: relative;
            overflow: hidden;
            transition: background-color 0.5s ease;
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
            transition: changeBackground 0.5s ease;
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
        }
        
        .login-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.3);
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 2rem;
            color: var(--light-text);
        }
        
        .login-header i {
            font-size: 3.5rem;
            margin-bottom: 1rem;
            color: var(--light-text);
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }
        
        .login-header h2 {
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .login-header p {
            opacity: 0.8;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--light-text);
            font-weight: 500;
        }
        
        .input-group {
            display: flex;
            align-items: center;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            overflow: hidden;
            transition: all 0.3s;
            border: 1px solid var(--glass-border);
        }
        
        .input-group:focus-within {
            border-color: rgba(255, 255, 255, 0.3);
            box-shadow: 0 0 0 3px rgba(255, 255, 255, 0.1);
        }
        
        .input-group-text {
            padding: 0 1rem;
            color: var(--light-text);
            background: transparent;
            border: none;
        }
        
        .form-control {
            flex: 1;
            padding: 0.8rem 1rem;
            background: transparent;
            border: none;
            color: var(--light-text);
            outline: none;
            text-align: right;
        }
        
        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.6);
            text-align: right;
        }
        
        .password-container {
            position: relative;
        }
        
        .password-toggle {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--light-text);
            cursor: pointer;
            opacity: 0.7;
            transition: opacity 0.3s;
        }
        
        .password-toggle:hover {
            opacity: 1;
        }
        
        .form-check {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
            justify-content: flex-end;
        }
        
        .form-check-input {
            margin-right: 0;
            margin-left: 0.5rem;
            background-color: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        .form-check-label {
            color: var(--light-text);
            opacity: 0.9;
        }
        
        .btn-login {
            width: 100%;
            padding: 0.8rem;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .btn-login:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }
        
        .btn-login:active {
            transform: translateY(0);
        }
        
        .login-footer {
            text-align: center;
            color: var(--light-text);
            opacity: 0.8;
            font-size: 0.9rem;
        }
        
        .login-footer a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .login-footer a:hover {
            text-decoration: underline;
            opacity: 1;
        }
        
        .alert {
            padding: 0.8rem 1rem;
            margin-bottom: 1.5rem;
            border-radius: 8px;
            background: rgba(220, 53, 69, 0.2);
            border: 1px solid rgba(220, 53, 69, 0.3);
            color: #f8d7da;
            animation: fadeIn 0.5s;
            text-align: right;
        }
        
        .btn-close {
            filter: invert(1);
            float: left;
        }
        
        
        .theme-switcher {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1000;
        }
        
        .theme-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: var(--glass-effect);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-radius: 50%;
            border: 1px solid var(--glass-border);
            color: var(--light-text);
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .theme-btn:hover {
            background: var(--secondary-color);
            transform: scale(1.1);
        }
        
        /* Animation for floating elements */
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        
        .floating {
            animation: float 6s ease-in-out infinite;
        }
        
        /* Responsive adjustments */
        @media (max-width: 576px) {
            .login-container {
                padding: 1.5rem;
                margin: 0 1rem;
            }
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
            <h2>مدیریت سیستم بلاک حاجی نوروز</h2>
            <p>بخش ادمین</p>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-dismissible fade show" role="alert">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <form method="POST" id="loginForm">
            <div class="form-group">
                <label for="username" class="form-label">نام کاربری</label>
                <div class="input-group">
                    <input type="text" class="form-control" id="username" name="username" 
                           placeholder="نام کاربری خود را وارد کنید" required autofocus>
                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                </div>
            </div>
            
            <div class="form-group password-container">
                <label for="password" class="form-label">رمز عبور</label>
                <div class="input-group">
                    <input type="password" class="form-control" id="password" name="password" 
                           placeholder="رمز عبور خود را وارد کنید" required>
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <i class="fas fa-eye password-toggle" id="togglePassword"></i>
                </div>
            </div>
            
            <div class="form-check">
                <input type="checkbox" class="form-check-input" id="remember" name="remember">
                <label class="form-check-label" for="remember">مرا به خاطر بسپار</label>
            </div>
            
            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt"></i> ورود
            </button>
            
            <div class="login-footer">
                <p>حساب کاربری ندارید؟ <a href="#">با مدیر سیستم تماس بگیرید</a></p>
                <p><a href="#">رمز عبور خود را فراموش کرده اید؟</a></p>
            </div>
        </form>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
       
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        
        togglePassword.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.classList.toggle('fa-eye-slash');
            this.classList.toggle('fa-eye');
        });
        
        document.getElementById('loginForm').addEventListener('submit', function(event) {
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value.trim();
            
            if (!username || !password) {
                event.preventDefault();
                alert('لطفا تمام فیلدها را پر کنید');
                return false;
            }
            
          
            const btn = this.querySelector('button[type="submit"]');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> در حال احراز هویت...';
            btn.disabled = true;
        });
        
   
        window.onload = function() {
            if (window.history.replaceState) {
                window.history.replaceState(null, null, window.location.href);
            }
            
          
            const elements = document.querySelectorAll('.floating');
            elements.forEach((el, index) => {
                el.style.animationDelay = `${index * 0.1}s`;
            });
        };
        
       
        let backgrounds = [
            'https://source.unsplash.com/random/1920x1080/?apartment',
            'https://source.unsplash.com/random/1920x1080/?building',
            'https://source.unsplash.com/random/1920x1080/?dormitory',
            'https://source.unsplash.com/random/1920x1080/?hostel'
        ];
        
        let currentBg = 0;
        
        function changeBackground() {
            currentBg = (currentBg + 1) % backgrounds.length;
            document.body.style.backgroundImage = `url(${backgrounds[currentBg]})`;
        }
        
      
        setInterval(changeBackground, 30000);
    </script>
</body>
</html>