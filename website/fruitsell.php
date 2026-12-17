<?php
session_start();
require_once 'config/database.php';

// Handle AJAX add to cart requests
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_to_cart') {
    header('Content-Type: application/json');
    
    if (!isLoggedIn()) {
        echo json_encode(['success' => false, 'message' => 'Please login first']);
        exit();
    }
    
    $product_id = (int)$_POST['product_id'];
    $quantity = (int)($_POST['quantity'] ?? 1);
    $user_id = $_SESSION['user_id'];
    
    $conn = getDBConnection();
    
    // Check if item already in cart
    $check_sql = "SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ii", $user_id, $product_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        // Update quantity
        $existing = $check_result->fetch_assoc();
        $new_quantity = $existing['quantity'] + $quantity;
        $update_sql = "UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("iii", $new_quantity, $user_id, $product_id);
        $success = $update_stmt->execute();
    } else {
        // Add new item
        $insert_sql = "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)";
        $insert_stmt = $conn->prepare($insert_sql);
        $insert_stmt->bind_param("iii", $user_id, $product_id, $quantity);
        $success = $insert_stmt->execute();
    }
    
    if ($success) {
        echo json_encode(['success' => true, 'message' => 'Item added to cart successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error adding item to cart']);
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Fruit Seeds - AgroMart</title>
  <style>
    body {
      margin: 0;
      font-family: Arial, sans-serif;
      background-color: #f1f8e9;
    }

    header {
      background-color: #2e7d32;
      color: white;
      text-align: center;
      padding: 20px;
    }

    .category-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 20px;
      padding: 40px;
    }

    .category-card {
      background-color: white;
      border-radius: 10px;
      overflow: hidden;
      padding: 15px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
      text-align: center;
      transition: transform 0.2s ease;
    }

    .category-card:hover {
      transform: scale(1.03);
      background-color: #e8f5e9;
    }

    .category-card img {
      width: 50%;
      height: 140px;
      object-fit: cover;
    }

    .category-card h3 {
      margin: 10px;
      color: #33691e;
    }

    .btn-cart {
      background-color: #558b2f;
      color: white;
      border: none;
      padding: 10px 15px;
      border-radius: 5px;
      cursor: pointer;
      margin-top: 10px;
      transition: background-color 0.3s;
    }

    .btn-cart:hover {
      background-color: #33691e;
    }

    .btn-cart:disabled {
      background-color: #6c757d;
      cursor: not-allowed;
    }

    .notification {
      position: fixed;
      top: 20px;
      right: 20px;
      padding: 15px 20px;
      border-radius: 5px;
      color: white;
      font-weight: bold;
      z-index: 1000;
      display: none;
    }
    .notification.success {
      background-color: #28a745;
    }
    .notification.error {
      background-color: #dc3545;
    }

    /* Navigation styles */
    .nav-bar {
      background-color: #e1f79e;
      padding: 10px 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .nav-bar a {
      color: #333;
      text-decoration: none;
      margin: 0 10px;
      font-weight: bold;
    }
    .cart-count {
      background-color: #dc3545;
      color: white;
      border-radius: 50%;
      padding: 2px 6px;
      font-size: 12px;
      margin-left: 5px;
    }
  </style>
</head>
<body>

<!-- Navigation -->
<div class="nav-bar">
  <div>
    <a href="agroindex2_updated.html">🏠 Home</a>
    <a href="fertilizercards.php">🧪 Fertilizers</a>
    <a href="herbcards.php">🌿 Herbs</a>
  </div>
  <div>
    <?php if (isLoggedIn()): ?>
      <a href="cart.php">🛒 Cart <span id="cart-count" class="cart-count">0</span></a>
      <a href="profile.php">👤 Profile</a>
      <a href="logout.php">🚪 Logout</a>
    <?php else: ?>
      <a href="agrologin_updated.php">🔑 Login</a>
      <a href="agroregister.php">📝 Register</a>
    <?php endif; ?>
  </div>
</div>

<header>
  <h1>Fruit Seeds</h1>
  <p>High-quality seeds for your farm or garden</p>
</header>

<!-- Notification div -->
<div id="notification" class="notification"></div>

<section class="category-grid">
  <div class="category-card">
    <img src="https://i.ibb.co/7JfJ0DbY/360-F-496454926-Vs-M8-D2yy-MDFz-Am8k-GCNFd7vk-Kpt7drr-K.jpg" alt="Apple Seeds">
    <h3>Apple</h3>
    <p>Brand: FruityGrow</p>
    <p>₹250 / 10g</p>
    <p>Quantity: 10 seeds</p>
    <button class="btn-cart" onclick="addToCart(7, 'Apple Seeds', 250)">Add to Cart</button>
  </div>

  <div class="category-card">
    <img src="https://i.ibb.co/5W9TVYnx/mangoseed.png" alt="Mango Seeds">
    <h3>Mango</h3>
    <p>Brand: AgroTropic</p>
    <p>₹180 / 200g</p>
    <p>Quantity: 5 seeds</p>
    <button class="btn-cart" onclick="addToCart(8, 'Mango Seeds', 180)">Add to Cart</button>
  </div>

  <div class="category-card">
    <img src="https://i.ibb.co/hRqYvzpZ/360-F-380044050-8-Mmk-Uv5a-T6-CEs4-NSNzch4-Bep-Nl3lzo2y.jpg" alt="Banana Seeds">
    <h3>Banana</h3>
    <p>Brand: TropiFresh</p>
    <p>₹150 / 50g</p>
    <p>Quantity: 5 seeds</p>
    <button class="btn-cart" onclick="addToCart(9, 'Banana Seeds', 150)">Add to Cart</button>
  </div>

  <div class="category-card">
    <img src="https://i.ibb.co/YF7PB6MS/isolated-green-guava-pink-flesh-one-whole-fruit-half-white-background-clipping-path-173876537.jpg" alt="Guava Seeds">
    <h3>Guava</h3>
    <p>Brand: GreenGold</p>
    <p>₹90 / 20g</p>
    <p>Quantity: 20g</p>
    <button class="btn-cart" onclick="addToCart(10, 'Guava Seeds', 90)">Add to Cart</button>
  </div>

  <div class="category-card">
    <img src="https://i.ibb.co/8kV0S2R/juicy-pomegranate-its-half-leaves-16537522.jpg" alt="Pomegranate Seeds">
    <h3>Pomegranate</h3>
    <p>Brand: RubyFarms</p>
    <p>₹120 / 20g</p>
    <p>Quantity: 20g</p>
    <button class="btn-cart" onclick="addToCart(11, 'Pomegranate Seeds', 120)">Add to Cart</button>
  </div>

  <div class="category-card">
    <img src="https://i.ibb.co/wNMyKcqy/whole-and-half-of-ripe-papaya-fruit-with-seeds-isolated-on-white-background.jpg" alt="Papaya Seeds">
    <h3>Papaya</h3>
    <p>Brand: FarmHarvest</p>
    <p>₹110 / 15g</p>
    <p>Quantity: 15g</p>
    <button class="btn-cart" onclick="addToCart(12, 'Papaya Seeds', 110)">Add to Cart</button>
  </div>

  <div class="category-card">
    <img src="https://i.ibb.co/tWbD7tv/whole-and-slices-watermelon-fruit-isolated-on-white-background.jpg" alt="Watermelon Seeds">
    <h3>Watermelon</h3>
    <p>Brand: JuicyMelon</p>
    <p>₹75 / 25g</p>
    <p>Quantity: 25g</p>
    <button class="btn-cart" onclick="addToCart(13, 'Watermelon Seeds', 75)">Add to Cart</button>
  </div>

  <div class="category-card">
    <img src="https://i.ibb.co/1JJBmYnq/360-F-61195341-r-R4l-Mpt-Espj16-Gv-Odmy0-Ma-Mzn-SRveh2-M.jpg" alt="Orange Seeds">
    <h3>Orange</h3>
    <p>Brand: CitrusBloom</p>
    <p>₹200 / 100g</p>
    <p>Quantity: 100g</p>
    <button class="btn-cart" onclick="addToCart(14, 'Orange Seeds', 200)">Add to Cart</button>
  </div>
</section>

<script>
// Check if user is logged in
const isUserLoggedIn = <?php echo isLoggedIn() ? 'true' : 'false'; ?>;

function addToCart(productId, productName, price) {
    if (!isUserLoggedIn) {
        showNotification('Please login to add items to cart', 'error');
        setTimeout(() => {
            window.location.href = 'agrologin_updated.php';
        }, 2000);
        return;
    }

    // Disable the button to prevent double clicks
    const button = event.target;
    button.disabled = true;
    button.textContent = 'Adding...';

    const formData = new FormData();
    formData.append('action', 'add_to_cart');
    formData.append('product_id', productId);
    formData.append('quantity', 1);

    fetch('fruitsell.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(`${productName} added to cart! ₹${price}`, 'success');
            updateCartCount();
        } else {
            showNotification(data.message || 'Error adding item to cart', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Network error. Please try again.', 'error');
    })
    .finally(() => {
        // Re-enable the button
        button.disabled = false;
        button.textContent = 'Add to Cart';
    });
}

function showNotification(message, type) {
    const notification = document.getElementById('notification');
    notification.textContent = message;
    notification.className = `notification ${type}`;
    notification.style.display = 'block';
    
    setTimeout(() => {
        notification.style.display = 'none';
    }, 3000);
}

function updateCartCount() {
    if (isUserLoggedIn) {
        fetch('get_cart_count.php')
        .then(response => response.json())
        .then(data => {
            const cartCountElement = document.getElementById('cart-count');
            if (cartCountElement) {
                cartCountElement.textContent = data.count;
                cartCountElement.style.display = data.count > 0 ? 'inline' : 'none';
            }
        })
        .catch(error => console.error('Error updating cart count:', error));
    }
}

// Update cart count on page load
document.addEventListener('DOMContentLoaded', function() {
    updateCartCount();
});
</script>

</body>
</html>