<?php
session_start();
require_once 'config/database.php';

if (!isLoggedIn()) {
    header("Location: agrologin.php");
    exit();
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get user info
$user = getCurrentUser();

// Handle order placement
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['place_order'])) {
    $shipping_address = sanitizeInput($_POST['shipping_address']);
    $phone = sanitizeInput($_POST['phone']);
    
    if (empty($shipping_address)) {
        $error = "Please provide shipping address";
    } elseif (empty($phone)) {
        $error = "Please provide phone number";
    } else {
        // Get cart items
        $cart_sql = "SELECT c.product_id, c.quantity, p.price, p.name 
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
                $order_sql = "INSERT INTO orders (user_id, total_amount, shipping_address, phone) VALUES (?, ?, ?, ?)";
                $order_stmt = $conn->prepare($order_sql);
                $order_stmt->bind_param("idss", $user_id, $total_amount, $shipping_address, $phone);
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
                
                $success = "Order placed successfully! Order ID: #" . $order_id;
                $order_placed = true;
                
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
if (!isset($order_placed)) {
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
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .order-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #eee;
        }
        .order-item:last-child {
            border-bottom: none;
        }
        .order-item img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
            margin-right: 15px;
        }
        .item-info {
            display: flex;
            align-items: center;
            flex: 1;
        }
        .item-details h4 {
            margin: 0 0 5px 0;
            color: #333;
        }
        .item-details small {
            color: #666;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        .total-section {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .total-row.final {
            font-weight: bold;
            font-size: 18px;
            border-top: 2px solid #28a745;
            padding-top: 15px;
            margin-top: 15px;
            color: #28a745;
        }
        .btn-group {
            text-align: center;
            margin-top: 30px;
            background-attachment: fixed;
        }
        .order-success {
            text-align: center;
            padding: 50px 20px;
        }
        .order-success h2 {
            color: #28a745;
            margin-bottom: 20px;
        }
.btn-small-btn-success {
  background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
  color: white;
  border: none;
  padding: 0.75rem 2rem;
  border-radius: 25px;
  cursor: pointer;
  font-size: 1rem;
  font-weight: 600;
  transition: all 0.3s ease;
  text-decoration: none;
  display: inline-block;
  text-align: center;
}
.btn-small-btn-secondary
{
  background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
  color: white;
  border: none;
  padding: 0.75rem 2rem;
  border-radius: 25px;
  cursor: pointer;
  font-size: 1rem;
  font-weight: 600;
  transition: all 0.3s ease;
  text-decoration: none;
  display: inline-block;
  text-align: center;
}
.btn-small-btn-secondary:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 15px rgba(40, 167, 69, 0.3);
}

.btn-small-btn-success:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 15px rgba(40, 167, 69, 0.3);
}


    </style>
</head>
<body>

<header>
    <h1>Checkout</h1>
    <p>Review your order and complete purchase</p>
</header>

<nav class="navigation">
    <a href="index.php">🏠 Home</a>
    <a href="cart.php">🛒 Cart</a>
    <a href="orders.php">📦 Orders</a>
    <a href="profile.php">👤 Profile</a>
</nav>

<div class="checkout-container">
    <?php if (isset($success)): ?>
        <div class="checkout-section order-success">
            <div class="success-message">
                <h2>🎉 Order Placed Successfully!</h2>
                <p><?php echo $success; ?></p>
                <p>You will receive a confirmation email shortly.</p>
            </div>
            <div class="btn-group">
                <a href="orders.php" class="btn-small-btn-success">View My Orders</a>
                <a href="index.php" class="btn-small-btn-secondary">Continue Shopping</a>
            </div>
        </div>
    <?php elseif (empty($cart_items)): ?>
        <div class="checkout-section">
            <h2>Your cart is empty</h2>
            <p>Add some items to your cart before checkout.</p>
            <div class="btn-group">
                <a href="products.php" class="btn-small-btn-success">Start Shopping</a>
            </div>
        </div>
    <?php else: ?>
        <?php if (isset($error)): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="checkout-section">
            <h2>📦 Order Summary</h2>
            <?php foreach ($cart_items as $item): ?>
                <div class="order-item">
                    <div class="item-info">
                        <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                        <div class="item-details">
                            <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                            <small><?php echo htmlspecialchars($item['brand']); ?> - <?php echo htmlspecialchars($item['quantity_unit']); ?></small><br>
                            <small>Quantity: <?php echo $item['quantity']; ?></small>
                        </div>
                    </div>
                    <div>
                        <strong>₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></strong>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <div class="total-section">
                <div class="total-row">
                    <span>Subtotal:</span>
                    <span>₹<?php echo number_format($total_amount, 2); ?></span>
                </div>
                <div class="total-row">
                    <span>Shipping:</span>
                    <span style="color: #28a745;">Free</span>
                </div>
                <div class="total-row final">
                    <span>Total Amount:</span>
                    <span>₹<?php echo number_format($total_amount, 2); ?></span>
                </div>
            </div>
        </div>

        <div class="checkout-section">
            <h2>📍 Shipping & Contact Information</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Full Name:</label>
                    <input type="text" value="<?php echo htmlspecialchars($user['username']); ?>" readonly>
                </div>
                
                <div class="form-group">
                    <label>Email Address:</label>
                    <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                </div>
                
                <div class="form-group">
                    <label for="phone">Phone Number: *</label>
                    <input type="tel" name="phone" id="phone" 
                           value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" 
                           placeholder="Enter your phone number" required>
                </div>
                
                <div class="form-group">
                    <label for="shipping_address">Complete Shipping Address: *</label>
                    <textarea name="shipping_address" id="shipping_address" 
                              placeholder="Enter your complete address including:&#10;- House/Flat number&#10;- Street name&#10;- Area/Locality&#10;- City&#10;- State&#10;- PIN Code" 
                              required><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                </div>
                
                <div class="btn-group" style="margin-top: 30px;">
                    <a href="cart.php" class="btn-small-btn-secondary">← Back to Cart</a>
                    <button type="submit" name="place_order" class="btn-small-btn-success" style="margin-left: 15px;">Place Order (₹<?php echo number_format($total_amount, 2); ?>)</button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . "/chatbot_widget.php"; ?>
</body>
</html>