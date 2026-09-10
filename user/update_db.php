<?php
// Include database connection
include '../admin/connections.php';

// Check if profile_image column exists in users table
$check_column = mysqli_query($link, "SHOW COLUMNS FROM users LIKE 'profile_image'");
if(mysqli_num_rows($check_column) == 0) {
    // Add profile_image column to users table
    $query = "ALTER TABLE users ADD COLUMN profile_image VARCHAR(255) DEFAULT NULL AFTER country";
    
    if(mysqli_query($link, $query)) {
        echo "<p style='color:green'>Successfully added profile_image column to users table.</p>";
    } else {
        echo "<p style='color:red'>Error adding profile_image column: " . mysqli_error($link) . "</p>";
    }
} else {
    echo "<p style='color:blue'>profile_image column already exists in users table.</p>";
}

// Create directory for profile images
$upload_dir = '../uploads/profile_images/';
if (!file_exists($upload_dir)) {
    if (mkdir($upload_dir, 0755, true)) {
        echo "<p style='color:green'>Successfully created directory for profile images.</p>";
    } else {
        echo "<p style='color:red'>Failed to create directory for profile images. Please create it manually: $upload_dir</p>";
    }
} else {
    echo "<p style='color:blue'>Directory for profile images already exists.</p>";
}

echo "<p>Database update completed.</p>";
echo "<p><a href='profile.php'>Go to your profile</a> to upload a profile picture.</p>";
?> 
