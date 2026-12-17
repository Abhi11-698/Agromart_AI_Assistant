<?php
session_start();
require_once 'config/database.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

$success_message = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get and sanitize form data
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Basic validation
    if (empty($name) || strlen($name) < 2) {
        $errors[] = "Name must be at least 2 characters long";
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address";
    }
    
    if (empty($phone) || strlen($phone) < 10) {
        $errors[] = "Please enter a valid phone number";
    }
    
    if (empty($address) || strlen($address) < 5) {
        $errors[] = "Please enter a complete address";
    }
    
    if (empty($password) || strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    // If no validation errors, proceed with registration
    if (empty($errors)) {
        try {
            $conn = getDBConnection();
            
            // Check if email already exists
            $check_sql = "SELECT id FROM users WHERE email = ?";
            $check_stmt = $conn->prepare($check_sql);
            
            if (!$check_stmt) {
                $errors[] = "Database prepare error: " . $conn->error;
            } else {
                $check_stmt->bind_param("s", $email);
                $check_stmt->execute();
                $result = $check_stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $errors[] = "Email already exists. Please use a different email.";
                } else {
                    // Hash password and insert user
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    // Use 'name' field instead of 'username' to match your table structure
                    $insert_sql = "INSERT INTO users (username, email, phone, address, password) VALUES (?, ?, ?, ?, ?)";
                    $insert_stmt = $conn->prepare($insert_sql);
                    
                    if (!$insert_stmt) {
                        $errors[] = "Database prepare error: " . $conn->error;
                    } else {
                        $insert_stmt->bind_param("sssss", $name, $email, $phone, $address, $hashed_password);
                        
                        if ($insert_stmt->execute()) {
                            // Registration successful - set session and redirect
                            $_SESSION['user_id'] = $conn->insert_id;
                            $_SESSION['user_name'] = $name;
                            $_SESSION['user_email'] = $email;
                            
                            // Redirect immediately
                            header("Location: agrologin.php?registered=1");
                            exit();
                        } else {
                            $errors[] = "Registration failed: " . $insert_stmt->error;
                        }
                        $insert_stmt->close();
                    }
                }
                $check_stmt->close();
            }
            $conn->close();
        } catch (Exception $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - AgroMart</title>
    <link rel="stylesheet" href="allstyle.css">
    <style>
        body {
            background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c8 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0.5rem;
            margin: 0;
        }
        
        .register-wrapper {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            max-width: 420px;
            width: 100%;
            margin: 0.5rem 0;
            max-height: 95vh;
            overflow-y: auto;
        }
        
        .register-header {
            background: linear-gradient(135deg, #2e7d32 0%, #388e3c 100%);
            color: white;
            text-align: center;
            padding: 1.5rem 1rem;
        }
        
        .register-header h1 {
            font-size: 1.6rem;
            margin-bottom: 0.3rem;
            font-weight: bold;
        }
        
        .register-header p {
            opacity: 0.9;
            font-size: 0.9rem;
            margin: 0;
        }
        
        .form-container {
            padding: 1.5rem;
            margin: 0;
            box-shadow: none;
            border-radius: 0;
            max-width: none;
        }
        
        .form-container h2 {
            text-align: center;
            color: #2e7d32;
            margin-bottom: 1rem;
            font-size: 1.3rem;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.3rem;
            color: #333;
            font-weight: 500;
            font-size: 0.9rem;
        }
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 0.6rem;
            border: 2px solid #e9ecef;
            border-radius: 6px;
            font-size: 0.9rem;
            transition: border-color 0.3s ease;
            box-sizing: border-box;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #28a745;
            box-shadow: 0 0 0 2px rgba(40, 167, 69, 0.1);
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 60px;
            max-height: 80px;
        }
        
        .btn {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border: none;
            padding: 0.7rem 1.5rem;
            border-radius: 20px;
            cursor: pointer;
            font-size: 0.95rem;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            width: 100%;
        }
        
        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
        }
        
        .notification.error {
            background-color: #dc3545;
            color: white;
            padding: 0.7rem;
            border-radius: 6px;
            margin-bottom: 1rem;
            font-size: 0.85rem;
            line-height: 1.3;
        }
        
        .login-link {
            text-align: center;
            margin-top: 1rem;
            padding-top: 0.8rem;
            border-top: 1px solid #e9ecef;
        }
        
        .login-link p {
            margin-bottom: 0.3rem;
            color: #666;
            font-size: 0.85rem;
        }
        
        .login-link a {
            color: #28a745;
            font-weight: bold;
            text-decoration: none;
            font-size: 0.95rem;
        }
        
        .login-link a:hover {
            text-decoration: underline;
        }
        
        .back-link {
            text-align: center;
            margin-top: 0.8rem;
            padding-top: 0.8rem;
            border-top: 1px solid #e9ecef;
        }
        
        .back-link a {
            color: #666;
            text-decoration: none;
            font-size: 0.8rem;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }
        
        .back-link a:hover {
            color: #28a745;
            text-decoration: underline;
        }
        
        .form-row {
            display: flex;
            gap: 0.8rem;
        }
        
        .form-row .form-group {
            flex: 1;
        }
        
        .debug-info {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 1rem;
            margin-bottom: 1rem;
            font-size: 0.8rem;
            color: #495057;
        }
        
        @media (max-width: 480px) {
            body {
                padding: 0.2rem;
            }
            
            .register-wrapper {
                max-width: 100%;
                margin: 0.2rem 0;
                border-radius: 10px;
            }
            
            .form-container {
                padding: 1rem;
            }
            
            .register-header {
                padding: 1rem;
            }
            
            .register-header h1 {
                font-size: 1.4rem;
            }
            
            .form-row {
                flex-direction: column;
                gap: 0.5rem;
            }
        }
    </style>
</head>
<body>

    <div class="register-wrapper">
        <!-- Register Header -->
        <div class="register-header">
            <h1>🌾 AgroMart</h1>
            <p>Create your account</p>
        </div>
        
        <!-- Register Form -->
        <div class="form-container">
            <h2> Register</h2>
            
            <!-- Debug Information -->
            <?php if (!empty($_POST)): ?>
                <div class="debug-info">
                    <strong>Debug Info:</strong><br>
                    Form submitted: Yes<br>
                    Errors count: <?php echo count($errors); ?><br>
                    <?php if (!empty($errors)): ?>
                        Validation errors found<br>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($errors)): ?>
                <div class="notification error">
                    <strong>❌ Please fix the following errors:</strong><br>
                    <?php foreach ($errors as $error): ?>
                        • <?php echo htmlspecialchars($error); ?><br>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="name">Full Name:</label>
                    <input type="text" id="name" name="name" required 
                           value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>"
                           placeholder="Enter your full name">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" required 
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                               placeholder="Your email">
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone:</label>
                        <input type="tel" id="phone" name="phone" required 
                               value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>"
                               placeholder="Phone number">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="address">Address:</label>
                    <textarea id="address" name="address" required rows="2" 
                              placeholder="Your complete address"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Password:</label>
                        <input type="password" id="password" name="password" required
                               placeholder="Min 6 characters">
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm:</label>
                        <input type="password" id="confirm_password" name="confirm_password" required
                               placeholder="Confirm password">
                    </div>
                </div>
                
                <button type="submit" class="btn"> Create Account</button>
            </form>
            
            <!-- Login Link -->
            <div class="login-link">
                <p>Already have an account?</p>
                <a href="agrologin.php"> Login Here</a>
            </div>
            
            <!-- Back to Home -->
            <div class="back-link">
                <a href="index.php">← Back to Home</a>
            </div>
        </div>
    </div>

<?php include __DIR__ . "/chatbot_widget.php"; ?>
</body>
</html>
