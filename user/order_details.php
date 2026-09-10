<?php
session_start();
include '../admin/connections.php';
require_once __DIR__ . '/../includes/online_orders_helper.php';
online_orders_ensure_schema($link);

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['order_id']) ? mysqli_real_escape_string($link, $_GET['order_id']) : '';

// Confirm receipt (only after cashier marks order ready — see online_orders_helper)
if (isset($_GET['action']) && $_GET['action'] == 'receive' && $order_id) {

    $orderCheck = mysqli_fetch_assoc(mysqli_query(
        $link,
        "SELECT * FROM orders WHERE id='$order_id' AND user_id='$user_id'"
    ));

    if (!$orderCheck) {
        $error_message = 'Order not found.';
    } elseif (!online_order_user_can_confirm_received($orderCheck)) {
        $error_message = 'You can confirm receipt only after the store has completed your order.';
    } else {
        $base_sql = online_order_confirm_received_sql($orderCheck);
        $updateQuery = $base_sql . "'$order_id' AND user_id='$user_id'";

        if (mysqli_query($link, $updateQuery)) {
            $success_message = 'Order received! Thank you for confirming.';
        } else {
            $error_message = 'Error updating order status: ' . mysqli_error($link);
        }
    }
}

if (!$order_id) {
    header("Location: orders.php");
    exit();
}

$order = mysqli_fetch_assoc(mysqli_query(
    $link,
    "SELECT * 
     FROM orders 
     WHERE id='$order_id' AND user_id='$user_id'"
));

if (!$order) {
    header("Location: orders.php");
    exit();
}

$user = mysqli_fetch_assoc(mysqli_query(
    $link,
    "SELECT * 
     FROM users 
     WHERE id='$user_id'"
));

$items = [];

$res = mysqli_query(
    $link,
    "SELECT oi.*, f.menu_name 
     FROM order_items oi
     JOIN menu f ON oi.menu_id=f.id
     WHERE oi.order_id='$order_id'"
);

while ($row = mysqli_fetch_assoc($res)) {
    $items[] = $row;
}

include 'header.php';
?>

<!-- Page Title -->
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

