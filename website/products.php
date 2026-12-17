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

// Get category from URL
$category = isset($_GET['category']) ? sanitizeInput($_GET['category']) : 'all';

// Get products based on category
$conn = getDBConnection();
if ($category == 'all') {
    $sql = "SELECT * FROM products ORDER BY category, name";
    $stmt = $conn->prepare($sql);
} else {
    $sql = "SELECT * FROM products WHERE category = ? ORDER BY name";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $category);
}

$stmt->execute();
$result = $stmt->get_result();
$products = $result->fetch_all(MYSQLI_ASSOC);

// Category titles
$category_titles = [
    'fertilizers' => 'Fertilizers',
    'pesticides' => 'Pesticides',
    'irrigation' => 'Irrigation Systems',
    'fruits' => 'Fruit Seeds',
    'herbs' => 'Herb Seeds',
    'vegetables' => 'Vegetable Seeds',
    'grains' => 'Grain Seeds',
    'millets' => 'Millet Seeds',
    'spices' => 'Spice Seeds',
    'flowers' => 'Flower Seeds',
    'tools' => 'Farming Tools',
    'all' => 'All Products'
];

$page_title = $category_titles[$category] ?? 'Products';

// Category descriptions
$category_descriptions = [
    'fertilizers' => 'Organic and chemical fertilizers for enhanced crop yield',
    'pesticides' => 'Effective pest control and plant protection solutions',
    'irrigation' => 'Modern irrigation systems and water management solutions for efficient farming',
    'fruits' => 'Premium fruit seeds for orchards and home gardens',
    'herbs' => 'Aromatic and medicinal herb seeds for kitchen gardens',
    'vegetables' => 'High-quality vegetable seeds for fresh produce',
    'grains' => 'Cereal grain seeds for staple food production',
    'millets' => 'Nutritious millet seeds for sustainable farming',
    'spices' => 'Spice seeds for commercial cultivation and home use',
    'flowers' => 'Beautiful flower seeds for ornamental gardens',
    'tools' => 'Durable farming tools and equipment',
    'all' => 'Complete range of agricultural products and seeds'
];

$page_description = $category_descriptions[$category] ?? 'High-quality agricultural products';

// Category icons
$category_icons = [
    'fertilizers' => '🧪',
    'pesticides' => '🛡️',
    'irrigation' => '💧',
    'fruits' => '🍎',
    'herbs' => '🌿',
    'vegetables' => '🥕',
    'grains' => '🌾',
    'millets' => '🌰',
    'spices' => '🌶️',
    'flowers' => '🌸',
    'tools' => '🛠️',
    'all' => '🌱'
];

