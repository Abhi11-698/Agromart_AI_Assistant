<?php
session_start();
require_once 'config/database.php';

// Get seed categories and count products in each
$conn = getDBConnection();
$categories_sql = "SELECT category, COUNT(*) as product_count FROM products 
                 WHERE category IN ('grains', 'vegetables', 'fruits', 'flowers', 'herbs', 'spices', 'millets') 
                 GROUP BY category ORDER BY category";
$categories_result = $conn->query($categories_sql);

$seed_categories = [];
while ($row = $categories_result->fetch_assoc()) {
  $seed_categories[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Seeds Collection - AgroMart</title>
<link rel="stylesheet" href="allstyle.css">
<style>
  .seeds-hero {
    background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c8 100%);
    padding: 60px 20px;
    text-align: center;
    margin-bottom: 40px;
  }

  .seeds-hero h1 {
    color: #2e7d32;
    font-size: 3rem;
    margin-bottom: 20px;
  }

  .seeds-hero p {
    font-size: 1.3rem;
    color: #555;
    max-width: 800px;
    margin: 0 auto;
    line-height: 1.6;
  }

  .subcategories-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
  }

  .subcategories-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 30px;
    margin-bottom: 50px;
  }

  .subcategory-card {
    background: white;
    border: 2px solid #e9ecef;
    border-radius: 20px;
    padding: 30px;
    text-align: center;
    cursor: pointer;
    transition: all 0.4s ease;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
    position: relative;
    overflow: hidden;
  }

  .subcategory-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(40, 167, 69, 0.1), transparent);
    transition: left 0.6s;
  }

  .subcategory-card:hover::before {
    left: 100%;
  }

  .subcategory-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
    border-color: #28a745;
  }

  .subcategory-icon {
    font-size: 4rem;
    margin-bottom: 20px;
    display: block;
  }

  .subcategory-card h3 {
    color: #2e7d32;
    font-size: 1.8rem;
    margin-bottom: 15px;
    font-weight: bold;
  }

  .subcategory-card p {
    color: #666;
    font-size: 1rem;
    line-height: 1.6;
    margin-bottom: 20px;
  }

  .product-count {
    background-color: #28a745;
    color: white;
    padding: 8px 16px;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: bold;
    display: inline-block;
  }

  .featured-section {
    background-color: #f8f9fa;
    padding: 50px 20px;
    margin: 50px 0;
    border-radius: 20px;
  }

  .featured-section h2 {
    text-align: center;
    color: #2e7d32;
    font-size: 2.2rem;
    margin-bottom: 30px;
  }

  .featured-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    max-width: 1000px;
    margin: 0 auto;
  }

  .featured-item {
    background: white;
    padding: 20px;
    border-radius: 15px;
    text-align: center;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
  }

  .featured-item h4 {
    color: #2e7d32;
    margin-bottom: 10px;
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

  @media (max-width: 768px) {
    .seeds-hero h1 {
      font-size: 2.2rem;
    }
    
    .seeds-hero p {
      font-size: 1.1rem;
    }
    
    .subcategories-grid {
      grid-template-columns: 1fr;
    }
  }
</style>
</head>
<body>

<header>
<h1>Seeds Collection</h1>
<p>Premium quality seeds for all your agricultural needs</p>
</header>

<nav class="navigation">
<a href="index.php">🏠 Home</a>
<a href="seeds.php" style="color: #28a745;">🌱 Seeds</a>
<?php if (isLoggedIn()): ?>
  <a href="cart.php">🛒 Cart <span id="cart-count" class="cart-count" style="display: none;">0</span></a>
  <a href="orders.php">📦 Orders</a>
  <a href="profile.php">👤 Profile</a>
  <a href="logout.php">🚪 Logout</a>
<?php else: ?>
  <a href="agrologin.php">🔑 Login</a>
<?php endif; ?>
</nav>

<div class="main-content">
<!-- Breadcrumb -->
<div class="breadcrumb">
<a href="index.php">Home</a> > <span>Seeds</span>
</div>

<!-- Seeds Hero Section -->
<section class="seeds-hero">
<h1>🌱 Premium Seeds Collection</h1>
<p>Discover our comprehensive range of high-quality seeds carefully selected for optimal growth and maximum yield. From traditional grains to exotic flowers, we have everything you need to cultivate success.</p>
</section>

<div class="subcategories-container">
<!-- Subcategories Grid -->
<div class="subcategories-grid">
  
  <!-- Grain Seeds -->
  <div class="subcategory-card" onclick="window.location.href='products.php?category=grains'">
    <span class="subcategory-icon">🌾</span>
    <h3>Grain Seeds</h3>
    <p>Essential cereal grains including wheat, rice, barley, corn, oats, and quinoa for staple food production and commercial farming.</p>
    <span class="product-count">
      <?php 
      $grain_count = 0;
      foreach($seed_categories as $cat) {
        if($cat['category'] == 'grains') $grain_count = $cat['product_count'];
      }
      echo $grain_count; 
      ?> Products
    </span>
  </div>

  <!-- Millet Seeds -->
  <div class="subcategory-card" onclick="window.location.href='products.php?category=millets'">
    <span class="subcategory-icon">🌰</span>
    <h3>Millet Seeds</h3>
    <p>Nutritious and drought-resistant millets including pearl, finger, foxtail, and proso millets for sustainable agriculture.</p>
    <span class="product-count">
      <?php 
      $millet_count = 0;
      foreach($seed_categories as $cat) {
        if($cat['category'] == 'millets') $millet_count = $cat['product_count'];
      }
      echo $millet_count; 
      ?> Products
    </span>
  </div>

  <!-- Vegetable Seeds -->
  <div class="subcategory-card" onclick="window.location.href='products.php?category=vegetables'">
    <span class="subcategory-icon">🥕</span>
    <h3>Vegetable Seeds</h3>
    <p>Fresh vegetable seeds including tomato, onion, carrot, cabbage, spinach, and more for kitchen gardens and commercial cultivation.</p>
    <span class="product-count">
      <?php 
      $veg_count = 0;
      foreach($seed_categories as $cat) {
        if($cat['category'] == 'vegetables') $veg_count = $cat['product_count'];
      }
      echo $veg_count; 
      ?> Products
    </span>
  </div>

  <!-- Fruit Seeds -->
  <div class="subcategory-card" onclick="window.location.href='products.php?category=fruits'">
    <span class="subcategory-icon">🍎</span>
    <h3>Fruit Seeds</h3>
    <p>Premium fruit seeds including apple, mango, papaya, watermelon, and pomegranate for orchards and fruit farming.</p>
    <span class="product-count">
      <?php 
      $fruit_count = 0;
      foreach($seed_categories as $cat) {
        if($cat['category'] == 'fruits') $fruit_count = $cat['product_count'];
      }
      echo $fruit_count; 
      ?> Products
    </span>
  </div>

  <!-- Flower Seeds -->
  <div class="subcategory-card" onclick="window.location.href='products.php?category=flowers'">
    <span class="subcategory-icon">🌸</span>
    <h3>Flower Seeds</h3>
    <p>Beautiful flower seeds including marigold, rose, sunflower, jasmine, and hibiscus for ornamental gardens and landscaping.</p>
    <span class="product-count">
      <?php 
      $flower_count = 0;
      foreach($seed_categories as $cat) {
        if($cat['category'] == 'flowers') $flower_count = $cat['product_count'];
      }
      echo $flower_count; 
      ?> Products
    </span>
  </div>

  <!-- Herb Seeds -->
  <div class="subcategory-card" onclick="window.location.href='products.php?category=herbs'">
    <span class="subcategory-icon">🌿</span>
    <h3>Herb Seeds</h3>
    <p>Aromatic and medicinal herb seeds including basil, mint, oregano, rosemary, and sage for culinary and therapeutic use.</p>
    <span class="product-count">
      <?php 
      $herb_count = 0;
      foreach($seed_categories as $cat) {
        if($cat['category'] == 'herbs') $herb_count = $cat['product_count'];
      }
      echo $herb_count; 
      ?> Products
    </span>
  </div>

  <!-- Spice Seeds -->
  <div class="subcategory-card" onclick="window.location.href='products.php?category=spices'">
    <span class="subcategory-icon">🌶️</span>
    <h3>Spice Seeds</h3>
    <p>Premium spice seeds including coriander, cumin, fenugreek, and mustard for commercial spice cultivation and home use.</p>
    <span class="product-count">
      <?php 
      $spice_count = 0;
      foreach($seed_categories as $cat) {
        if($cat['category'] == 'spices') $spice_count = $cat['product_count'];
      }
      echo $spice_count; 
      ?> Products
    </span>
  </div>

</div>

<!-- Featured Section -->
<div class="featured-section">
  <h2>🏆 Why Choose Our Seeds?</h2>
  <div class="featured-grid">
    <div class="featured-item">
      <h4>🔬 Quality Tested</h4>
      <p>All seeds undergo rigorous quality testing for purity and germination rates</p>
    </div>
    <div class="featured-item">
      <h4>🌱 High Germination</h4>
      <p>Guaranteed high germination rates for successful crop establishment</p>
    </div>
    <div class="featured-item">
      <h4>📦 Fresh Stock</h4>
      <p>Regular fresh stock updates to ensure seed viability and quality</p>
    </div>
    <div class="featured-item">
      <h4>🚚 Fast Delivery</h4>
      <p>Quick and secure delivery to preserve seed quality during transport</p>
    </div>
  </div>
</div>
</div>
</div>

<footer>
<p>&copy; 2025 AgroMart. All rights reserved.</p>
<p>Empowering Agriculture, Connecting Farmers</p>
</footer>

<script>
<?php if (isLoggedIn()): ?>
// Update cart count on page load
updateCartCount();

function updateCartCount() {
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
<?php endif; ?>
</script>

<?php include __DIR__ . "/chatbot_widget.php"; ?>
</body>
</html>
