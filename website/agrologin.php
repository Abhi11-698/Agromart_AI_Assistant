<?php
session_start();
require_once 'config/database.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = "Please fill in all fields";
    } else {
        try {
            $conn = getDBConnection();
            
            $sql = "SELECT id, username, email, password FROM users WHERE email = ?";
            $stmt = $conn->prepare($sql);
            
            if (!$stmt) {
                $error = "Database prepare error: " . $conn->error;
            } else {
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows == 1) {
                    $user = $result->fetch_assoc();
                    
                    if (password_verify($password, $user['password'])) {
                        // Login successful
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_name'] = $user['username'];
                        $_SESSION['user_email'] = $user['email'];
                        
                        // Redirect to homepage
                        header("Location: index.php?login=success");
                        exit();
                    } else {
                        $error = "Invalid password";
                    }
                } else {
                    $error = "No account found with this email";
                }
                $stmt->close();
            }
            $conn->close();
        } catch (Exception $e) {
            $error = "Login failed: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - AgroMart</title>
    <link rel="stylesheet" href="allstyle.css">
    <style>
        body {
            background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c8 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        
        .login-wrapper {
            background: white;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            max-width: 400px;
            width: 100%;
        }
        
        .login-header {
            background: linear-gradient(135deg, #2e7d32 0%, #388e3c 100%);
            color: white;
            text-align: center;
            padding: 2rem 1rem;
        }
        
        .login-header h1 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            font-weight: bold;
        }
        
        .login-header p {
            opacity: 0.9;
            font-size: 1rem;
        }
        
        .form-container {
            padding: 2rem;
            margin: 0;
            box-shadow: none;
            border-radius: 0;
        }
        
        .form-container h2 {
            text-align: center;
            color: #2e7d32;
            margin-bottom: 1.5rem;
            font-size: 1.5rem;
        }
        
        .notification.error {
            background-color: #dc3545;
            color: white;
            padding: 0.8rem;
            border-radius: 6px;
            margin-bottom: 1rem;
            font-size: 0.9rem;
        }
        
        .back-link {
            text-align: center;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #e9ecef;
        }
        
        .back-link a {
            color: #28a745;
            text-decoration: none;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .back-link a:hover {
            text-decoration: underline;
        }
        
        .register-link {
            text-align: center;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #e9ecef;
        }
        
        .register-link a {
            color: #28a745;
            font-weight: bold;
            text-decoration: none;
            font-size: 1.1rem;
        }
        
        .register-link a:hover {
            text-decoration: underline;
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
    </style>
</head>
<body>

    <div class="login-wrapper">
        <!-- Login Header -->
        <div class="login-header">
            <h1>🌾 AgroMart</h1>
            <p>Sign in to your account</p>
        </div>
        
        <!-- Login Form -->
        <div class="form-container">
            <h2> Login</h2>
            
            <!-- Debug Information -->
            <?php if (!empty($_POST)): ?>
                <div class="debug-info">
                    <strong>Debug Info:</strong><br>
                    Form submitted: Yes<br>
                    Email: <?php echo htmlspecialchars($_POST['email'] ?? 'Not provided'); ?><br>
                    Password provided: <?php echo !empty($_POST['password']) ? 'Yes' : 'No'; ?><br>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="notification error">
                    <strong>❌ Login Failed:</strong><br>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="email">Email Address:</label>
                    <input type="email" id="email" name="email" required 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                           placeholder="Enter your email">
                </div>
                
                <div class="form-group">
                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password" required
                           placeholder="Enter your password">
                </div>
                
                <button type="submit" class="btn btn-full"> Login</button>
            </form>
            
            <!-- Register Link -->
            <div class="register-link">
                <p style="margin-bottom: 0.5rem; color: #666;">Don't have an account?</p>
                <a href="agroregister.php">📝 Create New Account</a>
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
