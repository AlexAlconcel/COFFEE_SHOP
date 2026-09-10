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
    <title>Coffee Shop</title>
    <meta name="description" content="Admin Login">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="shortcut icon" href="favicon.ico">
    <link rel="stylesheet" href="assets/css/normalize.css">
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/font-awesome.min.css">
    <link rel="stylesheet" href="assets/scss/style.css">
    <link href="https://fonts.googleapis.com/css?family=Open+Sans:400,600,700,800" rel="stylesheet">
    <style>
        body.bg-dark {
            background: linear-gradient(135deg, #2c3e50 0%, #4ca1af 100%);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden; /* Prevent scrollbars during animation */
        }

        /* Admin entrance animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        @keyframes slideInUp {
            from {
                transform: translateY(50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        @keyframes scaleIn {
            from {
                transform: scale(0.95);
                opacity: 0;
            }
            to {
                transform: scale(1);
                opacity: 1;
            }
        }

        @keyframes bounceFadeIn {
            0% {
                transform: scale(0.8) translateY(30px);
                opacity: 0;
            }
            50% {
                transform: scale(1.05) translateY(-5px);
                opacity: 0.8;
            }
            80% {
                transform: scale(0.98) translateY(3px);
                opacity: 0.9;
            }
            100% {
                transform: scale(1) translateY(0);
                opacity: 1;
            }
        }

        .sufee-login {
            width: 100%;
            animation: fadeIn 1s ease-out;
        }

        .login-content {
            padding: 30px 0;
        }

        .login-logo {
            text-align: center;
            margin-bottom: 30px;
            animation: slideInUp 0.8s ease-out forwards;
        }

        .login-form {
            background: #fff;
            padding: 40px;
            transition: all 0.3s ease;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            animation: bounceFadeIn 1s ease-out forwards;
            transform-origin: center;
        }

        .login-form:hover {
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.25);
        }

        .form-control:focus {
            border-color: #28a745;
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
        }

        .btn-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            transition: all 0.3s ease;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }

        .password-wrapper {
            position: relative;
        }

        .password-wrapper input {
            border-radius: 10px;
            padding: 12px 45px 12px 15px;
            font-size: 16px;
            width: 100%;
        }

        .toggle-password {
            position: absolute;
            top: 50%;
            right: 15px;
            transform: translateY(-50%);
            cursor: pointer;
            font-size: 18px;
            color: #6c757d;
        }

        .toggle-password:hover {
            color: #28a745;
        }

        /* Form element animations */
        .form-group {
            opacity: 0;
            animation: slideInUp 0.5s ease-out forwards;
        }

        .form-group:nth-child(1) {
            animation-delay: 0.3s;
        }

        .form-group:nth-child(2) {
            animation-delay: 0.5s;
        }

        .btn-success {
            opacity: 0;
            animation: scaleIn 0.5s ease-out 0.7s forwards;
        }

        #invalidusernameorpassword {
            animation: fadeIn 0.5s ease-out 0.3s forwards;
        }
    </style>
</head>
<body class="bg-dark">
    <div class="sufee-login d-flex align-content-center flex-wrap">
        <div class="container">
            <div class="login-content">
                <div class="login-logo">
                    <a href="#" style="font-size: 32px; color: white; font-weight: 600;">
                        Admin Login
                    </a>
                </div>
                <div class="login-form" style="border-radius: 20px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15); max-width: 500px; margin: 0 auto;">
                    <form name="form1" action="" method="post">
                        <div class="form-group">
                            <label style="font-size: 16px;">Username</label>
                            <input type="text" class="form-control" placeholder="Username" name="username" required style="border-radius: 10px; padding: 12px 15px; font-size: 16px;">
                        </div>
                        <div class="form-group">
                            <label style="font-size: 16px;">Password</label>
                            <div class="password-wrapper">
                                <input type="password" id="password" class="form-control" placeholder="Password" name="password" required>
                                <i id="password-icon" class="fa fa-eye-slash toggle-password" onclick="togglePassword()"></i>
                            </div>
                        </div>
                        <button type="submit" name="submit1" class="btn btn-success btn-flat m-b-30 m-t-30" style="border-radius: 10px; padding: 12px; width: 100%; font-size: 16px; font-weight: 600; text-transform: uppercase; margin-top: 15px;">Sign in</button>
                        <div class="alert alert-danger" id="invalidusernameorpassword" role="alert" style="margin-top: 15px; display: none; border-radius: 10px; font-size: 16px;">
                            Invalid Username OR Password!
                        </div>
                    </form>
                </div>
            </div>
        </div>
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

    <script src="assets/js/vendor/jquery-2.1.4.min.js"></script>
    <script src="assets/js/popper.min.js"></script>
    <script src="assets/js/plugins.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>
