<?php
require_once '../config/config.php';

// Redirect if already logged in
if (is_logged_in()) {
    redirect('index.php');
}

$error = '';
$success = '';

// Process login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize_input($_POST['email']);
    $password = $_POST['password'];
    
    // Validate input
    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address';
    } else {
        // Check user credentials
        $query = "SELECT id, name, email, password, role, status FROM users WHERE email = :email";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Verify password
            if (password_verify($password, $user['password'])) {
                // Check if user is active
                if ($user['status'] === 'active') {
                    // Set session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role'] = $user['role'];
                    
                    // Redirect based on role
                    if ($user['role'] === 'admin' || $user['role'] === 'super_admin') {
                        redirect('admin/dashboard.php');
                    } else {
                        redirect('../index.php');
                    }
                } else {
                    $error = 'Your account has been blocked. Please contact support.';
                }
            } else {
                $error = 'Invalid email or password';
            }
        } else {
            $error = 'Invalid email or password';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sirajganj Door and Furniture</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <nav class="navbar">
                <a href="../index.php" class="logo">
                    <i class="fas fa-door-open"></i> Sirajganj Furniture
                </a>
                <button class="mobile-menu-toggle" id="mobileMenuToggle">
                    <i class="fas fa-bars"></i>
                </button>
            </nav>
        </div>
    </header>

    <main class="main" style="min-height: calc(100vh - 200px); display: flex; align-items: center; padding: 2rem 0;">
        <div class="container">
            <div class="row" style="max-width: 400px; margin: 0 auto;">
                <div class="col-12">
                    <div class="card" style="background: var(--card-bg, white); border-radius: var(--border-radius); box-shadow: 0 10px 30px rgba(0,0,0,0.1); overflow: hidden;">
                        <div class="card-header" style="background: var(--primary-color); color: white; padding: 2rem; text-align: center;">
                            <h2 style="margin: 0; font-size: 1.8rem;">
                                <i class="fas fa-sign-in-alt"></i> Login
                            </h2>
                            <p style="margin: 0.5rem 0 0; opacity: 0.9;">Welcome back!</p>
                        </div>
                        
                        <div class="card-body" style="padding: 2rem;">
                            <?php if ($error): ?>
                                <div class="alert alert-danger">
                                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($success): ?>
                                <div class="alert alert-success">
                                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                                </div>
                            <?php endif; ?>
                            
                            <form method="POST" id="loginForm" onsubmit="return validateForm('loginForm')">
                                <div class="form-group">
                                    <label for="email" class="form-label">
                                        <i class="fas fa-envelope"></i> Email Address
                                    </label>
                                    <input type="email" id="email" name="email" class="form-control" 
                                           placeholder="Enter your email" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="password" class="form-label">
                                        <i class="fas fa-lock"></i> Password
                                    </label>
                                    <input type="password" id="password" name="password" class="form-control" 
                                           placeholder="Enter your password" required>
                                </div>
                                
                                <div class="form-group" style="display: flex; justify-content: space-between; align-items: center;">
                                    <label style="display: flex; align-items: center; cursor: pointer;">
                                        <input type="checkbox" name="remember" style="margin-right: 0.5rem;">
                                        Remember me
                                    </label>
                                    <a href="forgot_password.php" style="color: var(--accent-color); text-decoration: none;">
                                        Forgot Password?
                                    </a>
                                </div>
                                
                                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.75rem; font-size: 1.1rem;">
                                    <i class="fas fa-sign-in-alt"></i> Login
                                </button>
                            </form>
                            
                            <div style="text-align: center; margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #eee;">
                                <p style="margin: 0; color: var(--text-color);">
                                    Don't have an account? 
                                    <a href="signup.php" style="color: var(--accent-color); text-decoration: none; font-weight: 500;">
                                        Sign up here
                                    </a>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Mobile Bottom Navigation -->
    <nav class="bottom-nav">
        <ul class="bottom-nav-items">
            <li class="bottom-nav-item">
                <a href="../index.php">
                    <i class="fas fa-home"></i>
                    <span>Home</span>
                </a>
            </li>
            <li class="bottom-nav-item">
                <a href="../products.php">
                    <i class="fas fa-box"></i>
                    <span>Products</span>
                </a>
            </li>
            <li class="bottom-nav-item">
                <a href="#" onclick="toggleCart(); return false;">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Cart</span>
                </a>
            </li>
            <li class="bottom-nav-item">
                <a href="profile.php">
                    <i class="fas fa-user"></i>
                    <span>Profile</span>
                </a>
            </li>
        </ul>
    </nav>

    <script src="../assets/js/script.js"></script>
    <script>
        // Additional form validation for login
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            
            if (!validateEmail(email)) {
                showError(document.getElementById('email'), 'Please enter a valid email address');
                e.preventDefault();
                return false;
            }
            
            if (password.length < 6) {
                showError(document.getElementById('password'), 'Password must be at least 6 characters');
                e.preventDefault();
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>
