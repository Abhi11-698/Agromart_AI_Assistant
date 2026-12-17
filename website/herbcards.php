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
  <title>Herb Seeds - AgroMart</title>
  <style>
    body { margin: 0; font-family: Arial; background-color: #f1f8e9; }

    header {
      background-color: #1b5e20;
      color: white;
      text-align: center;
      padding: 20px;
    }

    .category-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 20px;
      padding: 40px;
      max-width: 1200px;
      margin: 0 auto;
    }

    .category-card {
      background: white;
      border-radius: 10px;
      padding: 15px;
      text-align: center;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
      transition: transform .2s ease;
    }

    .category-card:hover {
      transform: scale(1.03);
      background-color: #e8f5e9;
    }

    .category-card img {
      width: 100%;
      height: 140px;
      object-fit: cover;
      border-radius: 5px;
    }

    .category-card h3 { margin: 10px 0 5px; color: #33691e; }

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

    .btn-cart:hover { background-color: #33691e; }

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

    @media (max-width: 1024px) {
      .category-grid { grid-template-columns: repeat(2, 1fr); }
    }

    @media (max-width: 600px) {
      .category-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>

<!-- Navigation -->
<div class="nav-bar">
  <div>
    <a href="agroindex2_updated.html">🏠 Home</a>
    <a href="fertilizercards.php">🧪 Fertilizers</a>
    <a href="fruitsell.php">🍎 Fruits</a>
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
  <h1>Herb Seeds</h1>
  <p>Grow your own herbs with these premium-quality seeds</p>
</header>

<!-- Notification div -->
<div id="notification" class="notification"></div>

<section class="category-grid">

  <div class="category-card">
    <img src="https://i.ibb.co/KjYfM7QD/thai-holy-basil-flowering-shining-over-dark-background.jpg" alt="Basil Seeds">
    <h3>Basil</h3>
    <p>Brand: FreshHerbs</p>
    <p>₹150 / 50 g</p>
    <button class="btn-cart" onclick="addToCart(15, 'Basil Seeds', 150)">Add to Cart</button>
  </div>

  <div class="category-card">
    <img src="https://i.ibb.co/cXg043Ws/360-F-114993808-OJBOgrdf-Gu-Sh-Dvm-Q4oh-Pn8sgmq6-Q6a-BL.jpg" alt="Mint Seeds">
    <h3>Mint</h3>
    <p>Brand: GreenMint</p>
    <p>₹100 / 50 g</p>
    <button class="btn-cart" onclick="addToCart(16, 'Mint Seeds', 100)">Add to Cart</button>
  </div>

  <div class="category-card">
    <img src="https://i.ibb.co/6cWHGvY4/dried-parsley-seeds-on-white-260nw-2215415075.jpg" alt="Parsley Seeds">
    <h3>Parsley</h3>
    <p>Brand: LeafLife</p>
    <p>₹180 / 50 g</p>
    <button class="btn-cart" onclick="addToCart(17, 'Parsley Seeds', 180)">Add to Cart</button>
  </div>

  <div class="category-card">
    <img src="https://i.ibb.co/8DT81fpn/ai-generated-medicinal-plants-thyme-on-a-white-background-photo.jpg" alt="Thyme Seeds">
    <h3>Thyme</h3>
    <p>Brand: AromaHerbs</p>
    <p>₹200 / 30 g</p>
    <button class="btn-cart" onclick="addToCart(18, 'Thyme Seeds', 200)">Add to Cart</button>
  </div>

  <div class="category-card">
    <img src="https://i.ibb.co/qFy4gPX5/5yffywpwttxa1.jpg" alt="Cilantro Seeds">
    <h3>Cilantro</h3>
    <p>Brand: HerbFarm</p>
    <p>₹160 / 50 g</p>
    <button class="btn-cart" onclick="addToCart(19, 'Cilantro Seeds', 160)">Add to Cart</button>
  </div>

  <div class="category-card">
    <img src="https://i.ibb.co/Q7VdM4TY/kg15ga5-700x771.jpg" alt="Dill Seeds">
    <h3>Dill</h3>
    <p>Brand: AnethGrow</p>
    <p>₹140 / 40 g</p>
    <button class="btn-cart" onclick="addToCart(20, 'Dill Seeds', 140)">Add to Cart</button>
  </div>

  <div class="category-card">
    <img src="https://i.ibb.co/XxykspSp/51-S2-Egx-Lii-L-UF1000-1000-QL80.jpg" alt="Oregano Seeds">
    <h3>Oregano</h3>
    <p>Brand: MedHerb</p>
    <p>₹190 / 30 g</p>
    <button class="btn-cart" onclick="addToCart(21, 'Oregano Seeds', 190)">Add to Cart</button>
  </div>

  <div class="category-card">
    <img src="https://i.ibb.co/rKK3jjKJ/rosemary.jpg" alt="Rosemary Seeds">
    <h3>Rosemary</h3>
    <p>Brand: AromaHerbs</p>
    <p>₹220 / 30 g</p>
    <button class="btn-cart" onclick="addToCart(22, 'Rosemary Seeds', 220)">Add to Cart</button>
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

    fetch('herbcards.php', {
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