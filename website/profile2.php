<?php
session_start();
require_once 'config/database.php';

if (!isLoggedIn()) {
    header("Location: agrologin.php");
    exit();
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitizeInput($_POST['username']);
    $email = sanitizeInput($_POST['email']);
    $phone = sanitizeInput($_POST['phone']);
    $address = sanitizeInput($_POST['address']);
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    $errors = [];
    
    // Validate input
    if (empty($username)) $errors[] = "Username is required";
    if (empty($email)) $errors[] = "Email is required";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format";
    
    // Check if email is already taken by another user
    $email_check_sql = "SELECT id FROM users WHERE email = ? AND id != ?";
    $email_stmt = $conn->prepare($email_check_sql);
    $email_stmt->bind_param("si", $email, $user_id);
    $email_stmt->execute();
    if ($email_stmt->get_result()->num_rows > 0) {
        $errors[] = "Email is already taken";
    }
    
    // Password validation if changing password
    if (!empty($new_password)) {
        if (empty($current_password)) {
            $errors[] = "Current password is required to change password";
        } else {
            // Verify current password
            $pass_check_sql = "SELECT password FROM users WHERE id = ?";
            $pass_stmt = $conn->prepare($pass_check_sql);
            $pass_stmt->bind_param("i", $user_id);
            $pass_stmt->execute();
            $pass_result = $pass_stmt->get_result();
            $user_data = $pass_result->fetch_assoc();
            
            if (!password_verify($current_password, $user_data['password']) && $current_password !== $user_data['password']) {
                $errors[] = "Current password is incorrect";
            }
        }
        
        if ($new_password !== $confirm_password) {
            $errors[] = "New passwords do not match";
        }
        
        if (strlen($new_password) < 6) {
            $errors[] = "New password must be at least 6 characters";
        }
    }
    
    if (empty($errors)) {
        // Update profile
        if (!empty($new_password)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_sql = "UPDATE users SET username = ?, email = ?, phone = ?, address = ?, password = ? WHERE id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("sssssi", $username, $email, $phone, $address, $hashed_password, $user_id);
        } else {
            $update_sql = "UPDATE users SET username = ?, email = ?, phone = ?, address = ? WHERE id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("ssssi", $username, $email, $phone, $address, $user_id);
        }
        
        if ($update_stmt->execute()) {
            $_SESSION['username'] = $username;
            $_SESSION['email'] = $email;
            $success = "Profile updated successfully!";
        } else {
            $errors[] = "Error updating profile";
        }
    }
}

// Get current user data
$user = getCurrentUser();

// Get user statistics
$stats_sql = "SELECT 
                (SELECT COUNT(*) FROM orders WHERE user_id = ?) as total_orders,
                (SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE user_id = ?) as total_spent,
                (SELECT COUNT(*) FROM cart WHERE user_id = ?) as cart_items,
                (SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'pending') as pending_orders";
$stats_stmt = $conn->prepare($stats_sql);
$stats_stmt->bind_param("iiii", $user_id, $user_id, $user_id, $user_id);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();