<!-- Order Details -->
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

                <div class="card order-card border-0">

                    <div class="card-body p-4 p-md-5">

                        <!-- Header -->
                        <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">

                            <h3 class="order-title mb-3 mb-md-0">
                                Order #<?= htmlspecialchars($order['order_number']) ?>
                            </h3>

                            <span class="status-badge <?php echo online_order_status_badge_class($order); ?>">
                                <?php echo htmlspecialchars(online_order_status_label($order)); ?>
                            </span>

                        </div>

                        <!-- Information -->
                        <div class="row mb-5">

                            <div class="col-md-6 mb-4">

                                <h5 class="section-heading">
                                    Order Information
                                </h5>

                                <ul class="list-unstyled info-list">

                                    <li>
                                        <strong>Order Date:</strong>
                                        <?= date('F d, Y h:i A', strtotime($order['created_at'])) ?>
                                    </li>

                                    <li>
                                        <strong>Payment Method:</strong>

                                        <?= ($order['payment_method'] == 'cash_on_delivery')
                                            ? 'Cash On Delivery'
                                            : 'PayPal'
                                        ?>
                                    </li>

                                    <li>
                                        <strong>Payment Status:</strong>

                                        <span class="status-badge <?php echo online_order_payment_badge_class($order); ?> small-badge">
                                            <?php echo htmlspecialchars(online_order_payment_label($order)); ?>
                                        </span>

                                    </li>

                                    <li>
                                        <strong>Transaction ID:</strong>
                                        <?= $order['transaction_id'] ?? 'N/A' ?>
                                    </li>

                                </ul>

                            </div>

                            <div class="col-md-6">

                                <h5 class="section-heading">
                                    Shipping Information
                                </h5>

                                <ul class="list-unstyled info-list">

                                    <li>
                                        <strong>Name:</strong>
                                        <?= htmlspecialchars($order['shipping_name']) ?>
                                    </li>

                                    <li>
                                        <strong>Email:</strong>
                                        <?= htmlspecialchars($order['shipping_email']) ?>
                                    </li>

                                    <li>
                                        <strong>Phone:</strong>
                                        <?= htmlspecialchars($order['shipping_phone']) ?>
                                    </li>

                                    <li>
                                        <strong>Address:</strong>

                                        <?= htmlspecialchars($order['shipping_address']) ?>,
                                        <?= htmlspecialchars($order['shipping_city']) ?>,
                                        <?= htmlspecialchars($order['shipping_state']) ?>
                                        <?= htmlspecialchars($order['shipping_zip_code']) ?>,
                                        <?= htmlspecialchars($order['shipping_country']) ?>

                                    </li>

                                </ul>

                            </div>

                        </div>

                        <!-- Items -->
                        <h5 class="section-heading mb-3">
                            Order Items
                        </h5>

                        <div class="table-responsive">

                            <table class="table table-bordered order-table">

                                <thead>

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

                                        $review_query = "
                                            SELECT * 
                                            FROM reviews 
                                            WHERE order_id='$order_id'
                                            AND menu_id='{$item['menu_id']}'
                                            AND user_id='$user_id'
                                        ";

                                        $review_result = mysqli_query($link, $review_query);

                                        $review = mysqli_fetch_assoc($review_result);
                                    ?>

                                    <tr>

                                        <td>
                                            <?= htmlspecialchars($item['menu_name']) ?>
                                        </td>

                                        <td class="text-center">
                                            <?= $item['quantity'] ?>
                                        </td>

                                        <td class="text-end">
                                            ₱<?= number_format($item['price'], 2) ?>
                                        </td>

                                        <td class="text-end">
                                            ₱<?= number_format($item_total, 2) ?>
                                        </td>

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

                                                        <button
                                                            class="action-btn small-action-btn secondary-btn edit-review-btn"
                                                            data-toggle="modal"
                                                            data-target="#reviewModal"
                                                            data-menu-id="<?= $item['menu_id'] ?>"
                                                            data-menu-name="<?= htmlspecialchars($item['menu_name']) ?>"
                                                            data-rating="<?= $review['rating'] ?>"
                                                            data-review="<?= htmlspecialchars($review['review_text']) ?>"
                                                        >
                                                            <i class="fas fa-edit"></i>
                                                            Edit Review
                                                        </button>

                                                    </div>

                                                <?php else: ?>

                                                    <button
                                                        class="action-btn small-action-btn primary-btn add-review-btn"
                                                        data-toggle="modal"
                                                        data-target="#reviewModal"
                                                        data-menu-id="<?= $item['menu_id'] ?>"
                                                        data-menu-name="<?= htmlspecialchars($item['menu_name']) ?>"
                                                    >
                                                        <i class="fas fa-star"></i>
                                                        Add Review
                                                    </button>

                                                <?php endif; ?>

                                            <?php else: ?>

                                                <small class="text-muted">
                                                    <i class="fas fa-clock"></i>
                                                    Available after completion
                                                </small>

                                            <?php endif; ?>

                                        </td>

                                    </tr>

                                    <?php endforeach ?>

                                </tbody>

                                <tfoot>

                                    <tr>
                                        <td colspan="3" class="text-end">
                                            <strong>Subtotal:</strong>
                                        </td>

                                        <td class="text-end">
                                            ₱<?= number_format($subtotal, 2) ?>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td colspan="3" class="text-end">
                                            <strong>Shipping Fee:</strong>
                                        </td>

                                        <td class="text-end">
                                            ₱50.00
                                        </td>
                                    </tr>

                                    <tr>
                                        <td colspan="3" class="text-end">
                                            <strong>Total:</strong>
                                        </td>

                                        <td class="text-end total-price">
                                            ₱<?= number_format($subtotal + 50.00, 2) ?>
                                        </td>
                                    </tr>

                                </tfoot>

                            </table>

                        </div>

                        <!-- Buttons: Back | Confirm (center) | Submit Report -->
                        <div class="text-center mt-5 order-actions-wrap">

                            <div class="order-action-row action-buttons">

                                <a href="orders.php" class="action-btn secondary-btn order-action-back">
                                    <i class="fas fa-arrow-left" style="margin-right:8px;"></i>
                                    Back to Orders
                                </a>

                                <div class="order-action-center">
                                    <?php if (online_order_user_can_confirm_received($order)): ?>
                                    <a
                                        href="order_details.php?order_id=<?= (int) $order_id ?>&action=receive"
                                        class="action-btn primary-btn"
                                        data-confirm="Did you receive this order?"
                                    >
                                        <i class="fas fa-check-circle" style="margin-right:8px;"></i>
                                        Confirm Order Received
                                    </a>
                                    <?php elseif (!online_order_is_customer_complete($order) && ($order['order_status'] ?? '') !== 'cancelled'): ?>
                                    <button
                                        type="button"
                                        class="action-btn primary-btn"
                                        disabled
                                        title="Available after the store completes your order"
                                    >
                                        <i class="fas fa-check-circle" style="margin-right:8px;"></i>
                                        Confirm Order Received
                                    </button>
                                    <?php endif; ?>
                                </div>

                                <?php if (($order['order_status'] ?? '') !== 'cancelled'): ?>
                                <button
                                    type="button"
                                    class="action-btn danger-btn order-action-report"
                                    data-bs-toggle="modal"
                                    data-bs-target="#reportModal"
                                >
                                    <i class="fas fa-flag" style="margin-right:8px;"></i>
                                    Submit Report
                                </button>
                                <?php endif; ?>

                            </div>

                            <?php if (($order['order_status'] ?? '') === 'pending' && !online_order_is_customer_complete($order)): ?>
                            <p class="text-muted small mt-3 mb-0">
                                Waiting for the store to complete your order. You will be notified when you can confirm receipt.
                            </p>
                            <?php endif; ?>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

