<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: agrologin.php");
    exit();
}

$user = getCurrentUser();
$success_message = '';
$error_message = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    if (!empty($name) && !empty($phone) && !empty($address)) {
        $conn = getDBConnection();
        $sql = "UPDATE users SET username = ?, phone = ?, address = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssi", $name, $phone, $address, $_SESSION['user_id']);
        
        if ($stmt->execute()) {
            $_SESSION['user_name'] = $name;
            $success_message = "Profile updated successfully!";
            $user = getCurrentUser(); // Refresh user data
        } else {
            $error_message = "Error updating profile.";
        }
        $conn->close();
    } else {
        $error_message = "All fields are required.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - AgroMart</title>
    <link rel="stylesheet" href="allstyle.css">
    <style>
        .profile-container {
            max-width: 900px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        
        .profile-section {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        
        .profile-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .profile-header h2 {
            color: #2e7d32;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .profile-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .info-item {
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 10px;
            border-left: 4px solid #28a745;
        }
        
        .info-item strong {
            color: #2e7d32;
            display: block;
            margin-bottom: 0.5rem;
        }
        
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            border: 1px solid #c3e6cb;
        }
        
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            border: 1px solid #f5c6cb;
        }
        
        @media (max-width: 768px) {
            .profile-info {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

    <!-- Header -->
    <header>
        <h1>My Profile</h1>
        <p>Manage your account information</p>
    </header>

    <!-- Navigation -->
    <nav class="navigation">
        <a href="index.php">🏠 Home</a>
        <a href="seeds.php">🌱 Seeds</a>
        <a href="cart.php">🛒 Cart</a>
        <a href="orders.php">📦 Orders</a>
        <a href="profile.php" style="background-color: #28a745;">👤 Profile</a>
        <a href="logout.php">🚪 Logout</a>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        <div class="profile-container">
            
            <!-- Profile Header -->
            <div class="profile-section">
                <div class="profile-header">
                    <h2>👤 Welcome, <?php echo htmlspecialchars($user['username']); ?>!</h2>
                    <p>Member since <?php echo date('F Y', strtotime($user['created_at'] ?? 'now')); ?></p>
                </div>
                
                <!-- Quick Actions -->
                <div class="profile-actions">
                    <a href="cart.php" class="btn">
                        🛒 View Cart
                    </a>
                    <a href="orders.php" class="btn btn-primary">
                        📦 My Orders
                    </a>
                    <a href="seeds.php" class="btn btn-outline">
                        🌱 Continue Shopping
                    </a>
                    <a href="#update-form" class="btn btn-secondary">
                        ✏️ Update Profile
                    </a>
                </div>
            </div>

            <!-- Profile Information -->
            <div class="profile-section">
                <h3 style="color: #2e7d32; margin-bottom: 1.5rem;">📋 Profile Information</h3>
                
                <div class="profile-info">
                    <div class="info-item">
                        <strong>Full Name</strong>
                        <?php echo htmlspecialchars($user['username']); ?>
                    </div>
                    <div class="info-item">
                        <strong>Email Address</strong>
                        <?php echo htmlspecialchars($user['email']); ?>
                    </div>
                    <div class="info-item">
                        <strong>Phone Number</strong>
                        <?php echo htmlspecialchars($user['phone']); ?>
                    </div>
                    <div class="info-item">
                        <strong>Account Type</strong>
                        <?php echo ucfirst($user['role'] ?? 'Customer'); ?>
                    </div>
                </div>
                
                <div class="info-item" style="grid-column: 1 / -1;">
                    <strong>Address</strong>
                    <?php echo htmlspecialchars($user['address']); ?>
                </div>
            </div>

            <!-- Update Profile Form -->
            <div class="profile-section" id="update-form">
                <h3 style="color: #2e7d32; margin-bottom: 1.5rem;">✏️ Update Profile</h3>
                
                <?php if ($success_message): ?>
                    <div class="success-message">
                        <strong>✅ Success!</strong> <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error_message): ?>
                    <div class="error-message">
                        <strong>❌ Error!</strong> <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="name">Full Name:</label>
                        <input type="text" id="name" name="name" required 
                               value="<?php echo htmlspecialchars($user['username']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone Number:</label>
                        <input type="tel" id="phone" name="phone" required 
                               value="<?php echo htmlspecialchars($user['phone']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Address:</label>
                        <textarea id="address" name="address" rows="3" required><?php echo htmlspecialchars($user['address']); ?></textarea>
                    </div>
                    
                    <div class="btn-group">
                        <button type="submit" name="update_profile" class="btn btn-large">
                            💾 Update Profile
                        </button>
                        <a href="profile.php" class="btn btn-secondary">
                             Cancel
                        </a>
                    </div>
                </form>
            </div>

        </div>
    </main>

    <!-- Footer -->
    <footer>
        <p>&copy; 2025 AgroMart. All rights reserved.</p>
        <p>Empowering Agriculture, Connecting Farmers</p>
    </footer>

<?php include __DIR__ . "/chatbot_widget.php"; ?>
</body>
</html>