$page_icon = $category_icons[$category] ?? '🌱';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - AgroMart</title>
    <link rel="stylesheet" href="allstyle.css">
    <style>
        .category-header {
            background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c8 100%);
            padding: 40px 20px;
            text-align: center;
            margin-bottom: 30px;
            border-radius: 15px;
        }

        .category-header h1 {
            color: #2e7d32;
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .category-header p {
            font-size: 1.2rem;
            color: #555;
            max-width: 600px;
            margin: 0 auto;
        }

        .breadcrumb {
            background-color: #f8f9fa;
            padding: 15px 20px;
            margin-bottom: 20px;
            border-radius: 8px;
        }
        
        .breadcrumb a {
            color: #28a745;
            text-decoration: none;
            font-weight: bold;
        }
        
        .breadcrumb a:hover {
            text-decoration: underline;
        }
        
        .category-nav {
            background-color: #f8f9fa;
            padding: 15px 20px;
            margin-bottom: 20px;
            border-radius: 8px;
            text-align: center;
        }
        
        .category-nav a {
            display: inline-block;
            margin: 5px 10px;
            padding: 8px 15px;
            background-color: #e9ecef;
            color: #495057;
            text-decoration: none;
            border-radius: 20px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .category-nav a:hover,
        .category-nav a.active {
            background-color: #28a745;
            color: white;
        }
        
        .products-stats {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px;
            background-color: #f8f9fa;
            border-radius: 10px;
        }
        
        .products-stats h2 {
            color: #2e7d32;
            margin-bottom: 10px;
        }
        
        .products-stats p {
            color: #666;
            font-size: 1.1rem;
        }

        .irrigation-features {
            background-color: #e3f2fd;
            padding: 30px 20px;
            margin: 30px 0;
            border-radius: 15px;
            text-align: center;
        }

        .irrigation-features h3 {
            color: #1976d2;
            margin-bottom: 20px;
            font-size: 1.5rem;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            max-width: 800px;
            margin: 0 auto;
        }

        .feature-item {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .feature-item h4 {
            color: #1976d2;
            margin-bottom: 10px;
        }

        .feature-item p {
            color: #666;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>

<header>
    <h1>AgroMart</h1>
    <p>Welcome to AgroMart – Empowering Agriculture, Connecting Farmers</p>
</header>

<nav class="navigation">
    <a href="index.php">🏠 Home</a>
    <a href="seeds.php">🌱 Seeds</a>
    <?php if (isLoggedIn()): ?>
        <a href="cart.php">🛒 Cart <span id="cart-count" class="cart-count" style="display: none;">0</span></a>
        <a href="orders.php">📦 Orders</a>
        <a href="profile.php">👤 Profile</a>
        <a href="logout.php">🚪 Logout</a>
    <?php else: ?>
        <a href="agrologin.php">🔑 Login</a>
    <?php endif; ?>
</nav>

<!-- Breadcrumb -->
<div class="breadcrumb">
    <a href="index.php">Home</a> > 
    <?php if (in_array($category, ['grains', 'vegetables', 'fruits', 'flowers', 'herbs', 'spices', 'millets'])): ?>
        <a href="seeds.php">Seeds</a> > 
    <?php endif; ?>
    <span><?php echo $page_title; ?></span>
</div>

<!-- Category Header -->
<div class="category-header">
    <h1><?php echo $page_icon; ?> <?php echo $page_title; ?></h1>
    <p><?php echo $page_description; ?></p>
</div>

<!-- Category Navigation -->
<div class="category-nav">
    <a href="products.php?category=all" <?php echo $category == 'all' ? 'class="active"' : ''; ?>>🌱 All Products</a>
    <a href="seeds.php">🌾 Seeds</a>
    <a href="products.php?category=fertilizers" <?php echo $category == 'fertilizers' ? 'class="active"' : ''; ?>>🧪 Fertilizers</a>
    <a href="products.php?category=pesticides" <?php echo $category == 'pesticides' ? 'class="active"' : ''; ?>>🛡️ Pesticides</a>
    <a href="products.php?category=irrigation" <?php echo $category == 'irrigation' ? 'class="active"' : ''; ?>>💧 Irrigation</a>
    <a href="products.php?category=tools" <?php echo $category == 'tools' ? 'class="active"' : ''; ?>>🛠️ Tools</a>
</div>

<!-- Notification div -->
<div id="notification" class="notification"></div>

<!-- Products Stats -->
<div class="products-stats">
    <h2><?php echo $page_title; ?> (<?php echo count($products); ?> items)</h2>
    <p><?php echo $page_description; ?></p>
</div>

<!-- Irrigation Features Section (only for irrigation category) -->
<?php if ($category == 'irrigation'): ?>
<div class="irrigation-features">
    <h3>💧 Why Choose Our Irrigation Solutions?</h3>
    <div class="features-grid">
        <div class="feature-item">
            <h4>💧 Water Efficient</h4>
            <p>Save up to 50% water with our modern irrigation systems</p>
        </div>
        <div class="feature-item">
            <h4>⏰ Time Saving</h4>
            <p>Automated systems reduce manual labor and save time</p>
        </div>
        <div class="feature-item">
            <h4>📈 Better Yields</h4>
            <p>Consistent watering leads to healthier crops and higher yields</p>
        </div>
        <div class="feature-item">
            <h4>🔧 Easy Installation</h4>
            <p>Simple setup with detailed instructions and support</p>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Products Grid -->
<section class="category-grid">
    <?php foreach ($products as $product): ?>
        <div class="category-card">
            <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
            <p><strong>Brand:</strong> <?php echo htmlspecialchars($product['brand']); ?></p>
            <p><strong>Price:</strong> ₹<?php echo number_format($product['price'], 2); ?> / <?php echo htmlspecialchars($product['quantity_unit']); ?></p>
            <p><strong>Stock:</strong> <?php echo $product['stock_quantity']; ?> units available</p>
            <?php if (!empty($product['description'])): ?>
                <p><small><?php echo htmlspecialchars($product['description']); ?></small></p>
            <?php endif; ?>
            <button onclick="addToCart(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>', <?php echo $product['price']; ?>)">
                Add to Cart
            </button>
        </div>
    <?php endforeach; ?>
    
    <?php if (empty($products)): ?>
        <div style="grid-column: 1 / -1; text-align: center; padding: 50px;">
            <h2>No products found</h2>
            <p>No products available in this category.</p>
            <a href="index.php" style="text-decoration: none;">
                <button>Back to Home</button>
            </a>
        </div>
    <?php endif; ?>
</section>

<footer>
    <p>&copy; 2025 AgroMart. All rights reserved.</p>
    <p>Empowering Agriculture, Connecting Farmers</p>
</footer>

<script>
// Check if user is logged in
const isUserLoggedIn = <?php echo isLoggedIn() ? 'true' : 'false'; ?>;

function addToCart(productId, productName, price) {
    if (!isUserLoggedIn) {
        showNotification('Please login to add items to cart', 'error');
        setTimeout(() => {
            window.location.href = 'agrologin.php';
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

    fetch('products.php<?php echo $category != 'all' ? '?category=' . $category : ''; ?>', {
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
            if (cartCountElement && data.count > 0) {
                cartCountElement.textContent = data.count;
                cartCountElement.style.display = 'inline';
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

<?php include __DIR__ . "/chatbot_widget.php"; ?>
</body>
</html>