</section>

<!-- Report Modal -->
<div class="modal fade" id="reportModal" tabindex="-1">

    <div class="modal-dialog">

        <div class="modal-content">

            <div class="modal-header">

                <h5 class="modal-title">
                    Submit Report
                </h5>

                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>

            </div>

            <form id="reportForm">

                <div class="modal-body">

                    <div class="mb-3">

                        <label class="form-label">
                            Reason / Message
                        </label>

                        <textarea
                            class="form-control"
                            id="report_reason"
                            name="report_reason"
                            rows="3"
                            required
                        ></textarea>

                    </div>

                    <input type="hidden" name="order_id" value="<?= $order_id ?>">

                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Close
                    </button>

                    <button type="submit" class="btn btn-danger">
                        Submit Report
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<?php include 'footer.php'; ?>

<!-- Review Modal -->
<div class="modal fade" id="reviewModal" tabindex="-1" role="dialog">

    <div class="modal-dialog" role="document">

        <div class="modal-content">

            <div class="modal-header">

                <h5 class="modal-title">
                    Write a Review
                </h5>

                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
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

                            <input type="radio" name="rating" value="5" id="5" required>
                            <label for="5">☆</label>

                            <input type="radio" name="rating" value="4" id="4">
                            <label for="4">☆</label>

                            <input type="radio" name="rating" value="3" id="3">
                            <label for="3">☆</label>

                            <input type="radio" name="rating" value="2" id="2">
                            <label for="2">☆</label>

                            <input type="radio" name="rating" value="1" id="1">
                            <label for="1">☆</label>

                        </div>

                    </div>

                    <div class="form-group">

                        <label for="review_text">
                            Review
                        </label>

                        <textarea
                            class="form-control"
                            name="review_text"
                            id="review_text"
                            rows="3"
                            required
                        ></textarea>

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        Close
                    </button>

                    <button type="submit" class="btn btn-primary">
                        Submit Review
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>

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

            AppDialog.alert('Report submitted successfully!', {

                type: 'success',

                onClose: function() {
                    window.location.href = window.location.pathname + window.location.search;
                }

            });

            var modal = bootstrap.Modal.getInstance(document.getElementById('reportModal'));

            modal.hide();

            form.reset();

        } else {

            AppDialog.alert('Error: ' + data.message, {
                type: 'error'
            });

        }

    });

});

$(document).ready(function() {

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

    $('#reviewModal').on('hidden.bs.modal', function () {

        var modal = $(this);

        modal.find('input[name=rating]').prop('checked', false);

        modal.find('#review_text').val('');

    });

});
</script>

<style>

:root{
    --coffee-brown:#C68642;
    --coffee-brown-dark:#a86f35;
    --coffee-title:#5c4033;
    --coffee-shadow:rgba(198,134,66,0.35);
    --coffee-shadow-hover:rgba(168,111,53,0.45);
}

/* SECTION */
.order-details-section{
    background:#f8f9fa;
}

/* CARD */
.order-card{
    border-radius:14px;
    overflow:hidden;
    box-shadow:
        0 10px 25px rgba(0,0,0,0.08),
        0 4px 10px rgba(0,0,0,0.04);
}

/* TITLES */
.order-title,
.section-heading{
    color:var(--coffee-title);
    font-weight:700;
}

/* INFO */
.info-list li{
    margin-bottom:10px;
    font-size:15px;
}

