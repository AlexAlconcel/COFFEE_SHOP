<?php 
include "connections.php";
session_start();

// Redirect if already logged in
if (isset($_SESSION["admin_id"])) {
    header("Location: dashboard.php");
    exit();
}

// Process login form submission
$login_error = false;
if (isset($_POST["submit1"])) {
    $username = mysqli_real_escape_string($link, $_POST['username']);
    $password = $_POST['password'];
    
    $res = mysqli_query($link, "SELECT * FROM admin_login WHERE username='$username'");
    if ($row = mysqli_fetch_assoc($res)) {
        if ($password === $row['password']) {
            $_SESSION["admin_id"] = $row['id'];
            $_SESSION["admin_username"] = $row['username'];
            $_SESSION["login_success"] = true;
            mysqli_query($link, "UPDATE admin_login SET last_login=NOW() WHERE id=" . $row['id']);
            header("Location: dashboard.php");
            exit();
        } else {
            $login_error = true;
        }
    } else {
        $login_error = true;
    }
}
?>
<!doctype html>
<html class="no-js" lang="">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Driftwood Coffee Admin</title>
    <meta name="description" content="Admin Login">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="shortcut icon" href="favicon.ico">
    <link rel="stylesheet" href="assets/css/font-awesome.min.css">
    <link href="https://fonts.googleapis.com/css?family=Open+Sans:400,600,700,800" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght:400;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Open Sans', sans-serif;
            height: 100vh;
            overflow: hidden;
        }

        .login-container {
            display: flex;
            height: 100vh;
        }

        /* Left Side - Form */
        .login-left { flex: 1; background: #4a3f35; display: flex; align-items: center; justify-content: center; padding: 40px; position: relative; }

        .login-form-wrapper {
            width: 100%;
            max-width: 420px;
            animation: fadeInLeft 0.8s ease;
        }

        @keyframes fadeInLeft {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .logo-section {
            text-align: center;
            margin-bottom: 50px;
        }

        .logo-icon {
            font-size: 48px;
            color: #d4a574;
            margin-bottom: 15px;
        }

        .logo-text {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            color: #fff;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .logo-divider {
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 15px 0;
        }

        .logo-divider::before,
        .logo-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: rgba(255, 255, 255, 0.2);
        }

        .logo-divider i {
            margin: 0 15px;
            color: #d4a574;
            font-size: 12px;
        }

        .welcome-text {
            text-align: center;
            margin-bottom: 40px;
        }

        .welcome-text h2 {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            color: #fff;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .welcome-text p {
            color: rgba(255, 255, 255, 0.7);
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            color: rgba(255, 255, 255, 0.9);
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 10px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper input {
            width: 100%;
            padding: 14px 45px 14px 15px;
            background: rgba(255, 255, 255, 0.5);
            border: 2px solid rgba(255, 255, 255, 0.7);
            border-radius: 8px;
            color: #fff;
            font-size: 15px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .input-wrapper input::placeholder {
            color: rgba(255, 255, 255, 0.9);
            font-weight: 400;
        }

        .input-wrapper input:focus {
            outline: none;
            background: rgba(255, 255, 255, 0.6);
            border-color: #d4a574;
            box-shadow: 0 0 0 3px rgba(212, 165, 116, 0.3);
        }

        .input-icon {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255, 255, 255, 0.95);
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .input-icon:hover {
            color: #d4a574;
        }

        .btn-signin {
            width: 100%;
            padding: 15px;
            background: #d4a574;
            border: none;
            border-radius: 8px;
            color: #4a3f35;
            font-size: 14px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }

        .btn-signin:hover {
            background: #c69563;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(212, 165, 116, 0.3);
        }

        .tagline {
            text-align: center;
            margin-top: 40px;
            padding-top: 30px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .tagline-divider {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 12px;
        }

        .tagline-divider::before,
        .tagline-divider::after {
            content: '';
            width: 40px;
            height: 1px;
            background: rgba(255, 255, 255, 0.2);
        }

        .tagline-divider i {
            margin: 0 12px;
            color: #d4a574;
            font-size: 10px;
        }

        .tagline p {
            color: rgba(255, 255, 255, 0.6);
            font-size: 13px;
            font-style: italic;
        }

        .alert-danger {
            background: rgba(220, 53, 69, 0.2);
            border: 1px solid rgba(220, 53, 69, 0.5);
            border-left: 4px solid #dc3545;
            color: #fff;
            padding: 12px 15px;
            border-radius: 8px;
            font-size: 14px;
            margin-top: 20px;
            display: none;
            animation: shake 0.5s ease;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }

        /* Right Side - Image */
        .login-right {
            flex: 1;
            background: url('assets/images/driftwoodbg.png') no-repeat center center;
            background-size: cover;
            position: relative;
        }

        .login-right::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.1);
        }

        /* Responsive */
        @media (max-width: 992px) {
            .login-right {
                display: none;
            }

            .login-left {
                flex: 1;
            }
        }

        @media (max-width: 576px) {
            .login-left {
                padding: 30px 20px;
            }

            .logo-text {
                font-size: 26px;
            }

            .welcome-text h2 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- Left Side - Form -->
        <div class="login-left">
            <div class="login-form-wrapper">
                <div class="logo-section">
                    <div class="logo-icon">
                        <img src="assets/images/logocoffee.png" width="100px" alt="Driftwood Coffee">
                    </div>
                    <div class="logo-text">Driftwood Coffee </div>
                    <div class="logo-divider">
                        <i class="fa fa-circle"></i>
                    </div>
                </div>

                <div class="welcome-text">
                    <h2>Welcome Back, Admin!</h2>
                    <p>Sign in to continue to your dashboard</p>
                </div>

                <form name="form1" action="" method="post">
                    <div class="form-group">
                        <label>Username</label>
                        <div class="input-wrapper">
                            <input type="text" name="username" placeholder="Enter your username" required>
                            <i class="fa fa-user input-icon"></i>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Password</label>
                        <div class="input-wrapper">
                            <input type="password" id="password" name="password" placeholder="Enter your password" required>
                            <i class="fa fa-eye-slash input-icon" id="password-icon" onclick="togglePassword()"></i>
                        </div>
                    </div>

                    <button type="submit" name="submit1" class="btn-signin">Sign In</button>

                    <div class="alert-danger" id="invalidusernameorpassword">
                        <i class="fa fa-exclamation-circle"></i> Invalid Username or Password!
                    </div>
                </form>

                <div class="tagline">
                    <div class="tagline-divider">
                        <i class="fa fa-circle"></i>
                    </div>
                    <p>Good coffee. Real connections.</p>
                </div>
            </div>
        </div>

        <!-- Right Side - Image -->
        <div class="login-right" img src="driftwoodbg.png"></div>
    </div>

    <script>
        function togglePassword() {
            const passwordField = document.getElementById('password');
            const passwordIcon = document.getElementById('password-icon');

            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                passwordIcon.classList.remove('fa-eye-slash');
                passwordIcon.classList.add('fa-eye');
            } else {
                passwordField.type = 'password';
                passwordIcon.classList.remove('fa-eye');
                passwordIcon.classList.add('fa-eye-slash');
            }
        }
        
        <?php if ($login_error): ?>
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('invalidusernameorpassword').style.display = 'block';
        });
        <?php endif; ?>
    </script>
</body>
</html>
