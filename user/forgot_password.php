<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include 'header.php';
include '../admin/connections.php';

$step = 1;
$email = '';
$security_question = '';
$error = '';
$show_reset_form = false;

// Always get the email from POST if available
if (isset($_POST['email'])) {
    $email = trim($_POST['email']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['email']) && !isset($_POST['security_answer']) && !isset($_POST['new_password'])) {
        // Step 1: Get security question
        $stmt = $link->prepare("SELECT security_question FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->bind_result($security_question);
        if ($stmt->fetch() && $security_question) {
            $step = 2;
        } else {
            $error = "Email not found or security question not set.";
        }
        $stmt->close();
    } elseif (isset($_POST['security_answer']) && !isset($_POST['new_password'])) {
        // Step 2: Check answer
        $answer = trim($_POST['security_answer']);
        $stmt = $link->prepare("SELECT security_answer, security_question FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->bind_result($correct_answer, $security_question);
        if ($stmt->fetch() && strtolower($correct_answer) === strtolower($answer)) {
            $show_reset_form = true;
            $step = 3;
        } else {
            $error = "Incorrect answer.";
            $step = 2;
        }
        $stmt->close();
    } elseif (isset($_POST['new_password'])) {
        // Step 3: Reset password
        $new_password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
        $stmt = $link->prepare("UPDATE users SET password = ? WHERE email = ?");
        $stmt->bind_param("ss", $new_password, $email);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            include_once __DIR__ . '/../includes/app-dialog-helper.php';
            app_dialog_set_flash('Password reset successfully!', 'success', 'login.php');
            header('Location: login.php');
            exit;
        } else {
            $error = "Failed to reset password. Please try again.";
            $show_reset_form = true;
            $step = 3;
        }
        $stmt->close();
    }
}
?>

<div class="container" style="max-width: 400px; margin: 40px auto;">
    <h2>Forgot Password</h2>
    <?php if ($error) echo "<p style='color:red;'>$error</p>"; ?>

    <?php if ($step === 1): ?>
        <form method="post">
            <label>Email:</label>
            <input type="email" name="email" class="form-control" required>
            <button type="submit" class="btn btn-primary mt-2">Next</button>
        </form>
    <?php elseif ($step === 2): ?>
        <form method="post">
            <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
            <label>Security Question:</label>
            <input type="text" class="form-control" value="<?php echo htmlspecialchars($security_question); ?>" readonly>
            <label>Your Answer:</label>
            <input type="text" name="security_answer" class="form-control" required>
            <button type="submit" class="btn btn-primary mt-2">Next</button>
        </form>
    <?php elseif ($show_reset_form): ?>
        <form method="post">
            <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
            <label>New Password:</label>
            <div class="position-relative">
                <input type="password" name="new_password" id="new_password" class="form-control" required>
                <i class="fa fa-eye-slash password-toggle" onclick="togglePassword()" style="position: absolute; right: 15px; top: 12px; cursor: pointer;"></i>
            </div>
            <button type="submit" class="btn btn-success mt-3">Reset Password</button>
        </form>
        <script>
        function togglePassword() {
            var x = document.getElementById("new_password");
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
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
