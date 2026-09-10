<?php
session_start();
include '../admin/connections.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['order_id']) ? mysqli_real_escape_string($link, $_GET['order_id']) : '';

// Handle order received action
if (isset($_GET['action']) && $_GET['action'] == 'receive' && $order_id) {
    // Get current order details
    $orderCheck = mysqli_fetch_assoc(mysqli_query($link, "SELECT payment_method, payment_status FROM orders WHERE id='$order_id' AND user_id='$user_id'"));

    // Different handling based on payment method and status
    if ($orderCheck['payment_method'] == 'paypal' && $orderCheck['payment_status'] == 'paid') {
        // For PayPal orders that are already paid, just update order status
        $updateQuery = "UPDATE orders SET order_status = 'completed' WHERE id = '$order_id' AND user_id = '$user_id'";
    } else {
        // For COD orders, update both payment and order status
        $updateQuery = "UPDATE orders SET payment_status = 'paid', order_status = 'completed' WHERE id = '$order_id' AND user_id = '$user_id'";
    }

    if (mysqli_query($link, $updateQuery)) {
        // Success message
        $success_message = "Order Received!";
    } else {
        // Error message
        $error_message = "Error updating order status: " . mysqli_error($link);
    }
}

// Handle order cancellation
if (isset($_GET['action']) && $_GET['action'] == 'cancel' && $order_id) {
    // Get current order details
    $orderCheck = mysqli_fetch_assoc(mysqli_query($link, "SELECT order_status FROM orders WHERE id='$order_id' AND user_id='$user_id'"));

    // Only allow cancellation if order is not already completed
    if ($orderCheck['order_status'] != 'completed') {
        $updateQuery = "UPDATE orders SET order_status = 'cancelled', payment_status = 'failed' WHERE id = '$order_id' AND user_id = '$user_id'";

        if (mysqli_query($link, $updateQuery)) {
            // Success message
            $success_message = "Order Cancelled Successfully!";
        } else {
            // Error message
            $error_message = "Error cancelling order: " . mysqli_error($link);
        }
    } else {
        $error_message = "Completed orders cannot be cancelled.";
    }
}

if (!$order_id) {
    header("Location: orders.php");
    exit();
}

$order = mysqli_fetch_assoc(mysqli_query($link, "SELECT * FROM orders WHERE id='$order_id' AND user_id='$user_id'"));
if (!$order) {
    header("Location: orders.php");
    exit();
}

$user = mysqli_fetch_assoc(mysqli_query($link, "SELECT * FROM users WHERE id='$user_id'"));
$items = [];
$res = mysqli_query($link, "SELECT oi.*, f.menu_name FROM order_items oi JOIN menu f ON oi.menu_id=f.id WHERE oi.order_id='$order_id'");
while ($row = mysqli_fetch_assoc($res)) $items[] = $row;

include 'header.php';
?>
<section class="page-title" style="background-image: url(assets/images/background/11.jpg)">
    <div class="auto-container">
        <h1>Order Details</h1>
        <ul class="bread-crumb clearfix">
            <li><a href="index.php">Home</a></li>
            <li><a href="orders.php">My Orders</a></li>
            <li>Order Details</li>
        </ul>
    </div>
