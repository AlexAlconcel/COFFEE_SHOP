<?php
include 'header.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Set alert message in session
    $_SESSION['alert_message'] = "Please log in first to view your profile.";
    $_SESSION['alert_type'] = "warning";
    
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get user data
$user_query = mysqli_query($link, "SELECT * FROM users WHERE id = '$user_id'") or die(mysqli_error($link));
$user = mysqli_fetch_array($user_query);

// Handle form submission
if (isset($_POST['update_profile'])) {
    $name = mysqli_real_escape_string($link, $_POST['name']);
    $phone = mysqli_real_escape_string($link, $_POST['phone']);
    $address = mysqli_real_escape_string($link, $_POST['address']);
    $city = mysqli_real_escape_string($link, $_POST['city']);
    $state = mysqli_real_escape_string($link, $_POST['state']);
    $zip_code = mysqli_real_escape_string($link, $_POST['zip_code']);
    $country = mysqli_real_escape_string($link, $_POST['country']);
    
    // Handle profile picture upload
    $profile_image = $user['profile_image']; // Default to current image
    
    if(isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
        $allowed = array('jpg', 'jpeg', 'png', 'gif');
        $filename = $_FILES['profile_image']['name'];
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        
        if(in_array(strtolower($ext), $allowed)) {
            $new_filename = 'user_' . $user_id . '_' . time() . '.' . $ext;
            $upload_dir = '../uploads/profile_images/';
            
            // Create directory if it doesn't exist
            if(!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $upload_path = $upload_dir . $new_filename;
            
            if(move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path)) {
                // Delete old profile image if exists
                if(!empty($user['profile_image']) && file_exists('../' . $user['profile_image'])) {
                    unlink('../' . $user['profile_image']);
                }
                
                $profile_image = 'uploads/profile_images/' . $new_filename;
            } else {
                $error = "Failed to upload image. Please try again.";
            }
        } else {
            $error = "Invalid file type. Please upload JPG, JPEG, PNG or GIF files only.";
        }
    }
    
    // Update user information
    $update_query = "UPDATE users SET 
                    name = '$name',
                    phone = '$phone',
                    address = '$address',
                    city = '$city',
                    state = '$state',
                    zip_code = '$zip_code',
                    country = '$country',
                    profile_image = '$profile_image'
                    WHERE id = '$user_id'";
    
    if (mysqli_query($link, $update_query)) {
        $success = "Profile updated successfully!";
        
        // Refresh user data
        $user_query = mysqli_query($link, "SELECT * FROM users WHERE id = '$user_id'") or die(mysqli_error($link));
        $user = mysqli_fetch_array($user_query);
    } else {
        $error = "Failed to update profile: " . mysqli_error($link);
    }
}

// Handle password change
if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate current password
    if (!password_verify($current_password, $user['password'])) {
        $error = "Current password is incorrect";
    } 
    // Check if new password and confirm password match
    else if ($new_password !== $confirm_password) {
        $error = "New passwords do not match";
    } 
    // Check if new password is strong enough
    else if (strlen($new_password) < 6) {
        $error = "New password must be at least 6 characters long";
    } 
    else {
        // Hash the new password
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        // Update password
        $update_query = "UPDATE users SET password = '$hashed_password' WHERE id = '$user_id'";
        
        if (mysqli_query($link, $update_query)) {
            $success = "Password changed successfully!";
        } else {
            $error = "Failed to change password: " . mysqli_error($link);
        }
    }
}
?>

<!-- Page Title -->
<section class="page-title" style="background-image: url(assets/images/background/11.jpg)">
    <div class="auto-container">
        <h1>My Profile</h1>
        <ul class="bread-crumb clearfix">
            <li><a href="index.php">Home</a></li>
            <li>My Profile</li>
        </ul>
    </div>
</section>
<!-- End Page Title -->