// Get recent orders
$recent_orders_sql = "SELECT id, total_amount, status, order_date FROM orders WHERE user_id = ? ORDER BY order_date DESC LIMIT 3";
$recent_stmt = $conn->prepare($recent_orders_sql);
$recent_stmt->bind_param("i", $user_id);
$recent_stmt->execute();
$recent_orders = $recent_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - AgroMart</title>
    <link rel="stylesheet" href="allstyle.css">
    <style>
        .profile-container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
        }
        .profile-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }
        .profile-section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .profile-section h2 {
            margin-top: 0;
            color: #333;
            border-bottom: 2px solid #28a745;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #555;
        }
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
        }
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        .password-section {
            border-top: 1px solid #eee;
            padding-top: 25px;
            margin-top: 25px;
        }
        .password-section h3 {
            color: #666;
            margin-bottom: 20px;
        }
        .btn-group {
            text-align: center;
            margin-top: 30px;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            text-align: center;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            border: 1px solid #e9ecef;
        }
        .stat-number {
            font-size: 28px;
            font-weight: bold;
            color: #28a745;
            margin-bottom: 8px;
        }
        .stat-label {
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .recent-orders {
            margin-top: 30px;
        }
        .order-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        .order-item:last-child {
            border-bottom: none;
        }
        .order-status {
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-pending { background-color: #fff3cd; color: #856404; }
        .status-processing { background-color: #cce5ff; color: #004085; }
        .status-shipped { background-color: #d4edda; color: #155724; }
        .status-delivered { background-color: #d1ecf1; color: #0c5460; }
        .status-cancelled { background-color: #f8d7da; color: #721c24; }
        .user-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background-color: #28a745;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 40px;
            font-weight: bold;
            margin: 0 auto 25px;
        }
        @media (max-width: 768px) {
            .profile-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<header>
    <h1>My Profile</h1>
    <p>Manage your account information and settings</p>
</header>

<nav class="navigation">
    <a href="index.php">🏠 Home</a>
    <a href="products.php">🛍️ Products</a>
    <a href="cart.php">🛒 Cart</a>
    <a href="orders.php">📦 Orders</a>
    <a href="profile.php" style="color: #28a745;">👤 Profile</a>
    <a href="logout.php">🚪 Logout</a>
</nav>

<div class="profile-container">
    <!-- Messages -->
    <?php if (isset($success)): ?>
        <div class="success-message">✅ <?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if (!empty($errors)): ?>
        <div class="error-message">
            ❌ Please fix the following errors:<br>
            <?php foreach ($errors as $error): ?>
                • <?php echo $error; ?><br>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="profile-grid">
        <!-- Profile Information -->
        <div class="profile-section">
            <h2>👤 Personal Information</h2>
            
            <!-- User Avatar -->
            <div class="user-avatar">
                <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label for="username">Full Name</label>
                    <input type="text" id="username" name="username" 
                           value="<?php echo htmlspecialchars($user['username']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" 
                           value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" 
                           value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" 
                           placeholder="Enter your phone number">
                </div>
                
                <div class="form-group">
                    <label for="address">Complete Address</label>
                    <textarea id="address" name="address" 
                              placeholder="Enter your complete address"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                </div>
                
                <div class="password-section">
                    <h3>🔒 Change Password (Optional)</h3>
                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <input type="password" id="current_password" name="current_password" 
                               placeholder="Enter current password">
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" 
                               placeholder="Enter new password (min 6 characters)">
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" 
                               placeholder="Confirm new password">
                    </div>
                </div>
                
                <div class="btn-group">
                    <button type="submit" class="btn-small btn-success">💾 Update Profile</button>
                </div>
            </form>
        </div>
        
        <!-- Account Statistics & Recent Activity -->
        <div class="profile-section">
            <h2>📊 Account Overview</h2>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_orders']; ?></div>
                    <div class="stat-label">Total Orders</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">₹<?php echo number_format($stats['total_spent'], 0); ?></div>
                    <div class="stat-label">Total Spent</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['cart_items']; ?></div>
                    <div class="stat-label">Cart Items</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['pending_orders']; ?></div>
                    <div class="stat-label">Pending Orders</div>
                </div>
            </div>
            
            <div class="recent-orders">
                <h3>📦 Recent Orders</h3>
                <?php if ($recent_orders->num_rows > 0): ?>
                    <?php while ($order = $recent_orders->fetch_assoc()): ?>
                        <div class="order-item">
                            <div>
                                <strong>Order #<?php echo $order['id']; ?></strong><br>
                                <small><?php echo date('M j, Y', strtotime($order['order_date'])); ?></small>
                            </div>
                            <div style="text-align: right;">
                                <div class="order-status status-<?php echo $order['status']; ?>">
                                    <?php echo ucfirst($order['status']); ?>
                                </div>
                                <strong>₹<?php echo number_format($order['total_amount'], 2); ?></strong>
                            </div>
                        </div>
                    <?php endwhile; ?>
                    <div style="text-align: center; margin-top: 20px;">
                        <a href="orders.php" class="btn-small btn-secondary">View All Orders</a>
                    </div>
                <?php else: ?>
                    <p style="text-align: center; color: #666; padding: 30px;">
                        No orders yet. <a href="products.php">Start shopping!</a>
                    </p>
                <?php endif; ?>
            </div>
            
            <div style="margin-top: 40px; text-align: center;">
                <h3>🛒 Quick Actions</h3>
                <div class="btn-group">
                    <a href="cart.php" class="btn-small btn-success">View Cart</a>
                    <a href="orders.php" class="btn-small btn-secondary">My Orders</a>
                    <a href="products.php" class="btn-small btn-secondary">Continue Shopping</a>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>