<?php
session_start();
require_once 'config/database.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>AgroMart - Empowering Agriculture</title>
  <link rel="stylesheet" href="allstyle.css">
  <style>
    .banner img {
      width: 100%;
      height: 300px; 
      object-fit: cover; 
      display: block;
    }
    
    @media (max-width: 600px) {
      .banner img {
        height: 180px;
      }
    }

    /* Introduction Card with Effects */
    .intro-container {
      padding: 40px 20px;
      max-width: 1000px;
      margin: 0 auto;
    }

    .intro-card {
      background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 50%, #e8f5e9 100%);
      border: 2px solid #c8e6c8;
      border-radius: 20px;
      padding: 40px;
      text-align: center;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
      position: relative;
      overflow: hidden;
      transition: all 0.4s ease;
    }

    .intro-card::before {
      content: '';
      position: absolute;
      top: -50%;
      left: -50%;
      width: 200%;
      height: 200%;
      background: radial-gradient(circle, rgba(40, 167, 69, 0.1) 0%, transparent 70%);
      transform: rotate(45deg);
      transition: all 0.6s ease;
      opacity: 0;
    }

    .intro-card:hover::before {
      opacity: 1;
      transform: rotate(45deg) scale(1.1);
    }

    .intro-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
      border-color: #28a745;
    }

    .intro-card h2 {
      color: #2e7d32;
      margin-bottom: 20px;
      font-size: 2.5rem;
      position: relative;
      z-index: 2;
    }

    .intro-card p {
      font-size: 1.2rem;
      color: #555;
      line-height: 1.6;
      position: relative;
      z-index: 2;
    }

    .intro-highlight {
      color: #28a745;
      font-weight: bold;
    }

    /* Main categories section - 4 cards in one row */
    .main-categories {
      padding: 60px 20px;
      max-width: 1200px;
      margin: 0 auto;
    }

    .main-categories h2 {
      text-align: center;
      color: #2e7d32;
      margin-bottom: 50px;
      font-size: 2.5rem;
    }

    .category-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 25px;
      max-width: 1200px;
      margin: 0 auto;
    }

    .main-category-card {
      background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
      border: 2px solid #c5e1a5;
      border-radius: 20px;
      padding: 30px 20px;
      text-align: center;
      cursor: pointer;
      transition: all 0.4s ease;
      box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
      position: relative;
      overflow: hidden;
      min-height: 350px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }

    .main-category-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
      transition: left 0.5s;
    }

    .main-category-card:hover::before {
      left: 100%;
    }

    .main-category-card:hover {
      transform: translateY(-15px) scale(1.02);
      box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
      border-color: #28a745;
    }

    .main-category-card img {
      width: 100%;
      height: 160px;
      object-fit: cover;
      border-radius: 15px;
      margin-bottom: 20px;
    }

    .main-category-card h3 {
      color: #2e7d32;
      margin-bottom: 15px;
      font-size: 1.4rem;
      font-weight: bold;
    }

    .main-category-card p {
      color: #666;
      font-size: 0.95rem;
      line-height: 1.5;
      margin-bottom: 20px;
      flex-grow: 1;
    }

    .category-badge {
      background-color: #28a745;
      color: white;
      padding: 8px 16px;
      border-radius: 20px;
      font-size: 0.85rem;
      font-weight: bold;
      display: inline-block;
    }

    .explore-text {
      text-align: center;
      margin-top: 40px;
      padding: 30px 20px;
      background-color: #f8f9fa;
      border-radius: 15px;
    }

    .explore-text h3 {
      color: #2e7d32;
      margin-bottom: 15px;
      font-size: 1.5rem;
    }

    .explore-text p {
      color: #666;
      font-size: 1.1rem;
    }

    /* Responsive design */
    @media (max-width: 1000px) {
      .category-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
      }
      
      .main-category-card {
        min-height: 320px;
      }
    }

    @media (max-width: 600px) {
      .category-grid {
        grid-template-columns: 1fr;
        gap: 20px;
      }
      
      .main-categories h2 {
        font-size: 2rem;
      }
      
      .main-category-card {
        min-height: 300px;
        padding: 25px 15px;
      }
      
      .main-category-card h3 {
        font-size: 1.3rem;
      }
      
      .intro-card h2 {
        font-size: 2rem;
      }
      
      .intro-card p {
        font-size: 1.1rem;
      }
      
      .intro-card {
        padding: 30px 20px;
      }
    }

    /* Animation for page load */
    @keyframes fadeInUp {
      from {
        opacity: 0;
        transform: translateY(30px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .intro-card {
      animation: fadeInUp 0.8s ease-out;
    }

    .main-category-card {
      animation: fadeInUp 0.8s ease-out;
    }

    .main-category-card:nth-child(1) { animation-delay: 0.1s; }
    .main-category-card:nth-child(2) { animation-delay: 0.2s; }
    .main-category-card:nth-child(3) { animation-delay: 0.3s; }
    .main-category-card:nth-child(4) { animation-delay: 0.4s; }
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
      <a href="profile.php">👤 Profile</a>
      <a href="orders.php">📦 Orders</a>
      <a href="cart.php">🛒 Cart <span id="cart-count" class="cart-count" style="display: none;">0</span></a>
      <a href="logout.php">🚪 Logout</a>
    <?php else: ?>
      <a href="agrologin.php">🔑 Login</a>
      <a href="register.php">📝 Register</a>
    <?php endif; ?>
  </nav>

  <main class="main-content">
    <?php if (isset($_GET['registered'])): ?>
    <div style="background: #d4edda; color: #155724; padding: 15px; margin: 20px; border-radius: 8px; text-align: center; border: 1px solid #c3e6cb;">
        <strong>🎉 Registration Successful!</strong> Welcome to AgroMart, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>!
    </div>
<?php endif; ?>

<?php if (isset($_GET['login']) && $_GET['login'] == 'success'): ?>
    <div style="background: #d4edda; color: #155724; padding: 15px; margin: 20px; border-radius: 8px; text-align: center; border: 1px solid #c3e6cb;">
        <strong>✅ Login Successful!</strong> Welcome back, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>!
    </div>
<?php endif; ?>

<?php if (isset($_GET['logout'])): ?>
    <div style="background: #d1ecf1; color: #0c5460; padding: 15px; margin: 20px; border-radius: 8px; text-align: center; border: 1px solid #bee5eb;">
        <strong>👋 Logged Out Successfully!</strong> Thank you for using AgroMart!
    </div>
<?php endif; ?>

    <!-- Introduction Card -->
    <section class="intro-container">
      <div class="intro-card">
        <h2>🌾 Welcome to AgroMart</h2>
        <p>AgroMart is your <span class="intro-highlight">trusted online destination</span> for all agricultural products. We connect farmers, vendors, and shopkeepers with a wide variety of farming essentials — from <span class="intro-highlight">premium seeds</span> to <span class="intro-highlight">modern farming solutions</span>. Empowering agriculture through technology and quality products.</p>
      </div>
    </section>

    <section class="banner">
      <img src="https://i.ibb.co/vbsHbvf/Screenshot-2025-06-14-at-10-50-06-PM.png" alt="Agro Banner">
    </section>

    <section class="main-categories">
      <h2>🌾 Explore Our Categories</h2>
      
      <div class="category-grid">
        <!-- Seeds - Main Category -->
        <div class="main-category-card" onclick="window.location.href='seeds.php'">
          <div>
            <img src="https://i.ibb.co/b5FfJJmr/seeds.webp" alt="Seeds">
            <h3>🌱 Seeds</h3>
            <p>Premium quality seeds including grains, vegetables, fruits, flowers, herbs, and spices for all your farming needs.</p>
          </div>
          <span class="category-badge">Most Popular</span>
        </div>
        
        <!-- Fertilizers -->
        <div class="main-category-card" onclick="window.location.href='products.php?category=fertilizers'">
          <div>
            <img src="https://i.ibb.co/vCRRbYvH/fertilizer2.jpg" alt="Fertilizers">
            <h3>🧪 Fertilizers</h3>
            <p>Organic and chemical fertilizers to enhance soil fertility and boost crop yield for sustainable farming.</p>
          </div>
          <span class="category-badge">Essential</span>
        </div>
        
        <!-- Pesticides -->
        <div class="main-category-card" onclick="window.location.href='products.php?category=pesticides'">
          <div>
            <img src="https://i.ibb.co/rRWvV1wQ/pesticides.jpg" alt="Pesticides">
            <h3>🛡️ Pesticides</h3>
            <p>Effective pest control solutions and plant protection products for healthy crop growth and disease prevention.</p>
          </div>
          <span class="category-badge">Protection</span>
        </div>
        
        <!-- Irrigation -->
        <div class="main-category-card" onclick="window.location.href='products.php?category=irrigation'">
          <div>
            <img src="https://i.ibb.co/2001mj6s/360-F-88779044-GTa7-Lok-Th-NBLlsa-P1f-K13-UZi8l-Zessoy.jpg" alt="Irrigation">
            <h3>💧 Irrigation</h3>
            <p>Modern irrigation systems and water management solutions for efficient water usage and optimal crop growth.</p>
          </div>
          <span class="category-badge">Water Smart</span>
        </div>
      </div>

      <!-- Explore More Section -->
      <div class="explore-text">
        <h3>🔍 Explore More Agricultural Solutions</h3>
        <p>Click on any category above to discover our comprehensive range of products. From traditional farming essentials to modern agricultural technology, we have everything you need for successful farming.</p>
      </div>
    </section>
  </main>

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
