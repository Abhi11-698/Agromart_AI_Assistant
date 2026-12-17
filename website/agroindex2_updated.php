<?php
session_start();
require_once 'config/database.php';

if (!isLoggedIn()) {
    header("Location: agrologin_updated.php");
    exit();
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get user info
$user = getCurrentUser();

// Handle order placement
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['place_order'])) {
    $shipping_address = sanitizeInput($_POST['shipping_address']);
    
    if (empty($shipping_address)) {
        $error = "Please provide shipping address";
    } else {
        // Get cart items
        $cart_sql = "SELECT c.product_id, c.quantity, p.price 
                     FROM cart c 
                     JOIN products p ON c.product_id = p.id 
                     WHERE c.user_id = ?";
        $cart_stmt = $conn->prepare($cart_sql);
        $cart_stmt->bind_param("i", $user_id);
        $cart_stmt->execute();
        $cart_result = $cart_stmt->get_result();
        
        if ($cart_result->num_rows > 0) {
            $total_amount = 0;
            $cart_items = [];
            
            while ($item = $cart_result->fetch_assoc()) {
                $cart_items[] = $item;
                $total_amount += $item['price'] * $item['quantity'];
            }
            
            // Start transaction
            $conn->begin_transaction();
            
            try {
                // Create order
                $order_sql = "INSERT INTO orders (user_id, total_amount, shipping_address) VALUES (?, ?, ?)";
                $order_stmt = $conn->prepare($order_sql);
                $order_stmt->bind_param("ids", $user_id, $total_amount, $shipping_address);
                $order_stmt->execute();
                
                $order_id = $conn->insert_id;
                
                // Add order items
                $item_sql = "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)";
                $item_stmt = $conn->prepare($item_sql);
                
                foreach ($cart_items as $item) {
                    $item_stmt->bind_param("iiid", $order_id, $item['product_id'], $item['quantity'], $item['price']);
                    $item_stmt->execute();
                }
                
                // Clear cart
                $clear_cart_sql = "DELETE FROM cart WHERE user_id = ?";
                $clear_stmt = $conn->prepare($clear_cart_sql);
                $clear_stmt->bind_param("i", $user_id);
                $clear_stmt->execute();
                
                $conn->commit();
                
                $success = "Order placed successfully! Order ID: " . $order_id;
                
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Error placing order: " . $e->getMessage();
            }
        } else {
            $error = "Your cart is empty";
        }
    }
}

// Get cart items for display
$cart_sql = "SELECT c.quantity, p.name, p.brand, p.price, p.quantity_unit, p.image_url
             FROM cart c 
             JOIN products p ON c.product_id = p.id 
             WHERE c.user_id = ?";
$cart_stmt = $conn->prepare($cart_sql);
$cart_stmt->bind_param("i", $user_id);
$cart_stmt->execute();
$cart_result = $cart_stmt->get_result();

$cart_items = [];
$total_amount = 0;

while ($row = $cart_result->fetch_assoc()) {
    $cart_items[] = $row;
    $total_amount += $row['price'] * $row['quantity'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - AgroMart</title>
    <link rel="stylesheet" href="allstyle.css">
    <style>
        .checkout-container {
            max-width: 800px;
            margin: 20px auto;
            padding: 20px;
        }
        .checkout-section {
            background: white;
            margin: 20px 0;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .order-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .order-item:last-child {
            border-bottom: none;
        }
        textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            resize: vertical;
            min-height: 100px;
        }
        .success-message {
            background-color: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
    </style>
</head>
<body>

<header>
    <h1>Checkout</h1>
    <p>Review your order and complete purchase</p>
</header>

<div class="checkout-container">
    <?php if (isset($success)): ?>
        <div class="success-message"><?php echo $success; ?></div>
        <div style="text-align: center; margin: 20px 0;">
            <a href="orders.php" style="text-decoration: none;">
                <button>View Orders</button>
            </a>
            <a href="agroindex2.html" style="text-decoration: none; margin-left: 10px;">
                <button>Continue Shopping</button>
            </a>
        </div>
    <?php elseif (empty($cart_items)): ?>
        <div class="checkout-section">
            <h2>Your cart is empty</h2>
            <a href="agroindex2.html" style="text-decoration: none;">
                <button>Continue Shopping</button>
            </a>
        </div>
    <?php else: ?>
        <?php if (isset($error)): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="checkout-section">
            <h2>Order Summary</h2>
            <?php foreach ($cart_items as $item): ?>
                <div class="order-item">
                    <div>
                        <strong><?php echo htmlspecialchars($item['name']); ?></strong><br>
                        <small><?php echo htmlspecialchars($item['brand']); ?> - Qty: <?php echo $item['quantity']; ?></small>
                    </div>
                    <div>
                        ₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?>
                    </div>
                </div>
            <?php endforeach; ?>
            <div class="order-item" style="font-weight: bold; font-size: 18px;">
                <div>Total Amount:</div>
                <div>₹<?php echo number_format($total_amount, 2); ?></div>
            </div>
        </div>

        <div class="checkout-section">
            <h2>Shipping Information</h2>
            <form method="POST">
                <div style="margin-bottom: 15px;">
                    <label><strong>Name:</strong></label>
                    <input type="text" value="<?php echo htmlspecialchars($user['username']); ?>" readonly style="width: 100%; padding: 8px; margin-top: 5px;">
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label><strong>Email:</strong></label>
                    <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly style="width: 100%; padding: 8px; margin-top: 5px;">
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label for="shipping_address"><strong>Shipping Address:</strong></label>
                    <textarea name="shipping_address" id="shipping_address" placeholder="Enter your complete shipping address..." required><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                </div>
                
                <div style="text-align: center; margin-top: 20px;">
                    <a href="cart.php" style="text-decoration: none; margin-right: 10px;">
                        <button type="button">Back to Cart</button>
                    </a>
                    <button type="submit" name="place_order" style="background-color: #28a745;">Place Order</button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

</body>
</html>