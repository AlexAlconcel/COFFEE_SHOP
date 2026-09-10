<?php
session_start();
include "../admin/connections.php";
require_once __DIR__ . '/../includes/pos_orders_helper.php';
pos_orders_ensure_schema($link);

// Check if cashier is logged in
if (!isset($_SESSION["cashier_id"])) {
    header("Location: index.php");
    exit();
}

$cashier_id = $_SESSION["cashier_id"];
$cashier_username = $_SESSION["cashier_username"];

// Get order ID from URL
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if ($order_id === 0) {
    header("Location: pos.php");
    exit();
}

// Get order details
$order_query = "SELECT * FROM pos_orders WHERE id = $order_id AND cashier_id = $cashier_id";
$order_result = mysqli_query($link, $order_query);
$order = mysqli_fetch_assoc($order_result);

if (!$order) {
    header("Location: pos.php");
    exit();
}

// Get order items
$items_query = "SELECT poi.*, m.menu_name, m.menu_image 
                FROM pos_order_items poi
                JOIN menu m ON poi.menu_id = m.id
                WHERE poi.pos_order_id = $order_id";
$items_result = mysqli_query($link, $items_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Driftwood Coffee POS - Point of Sale</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <style>
        body {
            background: linear-gradient(135deg, #2c3e50 0%, #4ca1af 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px;
        }
        
        .receipt-container {
            background: white;
            max-width: 400px;
            margin: 0 auto;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            padding: 30px;
        }
        
        .receipt-header {
            text-align: center;
            border-bottom: 2px solid #4ca1af;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }
        
        .receipt-header h2 {
            color: #4ca1af;
            margin: 0;
            font-size: 24px;
        }
        
        .receipt-header p {
            margin: 5px 0;
            color: #666;
        }
        
        .receipt-body {
            margin-bottom: 20px;
        }
        
        .receipt-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px dashed #ddd;
        }
        
        .receipt-item-name {
            flex: 1;
            font-weight: 500;
        }
        
        .receipt-item-details {
            text-align: right;
            color: #666;
            font-size: 14px;
        }
        
        .receipt-summary {
            border-top: 2px solid #4ca1af;
            padding-top: 20px;
            margin-top: 20px;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 16px;
        }
        
        .summary-row.total {
            font-weight: bold;
            font-size: 18px;
            color: #4ca1af;
        }
        
        .receipt-footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            color: #666;
            font-size: 14px;
        }
        
        .print-btn {
            background: linear-gradient(135deg, #4ca1af 0%, #2c3e50 100%);
            color: white;
            border: none;
            border-radius: 25px;
            padding: 15px 30px;
            font-weight: bold;
            cursor: pointer;
            margin: 20px auto;
            display: block;
            transition: all 0.3s ease;
        }
        
        .print-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(76, 161, 175, 0.3);
        }
        
        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .receipt-container {
                box-shadow: none;
                border-radius: 0;
                max-width: 100%;
            }
            
            .print-btn {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="receipt-container">
        <!-- Receipt Header -->
        <div class="receipt-header">
            <h2>
                <i class="fas fa-coffee"></i> Driftwood Coffee
            </h2>
            <p>Point of Sale Receipt</p>
            <p><strong>Order #:</strong> <?php echo htmlspecialchars($order['order_number']); ?></p>
            <p><strong>Date:</strong> <?php echo date('M d, Y h:i A', strtotime($order['created_at'])); ?></p>
            <p><strong>Cashier:</strong> <?php echo htmlspecialchars($order['cashier_username']); ?></p>
        </div>

        <!-- Receipt Items -->
        <div class="receipt-body">
            <?php while ($item = mysqli_fetch_assoc($items_result)): ?>
                <div class="receipt-item">
                    <div class="receipt-item-name">
                        <?php echo htmlspecialchars($item['menu_name']); ?>
                        <div class="receipt-item-details">
                            Qty: <?php echo $item['quantity']; ?> × ₱<?php echo number_format($item['price'], 2); ?>
                        </div>
                    </div>
                    <div class="receipt-item-details">
                        ₱<?php echo number_format($item['price'] * $item['quantity'], 2); ?>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>

        <!-- Receipt Summary -->
        <div class="receipt-summary">
            <div class="summary-row">
                <span>Subtotal:</span>
                <span>₱<?php echo number_format($order['subtotal'], 2); ?></span>
            </div>
            <div class="summary-row">
                <span>Tax (10%):</span>
                <span>₱<?php echo number_format($order['tax'], 2); ?></span>
            </div>
            <div class="summary-row">
                <span>Service Charge (5%):</span>
                <span>₱<?php echo number_format($order['service_charge'], 2); ?></span>
            </div>
            <div class="summary-row total">
                <span>Total:</span>
                <span>₱<?php echo number_format($order['total_amount'], 2); ?></span>
            </div>
            <?php if (!empty($order['cash_paid'])): ?>
            <div class="summary-row">
                <span>Cash Paid:</span>
                <span>₱<?php echo number_format($order['cash_paid'], 2); ?></span>
            </div>
            <div class="summary-row total">
                <span>Change:</span>
                <span>₱<?php echo number_format($order['change_amount'], 2); ?></span>
            </div>
            <?php endif; ?>
        </div>

        <!-- Receipt Footer -->
        <div class="receipt-footer">
            <p><strong>Payment Method:</strong> Cash</p>
            <p><strong>Order Status:</strong> <?php echo ucfirst($order['order_status']); ?></p>
            <p>Thank you for your purchase!</p>
            <p>Please come again!</p>
        </div>

        <!-- Print Button -->
        <button class="print-btn" onclick="window.print()">
            <i class="fas fa-print"></i> Print Receipt
        </button>
    </div>

    <script>
        // Auto print after 2 seconds
        setTimeout(function() {
            window.print();
        }, 2000);
        
        // Close window after printing
        window.onafterprint = function() {
            setTimeout(function() {
                window.close();
            }, 1000);
        };
    </script>
</body>
</html>
