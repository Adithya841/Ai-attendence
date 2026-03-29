<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']) ? true : false;
    
    $errors = [];
    
    // Validation
    if (empty($email)) {
        $errors[] = "Email is required";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required";
    }
    
    if (!validateEmail($email)) {
        $errors[] = "Please enter a valid email address";
    }
    
    if (empty($errors)) {
        try {
            // Check if user exists
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && verifyPassword($password, $user['password'])) {
                // Password is correct, create session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                $_SESSION['user_type'] = $user['user_type'];
                $_SESSION['is_admin'] = $user['is_admin'];
                $_SESSION['is_teacher'] = $user['is_teacher'];
                $_SESSION['last_activity'] = time();
                
                // Remember user functionality
                if ($remember) {
                    setcookie('remember_user', $email, time() + (30 * 24 * 60 * 60), '/'); // 30 days
                } else {
                    setcookie('remember_user', '', time() - 3600, '/');
                }
                
                // Log activity
                logActivity($user['id'], 'user_login', 'User logged in successfully');
                
                // Determine redirect based on user role
                if ($user['is_admin'] == 1) {
                    $redirectPage = 'admin_dashboard.php';
                } elseif ($user['is_teacher'] == 1) {
                    $redirectPage = 'teacher_dashboard.php';
                } else {
                    $redirectPage = 'dashboard.php';
                }
                
                // Return success response
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => 'Login successful! Redirecting...',
                    'redirect' => $redirectPage
                ]);
                
            } else {
                // Invalid credentials
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => 'Invalid email or password'
                ]);
            }
            
        } catch(PDOException $e) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Login failed. Please try again.'
            ]);
        }
    } else {
        // Return validation errors
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => implode('<br>', $errors)
        ]);
    }
} else {
    // Not a POST request
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
}
?>