</section>
<section class="order-details-section py-5">
    <div class="auto-container">
        <div class="row justify-content-center">
            <div class="col-lg-10 col-md-12 col-sm-12">
                <?php if(isset($success_message)): ?>
                <div class="alert alert-success mb-4">
                    <?= $success_message ?>
                </div>
                <?php endif; ?>

                <?php if(isset($error_message)): ?>
                <div class="alert alert-danger mb-4">
                    <?= $error_message ?>
                </div>
                <?php endif; ?>

                <div class="card border-0 rounded-lg shadow">
                    <div class="card-body p-4 p-md-5">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h3 class="mb-0">Order #<?= htmlspecialchars($order['order_number']) ?></h3>
                            <?php if ($order['order_status'] == 'cancelled'): ?>
                                <span class="badge bg-danger" style="font-size: 14px; padding: 8px 12px;">Cancelled</span>
                            <?php elseif ($order['order_status'] == 'completed'): ?>
                                <span class="badge bg-success" style="font-size: 14px; padding: 8px 12px;">Completed</span>
                            <?php else: ?>
                                <span class="badge bg-warning" style="font-size: 14px; padding: 8px 12px;">Pending</span>
                            <?php endif; ?>
                        </div>
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h5>Order Information</h5>
                                <ul class="list-unstyled">
                                    <li><strong>Order Date:</strong> <?= date('F d, Y h:i A', strtotime($order['created_at'])) ?></li>
                                    <li><strong>Payment Method:</strong> <?= $order['payment_method'] == 'cash_on_delivery' ? 'Cash On Delivery' : 'PayPal' ?></li>
                                    <li><strong>Payment Status:</strong>
                                        <?php if ($order['payment_status'] == 'paid'): ?>
                                            <span class="badge bg-success">Paid</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">Pending</span>
                                        <?php endif; ?>
                                    </li>
                                    <li><strong>Transaction ID:</strong> <?= $order['transaction_id'] ?? 'N/A' ?></li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h5>Shipping Information</h5>
                                <ul class="list-unstyled">
                                    <li><strong>Name:</strong> <?= htmlspecialchars($order['shipping_name']) ?></li>
                                    <li><strong>Email:</strong> <?= htmlspecialchars($order['shipping_email']) ?></li>
                                    <li><strong>Phone:</strong> <?= htmlspecialchars($order['shipping_phone']) ?></li>
                                    <li><strong>Address:</strong> <?= htmlspecialchars($order['shipping_address']) ?>,
                                        <?= htmlspecialchars($order['shipping_city']) ?>,
                                        <?= htmlspecialchars($order['shipping_state']) ?>
                                        <?= htmlspecialchars($order['shipping_zip_code']) ?>,
                                        <?= htmlspecialchars($order['shipping_country']) ?>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        <h5 class="mb-3">Order Items</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th>Item</th>
                                        <th class="text-center">Quantity</th>
                                        <th class="text-end">Price</th>
                                        <th class="text-end">Total</th>
                                        <th class="text-center">Review</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $subtotal = 0;
                                    foreach ($items as $item):
                                        $item_total = $item['price'] * $item['quantity'];
                                        $subtotal += $item_total;

                                        // Get review for this item
                                        $review_query = "SELECT * FROM reviews WHERE order_id = '$order_id' AND menu_id = '{$item['menu_id']}' AND user_id = '$user_id'";
                                        $review_result = mysqli_query($link, $review_query);
                                        $review = mysqli_fetch_assoc($review_result);
                                    ?>
                                    <tr>
                                        <td><?= htmlspecialchars($item['menu_name']) ?></td>
                                        <td class="text-center"><?= $item['quantity'] ?></td>
                                        <td class="text-end">₱<?= number_format($item['price'], 2) ?></td>
                                        <td class="text-end">₱<?= number_format($item_total, 2) ?></td>
                                        <td class="text-center">
                                            <?php if ($order['order_status'] == 'completed'): ?>
                                                <?php if ($review): ?>
                                                    <div class="review-section">
                                                        <div class="review-stars">
                                                            <?php
                                                            for($i = 1; $i <= 5; $i++) {
                                                                if($i <= $review['rating']) {
                                                                    echo '<i class="fas fa-star text-warning"></i>';
                                                                } else {
                                                                    echo '<i class="far fa-star text-warning"></i>';
                                                                }
                                                            }
                                                            ?>
                                                        </div>
                                                        <button class="btn btn-sm btn-link edit-review-btn"
                                                                data-toggle="modal"
                                                                data-target="#reviewModal"
                                                                data-menu-id="<?= $item['menu_id'] ?>"
                                                                data-menu-name="<?= htmlspecialchars($item['menu_name']) ?>"
                                                                data-rating="<?= $review['rating'] ?>"
                                                                data-review="<?= htmlspecialchars($review['review_text']) ?>">
                                                            <i class="fas fa-edit"></i> Edit Review
                                                        </button>
                                                    </div>
                                                <?php else: ?>
                                                    <button class="btn btn-primary btn-sm add-review-btn"
                                                            data-toggle="modal"
                                                            data-target="#reviewModal"
                                                            data-menu-id="<?= $item['menu_id'] ?>"
                                                            data-menu-name="<?= htmlspecialchars($item['menu_name']) ?>">
                                                        <i class="fas fa-star"></i> Add Review
                                                    </button>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <small class="text-muted">
                                                    <i class="fas fa-clock"></i> Available after order completion
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="3" class="text-end"><strong>Subtotal:</strong></td>
                                        <td class="text-end">₱<?= number_format($subtotal, 2) ?></td>
                                    </tr>
                                    <tr>
                                        <td colspan="3" class="text-end"><strong>Shipping Fee:</strong></td>
                                        <td class="text-end">₱50.00</td>
                                    </tr>
                                    <tr>
                                        <td colspan="3" class="text-end"><strong>Total:</strong></td>
                                        <td class="text-end"><strong>₱<?= number_format($subtotal + 50.00, 2) ?></strong></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <div class="mt-4 text-center">
                            <div class="d-flex flex-wrap justify-content-center gap-2">
                                <a href="orders.php" class="theme-btn btn-style-two me-2 mb-2">Back to Orders</a>
                                <?php if ($order['order_status'] != 'cancelled' && $order['order_status'] != 'completed'): ?>
                                    <?php if ($order['payment_method'] == 'paypal' && $order['payment_status'] == 'pending'): ?>
                                    <a href="paypal_checkout.php?order_id=<?= $order_id ?>" class="theme-btn btn-style-one me-2 mb-2">Complete Payment</a>
                                    <?php endif; ?>
                                    <?php if ($order['payment_method'] == 'cash_on_delivery' && $order['payment_status'] == 'pending'): ?>
                                    <a href="order_details.php?order_id=<?= $order_id ?>&action=receive" class="theme-btn btn-style-one me-2 mb-2" onclick="return confirm('Did you receive this order? This will mark the payment as completed.')">
                                        Confirm Order Received
                                    </a>
                                    <?php endif; ?>
                                    <?php if ($order['order_status'] != 'completed' && $order['payment_status'] == 'paid'): ?>
                                    <a href="order_details.php?order_id=<?= $order_id ?>&action=receive" class="theme-btn btn-style-one me-2 mb-2" onclick="return confirm('Did you receive this order? This will mark the order as completed.')">
                                        Confirm Order Received
                                    </a>
                                    <?php endif; ?>
                                    <a href="order_details.php?order_id=<?= $order_id ?>&action=cancel" class="theme-btn btn-style-three mb-2" onclick="return confirm('Are you sure you want to cancel this order? This action cannot be undone.')">
                                        Cancel Order
                                    </a>
                                <?php endif; ?>
                                    <!-- Submit Report button moved here -->
                                    <button type="button" class="theme-btn btn-style-three me-2 mb-2" data-bs-toggle="modal" data-bs-target="#reportModal">
                                        Submit Report
                                    </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- Report Not Received Modal -->