<!-- Profile Section -->
<section class="profile-section">
    <div class="auto-container">
        <?php if (!empty($error)) { ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php } ?>
        
        <?php if (!empty($success)) { ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php } ?>
        
        <div class="row clearfix">
            <div class="col-md-4">
                <div class="profile-sidebar">
                    <div class="profile-info">
                        <div class="profile-image">
                            <div class="image-box">
                                <?php if (!empty($user['profile_image']) && file_exists('../' . $user['profile_image'])) { ?>
                                    <img src="<?php echo '../' . $user['profile_image']; ?>" alt="<?php echo $user['name']; ?>" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover;">
                                <?php } else { ?>
                                    <i class="fas fa-user-circle" style="font-size: 100px; color: #ccc;"></i>
                                <?php } ?>
                            </div>
                            <h3><?php echo $user['name']; ?></h3>
                            <p><?php echo $user['email']; ?></p>
                        </div>
                        
                        <div class="profile-links">
                            <ul>
                                <li class="active"><a href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
                                <li><a href="orders.php"><i class="fas fa-shopping-bag"></i> Orders</a></li>
                                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="profile-content">
                    <div class="sec-title mb-4">
                        <h2>Account Information</h2>
                    </div>
                    
                    <!-- Personal Information -->
                    <div class="profile-form">
                        <form method="post" action="" enctype="multipart/form-data">
                            <div class="row clearfix">
                                <div class="form-group col-md-6">
                                    <label>Full Name</label>
                                    <input type="text" name="name" value="<?php echo $user['name']; ?>" class="form-control" required>
                                </div>
                                
                                <div class="form-group col-md-6">
                                    <label>Email</label>
                                    <input type="email" value="<?php echo $user['email']; ?>" class="form-control" readonly>
                                    <small class="form-text text-muted">Email cannot be changed</small>
                                </div>
                                
                                <div class="form-group col-md-6">
                                    <label>Phone</label>
                                    <input type="text" name="phone" value="<?php echo $user['phone']; ?>" class="form-control">
                                </div>
                                
                                <div class="form-group col-md-12">
                                    <label>Address</label>
                                    <input type="text" name="address" value="<?php echo $user['address']; ?>" class="form-control">
                                </div>
                                
                                <div class="form-group col-md-6">
                                    <label>City</label>
                                    <input type="text" name="city" value="<?php echo $user['city']; ?>" class="form-control">
                                </div>
                                
                                <div class="form-group col-md-6">
                                    <label>State</label>
                                    <input type="text" name="state" value="<?php echo $user['state']; ?>" class="form-control">
                                </div>
                                
                                <div class="form-group col-md-6">
                                    <label>Zip Code</label>
                                    <input type="text" name="zip_code" value="<?php echo $user['zip_code']; ?>" class="form-control">
                                </div>
                                
                                <div class="form-group col-md-6">
                                    <label>Country</label>
                                    <select name="country" class="form-control">
                                        <option value="">Select Country</option>
                                        <option value="USA" <?php echo ($user['country'] == 'USA') ? 'selected' : ''; ?>>USA</option>
                                        <option value="Canada" <?php echo ($user['country'] == 'Canada') ? 'selected' : ''; ?>>Canada</option>
                                        <option value="UK" <?php echo ($user['country'] == 'UK') ? 'selected' : ''; ?>>UK</option>
                                        <option value="Australia" <?php echo ($user['country'] == 'Australia') ? 'selected' : ''; ?>>Australia</option>
                                        <option value="India" <?php echo ($user['country'] == 'India') ? 'selected' : ''; ?>>India</option>
                                        <option value="Pakistan" <?php echo ($user['country'] == 'Pakistan') ? 'selected' : ''; ?>>Pakistan</option>
                                        <option value="China" <?php echo ($user['country'] == 'China') ? 'selected' : ''; ?>>China</option>
                                        <option value="Japan" <?php echo ($user['country'] == 'Japan') ? 'selected' : ''; ?>>Japan</option>
                                        <option value="Other" <?php echo ($user['country'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                                
                                <div class="form-group col-md-12">
                                    <label>Profile Image</label>
                                    <input type="file" name="profile_image" class="form-control">
                                </div>
                                
                                <div class="form-group col-md-12">
                                    <button type="submit" name="update_profile" class="theme-btn btn-style-one"><span class="txt">Update Profile</span></button>
                                </div>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Change Password -->
                    <div class="sec-title mt-5 mb-4">
                        <h2>Change Password</h2>
                    </div>
                    
                    <div class="password-form">
                        <form method="post" action="">
                            <div class="row clearfix">
                                <div class="form-group col-md-12">
                                    <label>Current Password</label>
                                    <input type="password" name="current_password" class="form-control" required>
                                </div>
                                
                                <div class="form-group col-md-6">
                                    <label>New Password</label>
                                    <input type="password" name="new_password" class="form-control" required>
                                </div>
                                
                                <div class="form-group col-md-6">
                                    <label>Confirm New Password</label>
                                    <input type="password" name="confirm_password" class="form-control" required>
                                </div>
                                
                                <div class="form-group col-md-12">
                                    <button type="submit" name="change_password" class="theme-btn btn-style-one"><span class="txt">Change Password</span></button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- End Profile Section -->

<?php include 'footer.php'; ?> 