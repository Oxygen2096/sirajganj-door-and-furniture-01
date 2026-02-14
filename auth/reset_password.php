<?php
require_once '../config/config.php';

// Redirect if already logged in
if (is_logged_in()) {
    redirect('index.php');
}

$error = '';
$success = '';
$token = $_GET['token'] ?? '';

// Validate token
if (empty($token)) {
    $error = 'Invalid reset token';
} else {
    // Check if token exists and is valid
    $query = "SELECT email FROM password_resets WHERE token = :token AND expires_at > NOW()";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':token', $token);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        $error = 'Invalid or expired reset token';
    } else {
        $email = $stmt->fetch(PDO::FETCH_ASSOC)['email'];
    }
}

// Process reset password form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate input
    if (empty($password) || empty($confirm_password)) {
        $error = 'Please fill in all fields';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        // Update password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $query = "UPDATE users SET password = :password WHERE email = :email";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':password', $hashed_password);
        $stmt->bindParam(':email', $email);
        
        if ($stmt->execute()) {
            // Delete used token
            $query = "DELETE FROM password_resets WHERE token = :token";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':token', $token);
            $stmt->execute();
            
            $success = 'Password reset successfully! You can now login with your new password.';
        } else {
            $error = 'Failed to reset password. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Sirajganj Door and Furniture</title>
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
                                <i class="fas fa-key"></i> Reset Password
                            </h2>
                            <p style="margin: 0.5rem 0 0; opacity: 0.9;">Create your new password</p>
                        </div>
                        
                        <div class="card-body" style="padding: 2rem;">
                            <?php if ($error): ?>
                                <div class="alert alert-danger">
                                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                                    <?php if (strpos($error, 'token') !== false): ?>
                                    <div style="margin-top: 1rem;">
                                        <a href="forgot_password.php" class="btn btn-primary">
                                            <i class="fas fa-arrow-left"></i> Request New Reset Link
                                        </a>
                                    </div>
                                    <?php endif; ?>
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
                            
                            <?php if (!$error && !$success): ?>
                            <form method="POST" id="resetForm" onsubmit="return validateForm('resetForm')">
                                <div class="form-group">
                                    <label for="password" class="form-label">
                                        <i class="fas fa-lock"></i> New Password
                                    </label>
                                    <input type="password" id="password" name="password" class="form-control" 
                                           placeholder="Enter your new password" required>
                                    <small style="color: #666; font-size: 0.875rem;">Minimum 6 characters</small>
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirm_password" class="form-label">
                                        <i class="fas fa-lock"></i> Confirm New Password
                                    </label>
                                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                                           placeholder="Confirm your new password" required>
                                </div>
                                
                                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.75rem; font-size: 1.1rem;">
                                    <i class="fas fa-save"></i> Reset Password
                                </button>
                            </form>
                            
                            <div style="text-align: center; margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #eee;">
                                <p style="margin: 0; color: var(--text-color);">
                                    <a href="login.php" style="color: var(--accent-color); text-decoration: none;">
                                        <i class="fas fa-arrow-left"></i> Back to Login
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
        // Additional form validation for reset password
        document.getElementById('resetForm')?.addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirm_password = document.getElementById('confirm_password').value;
            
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