<div class="modal fade" id="reportModal" tabindex="-1" aria-labelledby="reportModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="reportModalLabel">Submit Report</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="reportForm">
        <div class="modal-body">
          <div class="mb-3">
            <label for="report_reason" class="form-label">Reason/Message</label>
            <textarea class="form-control" id="report_reason" name="report_reason" rows="3" required></textarea>
          </div>
          <input type="hidden" name="order_id" value="<?= $order_id ?>">
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-danger">Submit Report</button>
        </div>
      </form>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('reportForm').addEventListener('submit', function(e) {
    e.preventDefault();
    var form = this;
    var formData = new FormData(form);
    fetch('report_order_issue.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Report submitted successfully!');
            window.location.href = window.location.pathname + window.location.search;
            var modal = bootstrap.Modal.getInstance(document.getElementById('reportModal'));
            modal.hide();
            form.reset();
        } else {
            alert('Error: ' + data.message);
        }
    })
});
</script>
<style>
.order-details-section { background-color: #f8f9fa; }
.theme-btn.btn-style-one { background-color: #333; color: #fff; font-weight: 600; letter-spacing: 1px; border: none; min-width: 220px; min-height: 48px; }
.theme-btn.btn-style-one:hover { background-color: #e91e63; }
.theme-btn.btn-style-two { background-color: #fff; color: #333; font-weight: 600; letter-spacing: 1px; border: 1px solid #ddd; min-width: 220px; min-height: 48px; }
.theme-btn.btn-style-two:hover { background-color: #f8f9fa; border-color: #e91e63; color: #e91e63; }
.theme-btn.btn-style-three { background-color: #fff; color: #dc3545; font-weight: 600; letter-spacing: 1px; border: 1px solid #dc3545; min-width: 220px; min-height: 48px; }
.theme-btn.btn-style-three:hover { background-color: #dc3545; color: #fff; }
.d-flex.gap-2 > * { margin-right: 12px; }
.d-flex.gap-2 > *:last-child { margin-right: 0; }
</style>
<?php include 'footer.php'; ?>

<!-- Review Modal -->
<div class="modal fade" id="reviewModal" tabindex="-1" role="dialog" aria-labelledby="reviewModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="reviewModalLabel">Write a Review</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="add_review.php" method="post">
                <div class="modal-body">
                    <input type="hidden" name="menu_id" id="menu_id">
                    <input type="hidden" name="order_id" value="<?= $order_id ?>">

                    <div class="form-group mb-3">
                        <label>Food Item</label>
                        <p id="menu_name" class="fw-bold mb-0"></p>
                    </div>

                    <div class="form-group mb-3">
                        <label>Rating</label>
                        <div class="rating">
                            <input type="radio" name="rating" value="5" id="5" required><label for="5">☆</label>
                            <input type="radio" name="rating" value="4" id="4"><label for="4">☆</label>
                            <input type="radio" name="rating" value="3" id="3"><label for="3">☆</label>
                            <input type="radio" name="rating" value="2" id="2"><label for="2">☆</label>
                            <input type="radio" name="rating" value="1" id="1"><label for="1">☆</label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="review_text">Review</label>
                        <textarea class="form-control" name="review_text" id="review_text" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Submit Review</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Make sure jQuery is loaded first -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Then load Bootstrap JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
$(document).ready(function() {
    // Handle Add/Edit Review button clicks
    $('#reviewModal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var menuId = button.data('menu-id');
        var menuName = button.data('menu-name');
        var rating = button.data('rating');
        var review = button.data('review');

        var modal = $(this);
        modal.find('#menu_id').val(menuId);
        modal.find('#menu_name').text(menuName);

        if(rating) {
            modal.find('input[name=rating][value=' + rating + ']').prop('checked', true);
            modal.find('#review_text').val(review);
            modal.find('.modal-title').text('Edit Review');
        } else {
            modal.find('input[name=rating]').prop('checked', false);
            modal.find('#review_text').val('');
            modal.find('.modal-title').text('Write a Review');
        }
    });

    // Clear form when modal is closed
    $('#reviewModal').on('hidden.bs.modal', function () {
        var modal = $(this);
        modal.find('input[name=rating]').prop('checked', false);
        modal.find('#review_text').val('');
    });
});
</script>

<style>
.order-details-section { background-color: #f8f9fa; }
.theme-btn.btn-style-one { background-color: #333; color: #fff; font-weight: 600; letter-spacing: 1px; border: none; }
.theme-btn.btn-style-one:hover { background-color: #e91e63; }
.theme-btn.btn-style-two { background-color: #fff; color: #333; font-weight: 600; letter-spacing: 1px; border: 1px solid #ddd; }
.theme-btn.btn-style-two:hover { background-color: #f8f9fa; border-color: #e91e63; color: #e91e63; }
.theme-btn.btn-style-three { background-color: #fff; color: #dc3545; font-weight: 600; letter-spacing: 1px; border: 1px solid #dc3545; margin-left: 10px; }
.theme-btn.btn-style-three:hover { background-color: #dc3545; color: #fff; }
.rating {
    display: flex;
    flex-direction: row-reverse;
    justify-content: flex-end;
}

.rating:not(:checked) > input {
    position: absolute;
    clip: rect(0,0,0,0);
}

.rating:not(:checked) > label {
    float: right;
    width: 1em;
    padding: 0 .1em;
    overflow: hidden;
    white-space: nowrap;
    cursor: pointer;
    font-size: 200%;
    line-height: 1.2;
    color: #ddd;
}

.rating:not(:checked) > label:before {
    content: '★';
}

.rating > input:checked ~ label {
    color: #f70;
}

.rating:not(:checked) > label:hover,
.rating:not(:checked) > label:hover ~ label {
    color: gold;
}

.rating > input:checked + label:hover,
.rating > input:checked + label:hover ~ label,
.rating > input:checked ~ label:hover,
.rating > input:checked ~ label:hover ~ label,
.rating > label:hover ~ input:checked ~ label {
    color: #ea0;
}

.review-section {
    text-align: center;
}

.review-stars {
    margin-bottom: 5px;
}

.edit-review-btn {
    color: #007bff;
    text-decoration: none;
    padding: 0;
}

.edit-review-btn:hover {
    text-decoration: underline;
}
</style>
