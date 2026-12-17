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

    .intro {
      padding: 40px 20px;
      text-align: center;
      background-color: #f1f8e9;
    }

    .intro h2 {
      color: #2e7d32;
      margin-bottom: 20px;
      font-size: 2.5rem;
    }

    .intro p {
      font-size: 1.2rem;
      color: #555;
      max-width: 800px;
      margin: 0 auto;
    }

    /* Updated categories section for single row layout */
    .categories {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 20px;
      padding: 60px 20px;
      max-width: 1400px;
      margin: 0 auto;
    }

    .category-card {
      background-color: #ffffff;
      border: 1px solid #c5e1a5;
      border-radius: 15px;
      padding: 20px;
      text-align: center;
      cursor: pointer;
      transition: all 0.3s ease;
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
      flex: 1;
      min-width: 220px;
      max-width: 280px;
    }

    .category-card:hover {
      background-color: #e8f5e9;
      transform: translateY(-10px);
      box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    }

    .category-card img {
      width: 100%;
      height: 160px;
      object-fit: cover;
      border-radius: 10px;
      margin-bottom: 15px;
    }

    .category-card h3 {
      color: #2e7d32;
      margin-bottom: 10px;
      font-size: 1.3rem;
    }

    .category-card p {
      color: #666;
      font-size: 0.95rem;
      line-height: 1.4;
      margin-bottom: 0;
    }

    /* Responsive design for smaller screens */
    @media (max-width: 1200px) {
      .categories {
        flex-wrap: wrap;
        justify-content: center;
      }
      
      .category-card {
        flex: 0 1 calc(50% - 20px);
        min-width: 200px;
      }
    }

    @media (max-width: 768px) {
      .categories {
        flex-direction: column;
        align-items: center;
        padding: 40px 20px;
      }
      
      .category-card {
        flex: none;
        width: 100%;
        max-width: 350px;
      }
      
      .intro h2 {
        font-size: 2rem;
      }
      
      .intro p {
        font-size: 1rem;
      }
    }

    footer {
      text-align: center;
      padding: 30px;
      background-color: #2e7d32;
      color: white;
      margin-top: 50px;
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
    <?php if (isLoggedIn()): ?>
      <a href="profile.php">👤 Profile</a>
      <a href="orders.php">📦 Orders</a>
      <a href="cart.php">🛒 Cart <span id="cart-count" class="cart-count" style="display: none;">0</span></a>
      <a href="logout.php">Logout</a>
    <?php else: ?>
      <a href="agrologin.php">🔑 Login</a>
      <a href="agroregister.php">📝 Register</a>
    <?php endif; ?>
  </nav>

  <section class="intro">
    <h2>Welcome to AgroMart</h2>
    <p>AgroMart is your trusted online destination for all agricultural products. We connect farmers, vendors, and shopkeepers with a wide variety of farming essentials — from seeds and fertilizers to modern irrigation tools and more.</p>
  </section>

  <section class="banner">
    <img src="https://i.ibb.co/vbsHbvf/Screenshot-2025-06-14-at-10-50-06-PM.png" alt="Agro Banner">
  </section>

  <section class="categories">
    <div class="category-card" onclick="window.location.href='products.php?category=fruits'">
      <img src="https://i.ibb.co/b5FfJJmr/seeds.webp" alt="Seeds">
      <h3>🌱 Fruit Seeds</h3>
      <p>High quality fruit seeds for your garden.</p>
    </div>
   
    <div class="category-card" onclick="window.location.href='products.php?category=fertilizers'">
      <img src="https://i.ibb.co/vCRRbYvH/fertilizer2.jpg" alt="fertilizer">
      <h3>🧪 Fertilizers</h3>
      <p>Organic and chemical fertilizers for better yield.</p>
    </div>
    
    <div class="category-card" onclick="window.location.href='products.php?category=herbs'">
      <img src="https://i.ibb.co/20mDjN1m/pesticides2.png" alt="herbs">
      <h3>🌿 Herb Seeds</h3>
      <p>Fresh herb seeds for your kitchen garden.</p>
    </div>

    <div class="category-card" onclick="window.location.href='products.php?category=tools'">
      <img src="https://i.ibb.co/rRWvV1wQ/pesticides.jpg" alt="tools">
      <h3>🛠️ Farming Tools</h3>
      <p>Durable tools for efficient farming.</p>
    </div>   

    <div class="category-card" onclick="window.location.href='products.php?category=irrigation'">
      <img src="https://i.ibb.co/2001mj6s/360-F-88779044-GTa7-Lok-Th-NBLlsa-P1f-K13-UZi8l-Zessoy.jpg" alt="irrigation">
      <h3>💧 Irrigation</h3>
      <p>Water management solutions for your farm.</p>
    </div>   
  </section>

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

</body>
</html>