/* TABLE */
.order-table thead{
    background:#f8f8f8;
}

.order-table th,
.order-table td{
    vertical-align:middle;
    padding:16px;
}

.total-price{
    font-size:20px;
    font-weight:700;
    color:var(--coffee-title);
}

/* BADGES */
.status-badge{
    display:inline-block;
    padding:8px 16px;
    border-radius:30px;
    font-weight:600;
    font-size:14px;
}

.small-badge{
    padding:4px 10px;
    font-size:12px;
}

.success-badge{
    background:#28a745;
    color:#fff;
}

.warning-badge{
    background:#ffc107;
    color:#222;
}

.danger-badge{
    background:#dc3545;
    color:#fff;
}

/* BUTTONS */
.order-actions-wrap{
    width:100%;
}

.order-action-row{
    display:flex;
    flex-wrap:wrap;
    justify-content:center;
    align-items:center;
    gap:18px;
    width:100%;
    max-width:900px;
    margin:0 auto;
}

.order-action-center{
    flex:0 1 auto;
    display:flex;
    justify-content:center;
}

@media (min-width:768px){
    .order-action-row{
        display:grid;
        grid-template-columns:1fr auto 1fr;
        align-items:center;
        gap:20px;
    }
    .order-action-back{
        justify-self:start;
    }
    .order-action-center{
        justify-self:center;
    }
    .order-action-report{
        justify-self:end;
    }
}

.action-buttons{
    gap:18px;
}

.action-btn.primary-btn:disabled,
.action-btn.primary-btn[disabled]{
    opacity:0.55;
    cursor:not-allowed;
    transform:none;
    box-shadow:none;
}

.action-btn{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-width:240px;
    min-height:52px;
    padding:12px 28px;
    border-radius:8px;
    font-weight:700;
    letter-spacing:0.5px;
    text-transform:uppercase;
    text-decoration:none!important;
    transition:all .35s ease;
    box-shadow:0 6px 14px rgba(0,0,0,0.08);
}

/* PRIMARY */
.primary-btn{
    background:var(--coffee-brown);
    color:#fff!important;
    border:2px solid var(--coffee-brown);
}

.primary-btn:hover{
    background:#fff;
    color:var(--coffee-brown)!important;
    border-color:var(--coffee-brown);
    transform:translateY(-3px);
    box-shadow:0 10px 22px var(--coffee-shadow-hover);
}

/* SECONDARY */
.secondary-btn{
    background:#fff;
    color:var(--coffee-brown)!important;
    border:2px solid var(--coffee-brown);
}

.secondary-btn:hover{
    background:var(--coffee-brown);
    color:#fff!important;
    transform:translateY(-3px);
    box-shadow:0 10px 22px var(--coffee-shadow-hover);
}

/* DANGER */
.danger-btn{
    background:#fff;
    color:#dc3545!important;
    border:2px solid #dc3545;
}

.danger-btn:hover{
    background:#dc3545;
    color:#fff!important;
    transform:translateY(-3px);
}

/* SMALL BUTTON */
.small-action-btn{
    min-width:auto;
    min-height:auto;
    padding:8px 18px;
    font-size:13px;
    border-radius:6px;
}

/* REVIEW */
.review-section{
    text-align:center;
}

.review-stars{
    margin-bottom:8px;
}

.edit-review-btn{
    cursor:pointer;
}

/* STAR RATING */
.rating{
    display:flex;
    flex-direction:row-reverse;
    justify-content:flex-end;
}

.rating:not(:checked) > input{
    position:absolute;
    clip:rect(0,0,0,0);
}

.rating:not(:checked) > label{
    width:1em;
    overflow:hidden;
    white-space:nowrap;
    cursor:pointer;
    font-size:200%;
    color:#ddd;
}

.rating:not(:checked) > label:before{
    content:'★';
}

.rating > input:checked ~ label{
    color:#f70;
}

.rating:not(:checked) > label:hover,
.rating:not(:checked) > label:hover ~ label{
    color:gold;
}

.rating > input:checked + label:hover,
.rating > input:checked + label:hover ~ label,
.rating > input:checked ~ label:hover,
.rating > input:checked ~ label:hover ~ label,
.rating > label:hover ~ input:checked ~ label{
    color:#ea0;
}

/* RESPONSIVE */
@media(max-width:768px){

    .action-btn{
        width:100%;
    }

    .order-title{
        font-size:24px;
    }

}

</style>