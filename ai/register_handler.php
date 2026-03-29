<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $firstName = sanitizeInput($_POST['firstName']);
    $lastName = sanitizeInput($_POST['lastName']);
    $email = sanitizeInput($_POST['email']);
    $phone = sanitizeInput($_POST['phone']);
    $institution = sanitizeInput($_POST['institution']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];
    $userType = sanitizeInput($_POST['userType']);
    $terms = isset($_POST['terms']) ? true : false;

    // Validation
    $errors = [];
    
    if (empty($firstName) || empty($lastName)) {
        $errors[] = "Please enter your full name";
    }
    
    if (!validateEmail($email)) {
        $errors[] = "Please enter a valid email address";
    }
    
    if (empty($phone) || strlen($phone) < 10) {
        $errors[] = "Please enter a valid phone number";
    }
    
    if (empty($institution)) {
        $errors[] = "Please enter your institution or organization name";
    }
    
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long";
    }
    
    if ($password !== $confirmPassword) {
        $errors[] = "Passwords do not match";
    }
    
    if (empty($userType)) {
        $errors[] = "Please select an account type";
    }
    
    if (!$terms) {
        $errors[] = "You must agree to the Terms of Service and Privacy Policy";
    }

    // Check if email already exists
    try {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = "Email address already exists";
        }
    } catch(PDOException $e) {
        $errors[] = "Database error. Please try again.";
    }

    // If no errors, register user
    if (empty($errors)) {
        try {
            // Hash password
            $hashedPassword = hashPassword($password);
            
            // Set admin and teacher flags based on user type
            $isAdmin = ($userType === 'admin') ? 1 : 0;
            $isTeacher = ($userType === 'teacher' || $userType === 'admin') ? 1 : 0;
            
            // Insert user
            $stmt = $pdo->prepare("
                INSERT INTO users (first_name, last_name, email, phone, institution, password, user_type, is_admin, is_teacher) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$firstName, $lastName, $email, $phone, $institution, $hashedPassword, $userType, $isAdmin, $isTeacher]);
            
            $userId = $pdo->lastInsertId();
            
            // Log activity
            logActivity($userId, 'user_registered', "New user registered: $email");
            
            // Return success response
            // Also redirect directly to login page
            header('Location: login.php?msg=registered');
            exit();
            
        } catch(PDOException $e) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Registration failed. Please try again.'
            ]);
        }
    } else {
        // Return errors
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
