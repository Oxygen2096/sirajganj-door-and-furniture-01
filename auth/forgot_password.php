<?php
require_once '../config/config.php';

// Redirect if already logged in
if (is_logged_in()) {
    redirect('index.php');
}

$error = '';
$success = '';

// Process forgot password form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize_input($_POST['email']);
    
    // Validate input
    if (empty($email)) {
        $error = 'Please enter your email address';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address';
    } else {
        // Check if email exists
        $query = "SELECT id, name FROM users WHERE email = :email AND status = 'active'";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Generate reset token
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Store token in database
            $query = "INSERT INTO password_resets (email, token, expires_at) VALUES (:email, :token, :expires_at)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':token', $token);
            $stmt->bindParam(':expires_at', $expires);
            
            if ($stmt->execute()) {
                // Send reset email
                $reset_link = SITE_URL . 'auth/reset_password.php?token=' . $token;
                $subject = 'Password Reset - Sirajganj Door and Furniture';
                $message = "
                    <h2>Password Reset Request</h2>
                    <p>Hi {$user['name']},</p>
                    <p>You requested to reset your password. Click the link below to reset your password:</p>
                    <p><a href='$reset_link' style='background: var(--primary-color); color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Reset Password</a></p>
                    <p>Or copy and paste this link in your browser:</p>
                    <p>$reset_link</p>
                    <p>This link will expire in 1 hour.</p>
                    <p>If you didn't request this, please ignore this email.</p>
                    <p>Best regards,<br>Sirajganj Door and Furniture Team</p>
                ";
                
                if (send_email($email, $subject, $message)) {
                    $success = 'Password reset link has been sent to your email address.';
                } else {
                    $error = 'Failed to send reset email. Please try again.';
                }
            } else {
                $error = 'Failed to generate reset token. Please try again.';
            }
        } else {
            // Don't reveal if email exists or not for security
            $success = 'If an account with that email exists, a password reset link has been sent.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Sirajganj Door and Furniture</title>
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
                                <i class="fas fa-key"></i> Forgot Password
                            </h2>
                            <p style="margin: 0.5rem 0 0; opacity: 0.9;">Reset your password</p>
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
                                            <i class="fas fa-sign-in-alt"></i> Back to Login
                                        </a>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!$success): ?>
                            <p style="margin-bottom: 1.5rem; color: var(--text-color);">
                                Enter your email address below and we'll send you a link to reset your password.
                            </p>
                            
                            <form method="POST" id="forgotForm" onsubmit="return validateForm('forgotForm')">
                                <div class="form-group">
                                    <label for="email" class="form-label">
                                        <i class="fas fa-envelope"></i> Email Address
                                    </label>
                                    <input type="email" id="email" name="email" class="form-control" 
                                           placeholder="Enter your email address" required>
                                </div>
                                
                                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.75rem; font-size: 1.1rem;">
                                    <i class="fas fa-paper-plane"></i> Send Reset Link
                                </button>
                            </form>
                            
                            <div style="text-align: center; margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #eee;">
                                <p style="margin: 0; color: var(--text-color);">
                                    Remember your password? 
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
        // Additional form validation for forgot password
        document.getElementById('forgotForm')?.addEventListener('submit', function(e) {
            const email = document.getElementById('email').value;
            
            if (!validateEmail(email)) {
                showError(document.getElementById('email'), 'Please enter a valid email address');
                e.preventDefault();
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>
