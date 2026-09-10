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

$error = '';
$success = '';

// Handle registration form submission
if (isset($_POST['register'])) {
    $name = mysqli_real_escape_string($link, $_POST['name']);
    $email = mysqli_real_escape_string($link, $_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = mysqli_real_escape_string($link, $_POST['phone']);
    $security_question = mysqli_real_escape_string($link, $_POST['security_question']);
    $security_answer = mysqli_real_escape_string($link, $_POST['security_answer']);
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format";
    } 
    // Check if passwords match
    else if ($password !== $confirm_password) {
        $error = "Passwords do not match";
    } 
    // Check if password is strong enough (at least 6 characters)
    else if (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long";
    } 
    else {
        // Check if email is already registered
        $check_query = "SELECT * FROM users WHERE email = '$email'";
        $result = mysqli_query($link, $check_query) or die(mysqli_error($link));
        
        if (mysqli_num_rows($result) > 0) {
            $error = "Email is already registered";
        } else {
            // Hash the password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert new user into database
            $insert_query = "INSERT INTO users (name, email, password, phone, security_question, security_answer) VALUES ('$name', '$email', '$hashed_password', '$phone', '$security_question', '$security_answer')";
            
            if (mysqli_query($link, $insert_query)) {
                $success = "Registration successful! You can now login.";
            } else {
                $error = "Registration failed: " . mysqli_error($link);
            }
        }
    }
}

include 'header.php';
?>

<!-- Page Title -->
<section class="page-title" style="background-image: url(assets/images/background/11.jpg)">
    <div class="auto-container">
        <h1>Register</h1>
        <ul class="bread-crumb clearfix">
            <li><a href="index.php">Home</a></li>
            <li>Register</li>
        </ul>
    </div>
</section>
<!-- End Page Title -->

<!-- Registration Section -->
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
                        
                        <form method="post" action="">
                            <div class="form-group mb-3">
                                <label for="fullname" class="form-label">Full Name</label>
                                <input type="text" id="fullname" name="name" class="form-control" placeholder="Full Name" required>
                            </div>
                            
                            <div class="form-group mb-3">
                                <label for="username" class="form-label">Email</label>
                                <input type="email" id="email" name="email" class="form-control" placeholder="Email" required>
                            </div>
                            
                            <div class="form-group mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="text" id="phone" name="phone" class="form-control" placeholder="Phone Number" required>
                            </div>
                            
                            <div class="form-group mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="position-relative">
                                    <input type="password" id="password" name="password" class="form-control" placeholder="Password" required>
                                    <i class="fa fa-eye-slash password-toggle" onclick="togglePasswordField('password')" style="position: absolute; right: 15px; top: 15px; cursor: pointer;"></i>
                                </div>
                            </div>
                            
                            <div class="form-group mb-4">
                                <label for="confirm_password" class="form-label">Confirm Password</label>
                                <div class="position-relative">
                                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Confirm Password" required>
                                    <i class="fa fa-eye-slash confirm-password-toggle" onclick="togglePasswordField('confirm_password')" style="position: absolute; right: 15px; top: 15px; cursor: pointer;"></i>
                                </div>
                            </div>
                            
                            <div class="form-group mb-3">
                                <label for="security_question" class="form-label">Security Question</label>
                                <select id="security_question" name="security_question" class="form-control" required>
                                    <option value="">-- Select a question --</option>
                                    <option value="What is your mother's maiden name?">What is your mother's maiden name?</option>
                                    <option value="What was the name of your first pet?">What was the name of your first pet?</option>
                                    <option value="What is your favorite food?">What is your favorite food?</option>
                                    <option value="What city were you born in?">What city were you born in?</option>
                                </select>
                            </div>
                            <div class="form-group mb-4">
                                <label for="security_answer" class="form-label">Security Answer</label>
                                <input type="text" id="security_answer" name="security_answer" class="form-control" placeholder="Answer" required>
                            </div>
                            
                            <div class="form-group mb-4 text-center">
                                <button type="submit" name="register" class="btn theme-btn btn-style-one1 w-100 py-2 text-uppercase" style="background-color: #C68642 !important; color: #fff !important; border: 2px solid #C68642 !important; border-radius: 25px !important;" onmouseover="this.style.backgroundColor='transparent'; this.style.color='#C68642';" onmouseout="this.style.backgroundColor='#C68642'; this.style.color='#fff';">REGISTER</button>
                            </div>
                            
                            <div class="form-group text-center">
                                <div class="mt-2">Already have an account? <a href="login.php" class="text-danger">Login here</a></div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- End Registration Section -->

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
select.form-control {
    height: 45px;
    padding: 0 12px;
    width: 100%;
    border-radius: 0;
    background-color: #fff;
    border: 1px solid #ddd;
    cursor: pointer;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='8' height='8' viewBox='0 0 8 8'%3E%3Cpath fill='%23333' d='M6.28 1.22l-2.3 2.3-2.28-2.3-1.4 1.4 3.7 3.7 3.7-3.7-1.42-1.4z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 10px center;
    background-size: 10px;
    -webkit-appearance: none;
    -moz-appearance: none;
    appearance: none;
}
select.form-control:focus {
    border-color: #C68642;
    outline: none;
    box-shadow: none;
}
.custom-select-wrapper {
    position: relative;
    width: 100%;
}
</style>

<script>
function togglePasswordField(fieldId) {
    var field = document.getElementById(fieldId);
    var iconClass = fieldId === 'password' ? '.password-toggle' : '.confirm-password-toggle';
    var icon = document.querySelector(iconClass);
    
    if (field.type === "password") {
        field.type = "text";
        icon.classList.remove("fa-eye-slash");
        icon.classList.add("fa-eye");
    } else {
        field.type = "password";
        icon.classList.remove("fa-eye");
        icon.classList.add("fa-eye-slash");
    }
}

function togglePassword() {
    togglePasswordField('password');
    togglePasswordField('confirm_password');
}
</script>

<?php include 'footer.php'; ?> 
