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
  <meta charset="UTF-8">
  <title>Fertilizers - AgroMart</title>
  <link rel="stylesheet" href="allstyle.css">
  <style>
    .btn-cart {
      background-color: #28a745;
      color: white;
      border: none;
      padding: 10px 15px;
      border-radius: 5px;
      cursor: pointer;
      transition: background-color 0.3s;
    }
    .btn-cart:hover {
      background-color: #218838;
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
  </style>
</head>
<body>

<header>
  <h1>Fertilizers</h1>
  <p>Boost soil health and crop yield with trusted brands</p>
</header>

<!-- Notification div -->
<div id="notification" class="notification"></div>

<section class="category-grid">
  <div class="category-card">
    <img src="https://i.ibb.co/WNtc8bzG/urea-fertilizer-500x500.jpg" alt="Urea Fertilizer">
    <h3>Urea</h3>
    <p>Brand: Sicko</p>
    <p>₹350 / 5kg</p>
    <p>Quantity: 5kg</p>
    <button class="btn-cart" onclick="addToCart(1, 'Urea', 350)">Add to Cart</button>
  </div>

  <div class="category-card">
    <img src="https://i.ibb.co/JRWWcmjv/bharat-dap.jpg" alt="DAP Fertilizer">
    <h3>DAP</h3>
    <p>Brand: Kribhco</p>
    <p>₹700 / 25kg</p>
    <p>Quantity: 25kg</p>
    <button class="btn-cart" onclick="addToCart(2, 'DAP', 700)">Add to Cart</button>
  </div>

  <div class="category-card">
    <img src="https://i.ibb.co/G498ybTm/Rock-Phosphate-1100-x-1100-px-LD.jpg" alt="Rock Phosphate">
    <h3>Natural Rock Phosphate</h3>
    <p>Brand: Sehri Kisan</p>
    <p>₹300 / 5kg</p>
    <p>Quantity: 5kg</p>
    <button class="btn-cart" onclick="addToCart(3, 'Natural Rock Phosphate', 300)">Add to Cart</button>
  </div>

  <div class="category-card">
    <img src="https://i.ibb.co/BHs7Vb48/vigoro-plant-food-fertilizer-100550934-64-1000.jpg" alt="All Purpose Fertilizer">
    <h3>All Purpose Fertilizer</h3>
    <p>Brand: Vigoro</p>
    <p>₹400 / 10kg</p>
    <p>Quantity: 10kg</p>
    <button class="btn-cart" onclick="addToCart(4, 'All Purpose Fertilizer', 400)">Add to Cart</button>
  </div>

  <div class="category-card">
    <img src="https://i.ibb.co/pvHsrY5C/np-19-19-191676027573-1.png" alt="NPK Fertilizer">
    <h3>NPK</h3>
    <p>Brand: Navratna</p>
    <p>₹500 / 10kg</p>
    <p>Quantity: 10kg</p>
    <button class="btn-cart" onclick="addToCart(5, 'NPK', 500)">Add to Cart</button>
  </div>

  <div class="category-card">
    <img src="https://i.ibb.co/k6V1S7dD/dr-earth-fruit-tree-fertilizer-5-5-2-12-lb-480x480.jpg" alt="Organic Fertilizer">
    <h3>Organic Fertilizer</h3>
    <p>Brand: Dr.Earth</p>
    <p>₹300 / 10kg</p>
    <p>Quantity: 10kg</p>
    <button class="btn-cart" onclick="addToCart(6, 'Organic Fertilizer', 300)">Add to Cart</button>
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

    fetch('fertilizercards.php', {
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
            // Update cart count in navigation if it exists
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