<?php
require_once 'config.php';

// Check if user is already logged in
if (isLoggedIn()) {
    redirect('dashboard.php');
}

// Check for success message
if (isset($_GET['msg']) && $_GET['msg'] === 'registered') {
    $success_message = "Registration successful! Please login with your credentials.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - AI Face Recognition Attendance System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/auth.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo">
                <h2><a href="index.php" style="text-decoration: none; color: inherit;">AI Attendance</a></h2>
            </div>
            <ul class="nav-menu">
                <li><a href="index.php" class="nav-link">Home</a></li>
                <li><a href="about.php" class="nav-link">About</a></li>
                <li><a href="contact.php" class="nav-link">Contact</a></li>
                <li><a href="login.php" class="nav-link">Login</a></li>
            </ul>
            <button class="cta-button" onclick="window.location.href='index.php'">Get Started</button>
            <div class="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>

    <!-- Success Message -->
    <?php if (isset($success_message)): ?>
        <div class="alert alert-success" style="text-align: center; margin: 20px auto; max-width: 600px;">
            <?php echo htmlspecialchars($success_message); ?>
        </div>
    <?php endif; ?>

    <!-- Register Section -->
    <section class="auth-section">
        <div class="auth-container">
            <div class="auth-content">
                <div class="auth-left">
                    <div class="auth-info">
                        <h1>Join the Future</h1>
                        <p>Create your account and experience AI-powered attendance management</p>
                        
                        <div class="feature-list">
                            <div class="feature-item">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                                    <circle cx="12" cy="12" r="10" stroke="#6366F1" stroke-width="2"/>
                                    <path d="M8 12L11 15L16 9" stroke="#6366F1" stroke-width="2"/>
                                </svg>
                                <span>Free Account Setup</span>
                            </div>
                            <div class="feature-item">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                                    <circle cx="12" cy="12" r="10" stroke="#6366F1" stroke-width="2"/>
                                    <path d="M8 12L11 15L16 9" stroke="#6366F1" stroke-width="2"/>
                                </svg>
                                <span>Face Recognition Setup</span>
                            </div>
                            <div class="feature-item">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                                    <circle cx="12" cy="12" r="10" stroke="#6366F1" stroke-width="2"/>
                                    <path d="M8 12L11 15L16 9" stroke="#6366F1" stroke-width="2"/>
                                </svg>
                                <span>Instant Attendance Tracking</span>
                            </div>
                            <div class="feature-item">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                                    <circle cx="12" cy="12" r="10" stroke="#6366F1" stroke-width="2"/>
                                    <path d="M8 12L11 15L16 9" stroke="#6366F1" stroke-width="2"/>
                                </svg>
                                <span>Advanced Analytics</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="auth-right">
                    <div class="auth-form-container">
                        <h2>Create Account</h2>
                        <p class="auth-subtitle">Join thousands of institutions using AI for attendance</p>
                        
                        <form class="auth-form" id="registerForm" method="POST" action="register_handler.php" onsubmit="return true;">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="firstName">First Name</label>
                                    <input type="text" id="firstName" name="firstName" required placeholder="John">
                                </div>
                                <div class="form-group">
                                    <label for="lastName">Last Name</label>
                                    <input type="text" id="lastName" name="lastName" required placeholder="Doe">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email Address</label>
                                <input type="email" id="email" name="email" required placeholder="john.doe@example.com">
                            </div>
                            
                            <div class="form-group">
                                <label for="phone">Phone Number</label>
                                <input type="tel" id="phone" name="phone" required placeholder="+1 (555) 123-4567">
                            </div>
                            
                            <div class="form-group">
                                <label for="institution">Institution/Organization</label>
                                <input type="text" id="institution" name="institution" required placeholder="University/Company Name">
                            </div>
                            
                            <div class="form-group">
                                <label for="password">Password</label>
                                <input type="password" id="password" name="password" required placeholder="Create a strong password" autocomplete="new-password">
                                <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke="#9CA3AF" stroke-width="2"/>
                                        <circle cx="12" cy="12" r="3" stroke="#9CA3AF" stroke-width="2"/>
                                    </svg>
                                </button>
                            </div>
                            
                            <div class="form-group">
                                <label for="confirmPassword">Confirm Password</label>
                                <input type="password" id="confirmPassword" name="confirmPassword" required placeholder="Confirm your password" autocomplete="new-password">
                                <button type="button" class="password-toggle" onclick="togglePassword('confirmPassword')">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke="#9CA3AF" stroke-width="2"/>
                                        <circle cx="12" cy="12" r="3" stroke="#9CA3AF" stroke-width="2"/>
                                    </svg>
                                </button>
                            </div>
                            
                            <div class="form-group">
                                <label for="userType">Account Type</label>
                                <select id="userType" name="userType" required>
                                    <option value="">Select Account Type</option>
                                    <option value="student">Student</option>
                                    <option value="teacher">Teacher/Instructor</option>
                                    <option value="admin">Administrator</option>
                                </select>
                            </div>
                            
                            <div class="form-options">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="terms" required>
                                    <span class="checkmark"></span>
                                    I agree to the <a href="#" class="link">Terms of Service</a> and <a href="#" class="link">Privacy Policy</a>
                                </label>
                            </div>
                            
                            <button type="submit" class="auth-button">Create Account</button>
                            
                            <div class="auth-divider">
                                <span>or sign up with</span>
                            </div>
                            
                            <div class="social-login">
                                <button type="button" class="social-button google">
                                    <svg width="20" height="20" viewBox="0 0 24 24">
                                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                                    </svg>
                                    Google
                                </button>
                            </div>
                        </form>
                        
                        <div class="auth-footer">
                            <p>Already have an account? <a href="login.php">Sign In</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>AI Attendance</h3>
                    <p>Revolutionizing attendance management with artificial intelligence</p>
                </div>
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="about.php">About</a></li>
                        <li><a href="contact.php">Contact</a></li>
                        <li><a href="login.php">Login</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Support</h4>
                    <ul>
                        <li><a href="#">Help Center</a></li>
                        <li><a href="#">Privacy Policy</a></li>
                        <li><a href="#">Terms of Service</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2026 AI Face Recognition Attendance System. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="js/script.js"></script>
    <script src="js/auth.js"></script>
</body>
</html>
