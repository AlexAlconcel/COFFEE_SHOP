<?php
session_start();
include "../admin/connections.php";

// Check if cashier is already logged in
if (isset($_SESSION["cashier_id"])) {
    header("Location: pos.php");
    exit();
}

$login_error = false;
if (isset($_POST["submit"])) {
    $username = mysqli_real_escape_string($link, $_POST["username"]);
    $password = $_POST["password"];

    // Allow only the new cashier accounts (cashier1, cashier2, cashier3)
    $res = mysqli_query($link, "SELECT * FROM admin_login WHERE username='$username' AND username IN ('cashier1', 'cashier2', 'cashier3') AND role='staff' LIMIT 1");
    if ($row = mysqli_fetch_assoc($res)) {
        if ($password === $row["password"]) {
            $_SESSION["cashier_id"] = $row["id"];
            $_SESSION["cashier_username"] = $row["username"];
            
            // Update last login
            mysqli_query($link, "UPDATE admin_login SET last_login=NOW() WHERE id=" . intval($row["id"]));
            
            header("Location: pos.php");
            exit();
        }
    }

    $login_error = true;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Coffee Shop POS - Cashier Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #4ca1af;
            --secondary-color: #2c3e50;
            --success-color: #28a745;
            --danger-color: #dc3545;
        }

        body {
            background: linear-gradient(135deg, #2c3e50 0%, #4ca1af 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            padding: 40px;
            max-width: 420px;
            width: 100%;
            transition: all 0.3s ease;
        }

        .login-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }

        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-header h2 {
            color: var(--primary-color);
            margin-bottom: 10px;
            font-weight: bold;
        }

        .login-header p {
            color: #666;
            margin: 0;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-control {
            width: 100%;
            border-radius: 10px;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            transition: all 0.3s ease;
            font-size: 16px;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(76, 161, 175, 0.25);
            outline: none;
        }

        .login-btn {
            width: 100%;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border: none;
            border-radius: 25px;
            padding: 12px;
            font-weight: bold;
            font-size: 16px;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .login-btn:hover {
            transform: scale(1.02);
            box-shadow: 0 5px 15px rgba(76, 161, 175, 0.3);
        }

        .alert-danger {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            border: none;
            border-radius: 10px;
            color: #721c24;
            padding: 15px;
            margin-bottom: 20px;
            animation: shake 0.5s ease;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .back-link {
            text-align: center;
            margin-top: 20px;
        }

        .back-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .back-link a:hover {
            color: var(--secondary-color);
            text-decoration: underline;
        }

        .coffee-icon {
            font-size: 48px;
            color: var(--primary-color);
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="coffee-icon">
                <img src="images/logocoffee.png" alt="Driftwood Coffee" style="height: 60px; margin-bottom: 10px;">
            </div>
            <h2>Cashier Login</h2>
            <p>Coffee Shop POS System</p>
        </div>

        <form method="post" action="">
            <div class="form-group">
                <label for="username" class="form-label">
                    <i class="fas fa-user"></i> Select Cashier
                </label>
                <select class="form-control" id="username" name="username" required style="height: 48px;">
                    <option value="">Choose Cashier...</option>
                    <option value="cashier1" <?php echo (isset($_POST['username']) && $_POST['username'] == 'cashier1') ? 'selected' : ''; ?>>Cashier 1</option>
                    <option value="cashier2" <?php echo (isset($_POST['username']) && $_POST['username'] == 'cashier2') ? 'selected' : ''; ?>>Cashier 2</option>
                    <option value="cashier3" <?php echo (isset($_POST['username']) && $_POST['username'] == 'cashier3') ? 'selected' : ''; ?>>Cashier 3</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="password" class="form-label">
                    <i class="fas fa-lock"></i> Password
                </label>
                <input type="password" class="form-control" id="password" name="password" 
                       placeholder="Enter password" required>
            </div>
            
            <button type="submit" name="submit" class="login-btn">
                <i class="fas fa-sign-in-alt"></i> Sign In
            </button>
            
            <?php if ($login_error): ?>
                <div class="alert-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    Invalid username or password. Please try again.
                </div>
            <?php endif; ?>
        </form>
    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        $(document).ready(function() {
            // Auto-focus on username field
            $('#username').focus();
            
            // Shake animation on error
            <?php if ($login_error): ?>
                $('.login-container').addClass('shake');
                setTimeout(function() {
                    $('.login-container').removeClass('shake');
                }, 500);
            <?php endif; ?>
            
            // Enter key submits form
            $('form').on('keypress', function(e) {
                if (e.which === 13) {
                    $(this).submit();
                }
            });
        });
    </script>
</body>
</html>
