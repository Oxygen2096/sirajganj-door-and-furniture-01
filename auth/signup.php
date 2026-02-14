<?php
require_once '../config/config.php';

// Redirect if already logged in
if (is_logged_in()) {
    redirect('index.php');
}

$error = '';
$success = '';

// Process registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize_input($_POST['name']);
    $email = sanitize_input($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = sanitize_input($_POST['phone'] ?? '');
    
    // Validate input
    if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'Please fill in all required fields';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        // Check if email already exists
        $query = "SELECT id FROM users WHERE email = :email";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $error = 'Email address already exists';
        } else {
            // Create new user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $query = "INSERT INTO users (name, email, password, phone) VALUES (:name, :email, :password, :phone)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':password', $hashed_password);
            $stmt->bindParam(':phone', $phone);
            
            if ($stmt->execute()) {
                $success = 'Account created successfully! You can now login.';
                
                // Send welcome email (optional)
                $subject = 'Welcome to Sirajganj Door and Furniture';
                $message = "
                    <h2>Welcome to Sirajganj Door and Furniture!</h2>
                    <p>Hi $name,</p>
                    <p>Thank you for creating an account with us. You can now browse our products and make purchases.</p>
                    <p>If you have any questions, feel free to contact our support team.</p>
                    <p>Best regards,<br>Sirajganj Door and Furniture Team</p>
                ";
                // send_email($email, $subject, $message);
            } else {
                $error = 'Failed to create account. Please try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - Sirajganj Door and Furniture</title>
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
                                <i class="fas fa-user-plus"></i> Sign Up
                            </h2>
                            <p style="margin: 0.5rem 0 0; opacity: 0.9;">Create your account</p>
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
                                    <div style="margin-top: 1rem;">
                                        <a href="login.php" class="btn btn-primary">
                                            <i class="fas fa-sign-in-alt"></i> Go to Login
                                        </a>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!$success): ?>
                            <form method="POST" id="signupForm" onsubmit="return validateForm('signupForm')">
                                <div class="form-group">
                                    <label for="name" class="form-label">
                                        <i class="fas fa-user"></i> Full Name
                                    </label>
                                    <input type="text" id="name" name="name" class="form-control" 
                                           placeholder="Enter your full name" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="email" class="form-label">
                                        <i class="fas fa-envelope"></i> Email Address
                                    </label>
                                    <input type="email" id="email" name="email" class="form-control" 
                                           placeholder="Enter your email" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="phone" class="form-label">
                                        <i class="fas fa-phone"></i> Phone Number (Optional)
                                    </label>
                                    <input type="tel" id="phone" name="phone" class="form-control" 
                                           placeholder="+880 1234-567890">
                                </div>
                                
                                <div class="form-group">
                                    <label for="password" class="form-label">
                                        <i class="fas fa-lock"></i> Password
                                    </label>
                                    <input type="password" id="password" name="password" class="form-control" 
                                           placeholder="Enter your password" required>
                                    <small style="color: #666; font-size: 0.875rem;">Minimum 6 characters</small>
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirm_password" class="form-label">
                                        <i class="fas fa-lock"></i> Confirm Password
                                    </label>
                                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                                           placeholder="Confirm your password" required>
                                </div>
                                
                                <div class="form-group">
                                    <label style="display: flex; align-items: center; cursor: pointer;">
                                        <input type="checkbox" name="terms" required style="margin-right: 0.5rem;">
                                        I agree to the <a href="../terms.php" style="color: var(--accent-color);">Terms and Conditions</a>
                                    </label>
                                </div>
                                
                                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.75rem; font-size: 1.1rem;">
                                    <i class="fas fa-user-plus"></i> Create Account
                                </button>
                            </form>
                            
                            <div style="text-align: center; margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #eee;">
                                <p style="margin: 0; color: var(--text-color);">
                                    Already have an account? 
                                    <a href="login.php" style="color: var(--accent-color); text-decoration: none; font-weight: 500;">
                                        Login here
                                    </a>
                                </p>
                            </div>
                            <?php endif; ?>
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
        // Additional form validation for signup
        document.getElementById('signupForm')?.addEventListener('submit', function(e) {
            const name = document.getElementById('name').value;
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const confirm_password = document.getElementById('confirm_password').value;
            
            if (name.length < 2) {
                showError(document.getElementById('name'), 'Name must be at least 2 characters');
                e.preventDefault();
                return false;
            }
            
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
            
            if (password !== confirm_password) {
                showError(document.getElementById('confirm_password'), 'Passwords do not match');
                e.preventDefault();
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>
