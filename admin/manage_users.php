<?php
session_start();
include "connections.php";

// Check if admin is logged in
if(!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

// Handle action requests
if(isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $user_id = intval($_GET['id']);
    
    if($action == 'block') {
        // Add status field to users table if not already exists
        $check_column = mysqli_query($link, "SHOW COLUMNS FROM users LIKE 'status'");
        if(mysqli_num_rows($check_column) == 0) {
            mysqli_query($link, "ALTER TABLE users ADD COLUMN status ENUM('active', 'blocked') DEFAULT 'active'");
        }
        
        mysqli_query($link, "UPDATE users SET status='blocked' WHERE id=$user_id");
        header("Location: manage_users.php?msg=blocked");
        exit();
    }
    
    if($action == 'unblock') {
        mysqli_query($link, "UPDATE users SET status='active' WHERE id=$user_id");
        header("Location: manage_users.php?msg=unblocked");
        exit();
    }
}

// Get users list
$users = mysqli_query($link, "SELECT * FROM users ORDER BY id DESC");

include "header.php";
?>
<link rel="stylesheet" href="assets/css/coffee-theme.css">

<div class="breadcrumbs">
    <div class="col-sm-4">
        <div class="page-header float-left">
            <div class="page-title">
                <h1>Manage Users</h1>
            </div>
        </div>
    </div>
</div>

<div class="content mt-3">
    <div class="animated fadeIn">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <strong class="card-title">Users List</strong>
                    </div>
                    
                    <?php if(isset($_GET['msg'])): ?>
                    <div class="alert alert-success">
                        <?php 
                        if($_GET['msg'] == 'blocked') echo "User blocked successfully.";
                        if($_GET['msg'] == 'unblocked') echo "User unblocked successfully.";
                        ?>
                    </div>
                    <?php endif; ?>
                    
                    <div class="card-body">
                        <table id="bootstrap-data-table" class="table table-striped table-bordered data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Address</th>
                                    <th>Registered On</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($user = mysqli_fetch_array($users)): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td><?php echo $user['name']; ?></td>
                                    <td><?php echo $user['email']; ?></td>
                                    <td><?php echo $user['phone']; ?></td>
                                    <td>
                                        <?php 
                                        echo $user['address'];
                                        if(!empty($user['city'])) echo ", " . $user['city'];
                                        if(!empty($user['state'])) echo ", " . $user['state'];
                                        if(!empty($user['zip_code'])) echo " " . $user['zip_code'];
                                        ?>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <?php 
                                        $status = isset($user['status']) ? $user['status'] : 'active';
                                        if($status == 'active') {
                                            echo '<span class="badge badge-success">Active</span>';
                                        } else {
                                            echo '<span class="badge badge-danger">Blocked</span>';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <?php if(isset($user['status']) && $user['status'] == 'blocked'): ?>
                                        <a href="manage_users.php?action=unblock&id=<?php echo $user['id']; ?>" 
                                           class="btn btn-sm btn-success" 
                                           data-confirm="Are you sure you want to unblock this user?">
                                            Unblock
                                        </a>
                                        <?php else: ?>
                                        <a href="manage_users.php?action=block&id=<?php echo $user['id']; ?>" 
                                           class="btn btn-sm btn-outline-danger"
                                           data-confirm="Are you sure you want to block this user?">
                                           <i class="fa fa-ban" style="font-size: 20px;"></i>
                                        </a>
                                        <?php endif; ?>
                                        <a href="view_user_orders.php?user_id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fa fa-eye" style="font-size: 20px;"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include "footer.php"; ?>

<!-- DataTables -->
<script src="assets/js/lib/data-table/datatables.min.js"></script>
<script src="assets/js/lib/data-table/dataTables.bootstrap.min.js"></script>
<script src="assets/js/lib/data-table/dataTables.buttons.min.js"></script>
<script src="assets/js/lib/data-table/buttons.bootstrap.min.js"></script>
<script src="assets/js/lib/data-table/jszip.min.js"></script>
<script src="assets/js/lib/data-table/pdfmake.min.js"></script>
<script src="assets/js/lib/data-table/vfs_fonts.js"></script>
<script src="assets/js/lib/data-table/buttons.html5.min.js"></script>
<script src="assets/js/lib/data-table/buttons.print.min.js"></script>
<script src="assets/js/lib/data-table/buttons.colVis.min.js"></script> 