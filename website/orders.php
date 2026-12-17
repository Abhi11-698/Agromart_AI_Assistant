<?php
session_start();
require_once 'config/database.php';

if (!isLoggedIn()) {
    header("Location: agrologin.php");
    exit();
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Handle order cancellation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cancel_order'])) {
    $order_id = (int)$_POST['order_id'];
    
    // Check if order belongs to user and is cancellable
    $check_sql = "SELECT status FROM orders WHERE id = ? AND user_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ii", $order_id, $user_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows > 0) {
        $order = $result->fetch_assoc();
        if ($order['status'] == 'pending') {
            $cancel_sql = "UPDATE orders SET status = 'cancelled' WHERE id = ? AND user_id = ?";
            $cancel_stmt = $conn->prepare($cancel_sql);
            $cancel_stmt->bind_param("ii", $order_id, $user_id);
            if ($cancel_stmt->execute()) {
                $success_message = "Order #$order_id has been cancelled successfully.";
            } else {
                $error_message = "Failed to cancel order.";
            }
        } else {
            $error_message = "Order cannot be cancelled as it's already " . $order['status'] . ".";
        }
    } else {
        $error_message = "Order not found.";
    }
}

// Get user orders with detailed information
$orders_sql = "SELECT o.id, o.total_amount, o.status, o.order_date, o.shipping_address, o.phone,
                      COUNT(oi.id) as item_count,
                      GROUP_CONCAT(CONCAT(p.name, ' (', oi.quantity, ')') SEPARATOR ', ') as items
               FROM orders o
               LEFT JOIN order_items oi ON o.id = oi.order_id
               LEFT JOIN products p ON oi.product_id = p.id
               WHERE o.user_id = ?
               GROUP BY o.id
               ORDER BY o.order_date DESC";

$orders_stmt = $conn->prepare($orders_sql);
$orders_stmt->bind_param("i", $user_id);
$orders_stmt->execute();
$orders_result = $orders_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - AgroMart</title>
    <link rel="stylesheet" href="allstyle.css">
    <style>
        .orders-container {
            max-width: 1000px;
            margin: 20px auto;
            padding: 20px;
        }
        .order-card {
            background: white;
            margin: 20px 0;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            border-left: 4px solid #28a745;
        }
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        .order-info h3 {
            margin: 0 0 8px 0;
            color: #333;
            font-size: 1.3rem;
        }
        .order-date {
            color: #666;
            font-size: 14px;
            margin: 0;
        }
        .order-status {
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 10px;
        }
        .status-pending { 
            background-color: #fff3cd; 
            color: #856404; 
        }
        .status-processing { 
            background-color: #cce5ff; 
            color: #004085; 
        }
        .status-shipped { 
            background-color: #d4edda; 
            color: #155724; 
        }
        .status-delivered { 
            background-color: #d1ecf1; 
            color: #0c5460; 
        }
        .status-cancelled { 
            background-color: #f8d7da; 
            color: #721c24; 
        }
        .order-amount {
            font-size: 20px;
            font-weight: bold;
            color: #28a745;
            margin: 0;
        }
        .order-details {
            margin: 20px 0;
        }
        .order-details p {
            margin: 10px 0;
            line-height: 1.6;
        }
        .order-items {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
        }
        .order-actions {
            margin-top: 20px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        .btn-danger {
            background-color: #dc3545;
            color: white;
        }
        .btn-danger:hover {
            background-color: #c82333;
        }
        .btn-info {
            background-color: #17a2b8;
            color: white;
        }
        .btn-info:hover {
            background-color: #138496;
        }
        .no-orders {
            text-align: center;
            padding: 80px 20px;
            background: white;
            border-radius: 10px;
        }
        .no-orders h2 {
            color: #666;
            margin-bottom: 20px;
        }
        .order-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            text-align: center;
        }
        .stat-number {
            font-size: 28px;
            font-weight: bold;
            color: #28a745;
            margin-bottom: 8px;
        }
        .stat-label {
            color: #666;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
    </style>
</head>
<body>

<header>
    <h1>My Orders</h1>
    <p>Track your order history and status</p>
</header>

<nav class="navigation">
    <a href="index.php">🏠 Home</a>
    <a href="products.php">🛍️ Products</a>
    <a href="cart.php">🛒 Cart</a>
    <a href="orders.php" style="color: #28a745;">📦 Orders</a>
    <a href="profile.php">👤 Profile</a>
    <a href="logout.php">🚪 Logout</a>
</nav>

<div class="orders-container">
    <!-- Messages -->
    <?php if (isset($success_message)): ?>
        <div class="success-message"><?php echo $success_message; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
        <div class="error-message"><?php echo $error_message; ?></div>
    <?php endif; ?>

    <?php if ($orders_result->num_rows == 0): ?>
        <div class="no-orders">
            <h2>📦 No orders found</h2>
            <p>You haven't placed any orders yet.</p>
            <a href="products.php" class="btn btn-info">Start Shopping</a>
        </div>
    <?php else: ?>
        <!-- Order Statistics -->
        <?php
        // Calculate statistics
        $total_orders = 0;
        $total_spent = 0;
        $pending_orders = 0;
        $delivered_orders = 0;
        
        $orders_result->data_seek(0); // Reset pointer
        while ($order = $orders_result->fetch_assoc()) {
            $total_orders++;
            $total_spent += $order['total_amount'];
            if ($order['status'] == 'pending') $pending_orders++;
            if ($order['status'] == 'delivered') $delivered_orders++;
        }
        $orders_result->data_seek(0); // Reset pointer again
        ?>
        
        <div class="order-stats">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_orders; ?></div>
                <div class="stat-label">Total Orders</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">₹<?php echo number_format($total_spent, 2); ?></div>
                <div class="stat-label">Total Spent</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $pending_orders; ?></div>
                <div class="stat-label">Pending Orders</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $delivered_orders; ?></div>
                <div class="stat-label">Delivered Orders</div>
            </div>
        </div>

        <!-- Orders List -->
        <?php while ($order = $orders_result->fetch_assoc()): ?>
            <div class="order-card">
                <div class="order-header">
                    <div class="order-info">
                        <h3>Order #<?php echo $order['id']; ?></h3>
                        <p class="order-date">
                            📅 Placed on <?php echo date('F j, Y \a\t g:i A', strtotime($order['order_date'])); ?>
                        </p>
                    </div>
                    <div style="text-align: right;">
                        <div class="order-status status-<?php echo $order['status']; ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </div>
                        <p class="order-amount">₹<?php echo number_format($order['total_amount'], 2); ?></p>
                    </div>
                </div>
                
                <div class="order-details">
                    <div class="order-items">
                        <strong>📦 Items (<?php echo $order['item_count']; ?>):</strong><br>
                        <?php echo htmlspecialchars($order['items']); ?>
                    </div>
                    
                    <p><strong>📍 Shipping Address:</strong><br>
                    <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                    
                    <?php if ($order['phone']): ?>
                        <p><strong>📞 Contact:</strong> <?php echo htmlspecialchars($order['phone']); ?></p>
                    <?php endif; ?>
                </div>
                
                <div class="order-actions">
                    <?php if ($order['status'] == 'pending'): ?>
                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to cancel this order?')">
                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                            <button type="submit" name="cancel_order" class="btn btn-danger">
                                 Cancel Order
                            </button>
                        </form>
                    <?php endif; ?>
                    
                    <button onclick="alert('Order tracking feature coming soon!')" class="btn btn-info">
                        👁️ Track Order
                    </button>
                </div>
            </div>
        <?php endwhile; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . "/chatbot_widget.php"; ?>
</body>
</html>