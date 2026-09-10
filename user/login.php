<?php
// Only start session if one doesn't already exist
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include '../admin/connections.php';

// Check if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Set alert message if redirected from favorites
if (isset($_GET['redirect']) && $_GET['redirect'] == 'favorites') {
    $_SESSION['alert_message'] = "Please log in first to view your favorites.";
    $_SESSION['alert_type'] = "warning";
}

$error = '';
$success = '';

// Handle login form submission
if (isset($_POST['login'])) {
    $email = mysqli_real_escape_string($link, $_POST['email']);
    $password = $_POST['password'];
    
    // Check if user exists
    $res = mysqli_query($link, "SELECT * FROM users WHERE email = '$email'") or die(mysqli_error($link));
    
    if (mysqli_num_rows($res) > 0) {
        $row = mysqli_fetch_array($res);
        
        // Verify password
        if (password_verify($password, $row['password'])) {
            // Check if user is blocked
            $status = isset($row['status']) ? $row['status'] : 'active';
            
            if ($status == 'blocked') {
                $error = "Your account has been blocked. Please contact the administrator for assistance.";
            } else {
                // Set session
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['user_name'] = $row['name'];
                $_SESSION['user_email'] = $row['email'];
                
                // Check if there's a redirect parameter
                if (isset($_GET['redirect'])) {
                    header("Location: " . $_GET['redirect'] . ".php");
                } else {
                    // Redirect to home page
                    header("Location: index.php");
                }
                exit();
            }
        } else {
            $error = "Invalid password";
        }
    } else {
        $error = "Email not registered";
    }
}

include 'header.php';
?>

<!-- Page Title -->
<section class="page-title" style="background-image: url(assets/images/background/11.jpg)">
    <div class="auto-container">
        <h1>Login</h1>
        <ul class="bread-crumb clearfix">
            <li><a href="index.php">Home</a></li>
            <li>Login</li>
        </ul>
    </div>
</section>
<!-- End Page Title -->

<!-- Login Section -->
<section class="login-section py-5">
    <div class="auto-container">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8 col-sm-12">
                <div class="card border-0 rounded-lg shadow">
                    <div class="card-body p-4 p-md-5">
                        
                        <?php if (!empty($error)) { ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php } ?>
                        
                        <?php if (!empty($success)) { ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php } ?>
                        
                        <?php if (isset($_SESSION['alert_message'])) { ?>
                            <div class="alert alert-<?php echo isset($_SESSION['alert_type']) ? $_SESSION['alert_type'] : 'info'; ?>">
                                <?php 
                                echo $_SESSION['alert_message']; 
                                unset($_SESSION['alert_message']);
                                unset($_SESSION['alert_type']);
                                ?>
                            </div>
                        <?php } ?>
                        
                        <form method="post" action="">
                            <div class="form-group mb-3">
                                <label for="username" class="form-label">Email</label>
                                <input type="email" id="email" name="email" class="form-control" placeholder="Email" required>
                            </div>
                            
                            <div class="form-group mb-4">
                                <label for="password" class="form-label">Password</label>
                                <div class="position-relative">
                                    <input type="password" id="password" name="password" class="form-control" placeholder="Password" required>
                                    <i class="fa fa-eye-slash password-toggle" onclick="togglePassword()" style="position: absolute; right: 15px; top: 15px; cursor: pointer;"></i>
                                </div>
                            </div>
                            
                            <div class="form-group mb-4 text-center">
                                <button type="submit" name="login" class="btn theme-btn btn-style-one1 w-100 py-2 text-uppercase" style="background-color: #C68642 !important; color: #fff !important; border: 2px solid #C68642 !important; border-radius: 25px !important;" onmouseover="this.style.backgroundColor='transparent'; this.style.color='#C68642';" onmouseout="this.style.backgroundColor='#C68642'; this.style.color='#fff';">LOGIN</button>
                            </div>
                            
                            <div class="form-group text-center">
                                <a href="forgot_password.php" class="text-primary">Forgot Password?</a>
                            </div>
                            
                            <div class="form-group text-center">
                                <div class="mt-2">Don't have an account? <a href="register.php" class="text-danger">Register here</a></div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- End Login Section -->

<style>
.login-section .theme-btn.btn-style-one,
.login-section button.theme-btn.btn-style-one,
.login-section .btn.theme-btn.btn-style-one {
    background-color: #C68642 !important;
    color: #fff !important;
    border: 2px solid #C68642 !important;
    border-radius: 25px !important;
    font-weight: 600 !important;
    letter-spacing: 1px !important;
    padding: 12px 30px !important;
    transition: all 0.4s ease, transform 0.3s ease !important;
    text-transform: uppercase !important;
    box-shadow: 0 6px 14px rgba(198, 134, 66, 0.35) !important;
    cursor: pointer !important;
}
.login-section .theme-btn.btn-style-one:hover,
.login-section button.theme-btn.btn-style-one:hover,
.login-section .btn.theme-btn.btn-style-one:hover,
.login-section .theme-btn.btn-style-one:focus,
.login-section button.theme-btn.btn-style-one:focus,
.login-section .btn.theme-btn.btn-style-one:focus,
.login-section .theme-btn.btn-style-one:active,
.login-section button.theme-btn.btn-style-one:active,
.login-section .btn.theme-btn.btn-style-one:active {
    background-color: transparent !important;
    color: #C68642 !important;
    border-color: #C68642 !important;
    box-shadow: 0 10px 22px rgba(198, 134, 66, 0.4) !important;
    transform: scale(1.05) translateY(-3px) !important;
}
.form-control {
    padding: 12px;
    border-radius: 0;
    border: 1px solid #ddd;
}
.form-control:focus {
    box-shadow: none;
    border-color: #C68642;
}
.form-label {
    font-weight: 500;
}
.login-section {
    background-color: #f8f9fa;
}
</style>

<script>
function togglePassword() {
    var x = document.getElementById("password");
    var icon = document.querySelector(".password-toggle");
    
    if (x.type === "password") {
        x.type = "text";
        icon.classList.remove("fa-eye-slash");
        icon.classList.add("fa-eye");
    } else {
        x.type = "password";
        icon.classList.remove("fa-eye");
        icon.classList.add("fa-eye-slash");
    }
}
</script>

<?php include 'footer.php'; ?> 
