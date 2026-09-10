<?php
session_start();
include "connections.php";

// Check if admin is logged in
if(!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

// Include header after session checks and redirects
include 'header.php';
?>
<link rel="stylesheet" href="assets/css/coffee-theme.css">
<?php

// Determine the sorting order
$sort_order = "DESC"; // Default sort order
if (isset($_GET['sort']) && $_GET['sort'] == 'asc') {
    $sort_order = "ASC";
}

// Initialize specific date filter variable
$specific_date = "";
$date_filter_sql = "";

// Check if specific date filter is set
if (isset($_GET['specific_date']) && !empty($_GET['specific_date'])) {
    $specific_date = mysqli_real_escape_string($link, $_GET['specific_date']);
    // Add specific date filter to SQL query (match the date part of report_time)
    $date_filter_sql = " WHERE DATE(report_time) = '" . $specific_date . "'";
}

$sql = "SELECT r.*, o.order_status FROM order_reports r 
       LEFT JOIN orders o ON r.order_id = o.id" . $date_filter_sql . " ORDER BY r.report_time " . $sort_order;
$result = mysqli_query($link, $sql);

// Determine the link for the opposite sort order, preserving specific date filter
$opposite_sort_order = ($sort_order == "ASC") ? "desc" : "asc";
$sort_link = "?sort=" . $opposite_sort_order;
if (!empty($specific_date)) {
     $sort_link .= "&specific_date=" . urlencode($specific_date);
}

?>
<div class="breadcrumbs">
    <div class="col-sm-4">
        <div class="page-header float-left">
            <div class="page-title">
                <h1>Order Reports</h1>
            </div>
        </div>
    </div>
    <div class="col-sm-8">
        <div class="page-header float-right">
            <div class="page-title">
                <ol class="breadcrumb text-right">
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li class="active">Order Reports</li>
                </ol>
            </div>
        </div>
    </div>
</div>
<div class="content mt-3">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <strong class="card-title">Order Reports</strong>
                </div>
                <div class="card-body">
                    <!-- Specific Date Filter Form -->
                    <form action="" method="GET" class="form-inline mb-3" id="dateFilterForm">
                        <div class="input-group mr-2">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fa fa-calendar"></i></span>
                            </div>
                            <input type="date" id="specific_date" name="specific_date" class="form-control form-control-sm" value="<?= htmlspecialchars($specific_date) ?>">
                        </div>

                        <select name="sort" class="form-control form-control-sm ml-2" onchange="this.form.submit()">
                            <option value="desc" <?php echo (!isset($_GET['sort']) || $_GET['sort'] == 'desc') ? 'selected' : ''; ?>>Newest First</option>
                            <option value="asc" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'asc') ? 'selected' : ''; ?>>Oldest First</option>
                        </select>

                    </form>
                    <!-- End Specific Date Filter Form -->

                    <div class="table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Order ID</th>
                                    <th>User ID</th>
                                    <th>Reason</th>
                                    <th>
                                        <a href="<?= $sort_link ?>" class="text-white">
                                            Reported At
                                            <?php if ($sort_order == "ASC"): ?>
                                                <i class="fa fa-sort-up ml-1"></i>
                                            <?php else: ?>
                                                <i class="fa fa-sort-down ml-1"></i>
                                            <?php endif; ?>
                                        </a>
                                    </th>
                                    <th>Order Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($row = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['id']) ?></td>
                                    <td><?= htmlspecialchars($row['order_id']) ?></td>
                                    <td><?= htmlspecialchars($row['user_id']) ?></td>
                                    <td><?= htmlspecialchars($row['report_reason']) ?></td>
                                    <td><?= date('M d, Y h:i A', strtotime($row['report_time'])) ?></td>
                                    <td>
                                        <?php
                                        $status_class = '';
                                        switch(strtolower($row['order_status'])) {
                                            case 'pending': $status_class = 'badge-warning'; break;
                                            case 'processing': $status_class = 'badge-info'; break;
                                            case 'completed': $status_class = 'badge-success'; break;
                                            case 'cancelled': $status_class = 'badge-danger'; break;
                                            default: $status_class = 'badge-secondary'; break;
                                        }
                                        ?>
                                        <span class="badge <?= $status_class ?>"><?= ucfirst(htmlspecialchars($row['order_status'] ?? 'Unknown')) ?></span>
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
</div>

<script>
    document.getElementById('specific_date').onchange = function() {
        document.getElementById('dateFilterForm').submit();
    };
</script>

<?php include 'footer.php'; ?>