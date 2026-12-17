<?php
session_start();
require_once 'config/database.php';

if (!isLoggedIn()) {
    header("Location: agrologin.php");
    exit();
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'update':
            $cart_id = (int)$_POST['cart_id'];
            $quantity = (int)$_POST['quantity'];
            
            if ($quantity > 0) {
                $update_sql = "UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("iii", $quantity, $cart_id, $user_id);
                $update_stmt->execute();
            } else {
                $delete_sql = "DELETE FROM cart WHERE id = ? AND user_id = ?";
                $delete_stmt = $conn->prepare($delete_sql);
                $delete_stmt->bind_param("ii", $cart_id, $user_id);
                $delete_stmt->execute();
            }
            break;
            
        case 'remove':
            $cart_id = (int)$_POST['cart_id'];
            $delete_sql = "DELETE FROM cart WHERE id = ? AND user_id = ?";
            $delete_stmt = $conn->prepare($delete_sql);
            $delete_stmt->bind_param("ii", $cart_id, $user_id);
            $delete_stmt->execute();
            break;
    }
}

// Get cart items
$cart_sql = "SELECT c.id as cart_id, c.quantity, p.id as product_id, p.name, p.brand, p.price, p.quantity_unit, p.image_url, p.category
             FROM cart c 
             JOIN products p ON c.product_id = p.id 
             WHERE c.user_id = ? 
             ORDER BY c.added_at DESC";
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
    <title>Shopping Cart - AgroMart</title>
    <link rel="stylesheet" href="allstyle.css">
    <style>
        .cart-container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
        }
        .cart-item {
            display: flex;
            align-items: center;
            background: white;
            margin: 15px 0;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .cart-item img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 8px;
            margin-right: 20px;
        }
        .item-details {
            flex: 1;
        }
        .item-details h3 {
            margin: 0 0 10px 0;
            color: #333;
        }
        .item-details p {
            margin: 5px 0;
            color: #666;
        }
        .item-controls {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .quantity-input {
            width: 70px;
            padding: 8px;
            text-align: center;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        .cart-summary {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-top: 30px;
            text-align: center;
        }
        .empty-cart {
            text-align: center;
            padding: 80px 20px;
            background: white;
            border-radius: 10px;
        }
        .btn-small {
            padding: 8px 15px;
            font-size: 14px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-danger {
            background-color: #dc3545;
            color: white;
        }
        .btn-success {
            background-color: #28a745;
            color: white;
        }
        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }
        .price-info {
            text-align: right;
        }
        .price-info .price {
            font-size: 18px;
            font-weight: bold;
            color: #28a745;
        }

.btn-small-btn-success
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
.btn-small-btn-success:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 15px rgba(40, 167, 69, 0.3);
}
    </style>
</head>
<body>

<header>
    <h1>Shopping Cart</h1>
    <p>Review your items before checkout</p>
</header>

<nav class="navigation">
    <a href="index.php">🏠 Home</a>
    <a href="products.php">🛍️ Products</a>
    <?php if (isLoggedIn()): ?>
        <a href="cart.php" style="color: #28a745;">🛒 Cart</a>
        <a href="orders.php">📦 Orders</a>
        <a href="profile.php">👤 Profile</a>
        <a href="logout.php">🚪 Logout</a>
    <?php endif; ?>
</nav>

<div class="cart-container">
    <?php if (empty($cart_items)): ?>
        <div class="empty-cart">
            <h2>🛒 Your cart is empty</h2>
            <p>Add some products to get started!</p>
            <a href="products.php" class="btn-small-btn-success">Continue Shopping</a>
        </div>
    <?php else: ?>
        <div class="cart-items">
            <?php foreach ($cart_items as $item): ?>
                <div class="cart-item">
                    <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                    <div class="item-details">
                        <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                        <p><strong>Brand:</strong> <?php echo htmlspecialchars($item['brand']); ?></p>
                        <p><strong>Unit:</strong> <?php echo htmlspecialchars($item['quantity_unit']); ?></p>
                        <p><strong>Price:</strong> ₹<?php echo number_format($item['price'], 2); ?></p>
                    </div>
                    <div class="item-controls">
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                            <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" max="99" class="quantity-input" onchange="this.form.submit()">
                        </form>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                            <button type="submit" class="btn-small btn-danger" onclick="return confirm('Remove this item?')">Remove</button>
                        </form>
                    </div>
                    <div class="price-info">
                        <div class="price">₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></div>
                        <small>Qty: <?php echo $item['quantity']; ?></small>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="cart-summary">
            <h2>Order Summary</h2>
            <p><strong>Total Items:</strong> <?php echo count($cart_items); ?></p>
            <p><strong>Subtotal:</strong> ₹<?php echo number_format($total_amount, 2); ?></p>
            <p><strong>Shipping:</strong> <span style="color: #28a745;">Free</span></p>
            <hr style="margin: 20px 0;">
            <p style="font-size: 24px; font-weight: bold; color: #28a745;">
                Total: ₹<?php echo number_format($total_amount, 2); ?>
            </p>
            <div style="margin-top: 30px;">
                <a href="products.php" class="btn-small btn-secondary">Continue Shopping</a>
                <a href="checkout.php" class="btn-small btn-success" style="margin-left: 15px;">Proceed to Checkout</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . "/chatbot_widget.php"; ?>
</body>
</html>