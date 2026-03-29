<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();

// Redirect non-teachers to student dashboard
if (!isset($user['is_teacher']) || $user['is_teacher'] != 1) {
    redirect('student_dashboard.php');
}

// Get teacher statistics
try {
    // Total classes created
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_classes FROM classes WHERE teacher_id = ?");
    $stmt->execute([$user['id']]);
    $totalClasses = $stmt->fetch()['total_classes'];
    
    // Total attendance records for teacher's classes
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total_attendance 
        FROM attendance 
        WHERE class_id IN (SELECT id FROM classes WHERE teacher_id = ?)
    ");
    $stmt->execute([$user['id']]);
    $totalAttendance = $stmt->fetch()['total_attendance'];
    
    // Unique students in teacher's classes
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT user_id) as unique_students 
        FROM attendance 
        WHERE class_id IN (SELECT id FROM classes WHERE teacher_id = ?)
    ");
    $stmt->execute([$user['id']]);
    $uniqueStudents = $stmt->fetch()['unique_students'];
    
    // Today's attendance in teacher's classes
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as today_attendance 
        FROM attendance 
        WHERE class_id IN (SELECT id FROM classes WHERE teacher_id = ?) AND DATE(date) = CURDATE()
    ");
    $stmt->execute([$user['id']]);
    $todayAttendance = $stmt->fetch()['today_attendance'];
    
    // Account age
    $stmt = $pdo->prepare("SELECT DATEDIFF(CURDATE(), created_at) as days_since_created FROM users WHERE id = ?");
    $stmt->execute([$user['id']]);
    $accountAge = $stmt->fetch()['days_since_created'];
    
    // Last login (from activity logs)
    $stmt = $pdo->prepare("
        SELECT created_at 
        FROM activity_logs 
        WHERE user_id = ? AND action = 'user_login' 
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$user['id']]);
    $lastLogin = $stmt->fetch();
    
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
    $totalClasses = $totalAttendance = $uniqueStudents = $todayAttendance = $accountAge = 0;
    $lastLogin = null;
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $firstName = sanitizeInput($_POST['first_name'] ?? '');
    $lastName = sanitizeInput($_POST['last_name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $institution = sanitizeInput($_POST['institution'] ?? '');
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    $errors = [];
    
    if (empty($firstName) || empty($lastName)) {
        $errors[] = "First name and last name are required";
    }
    
    if (!validateEmail($email)) {
        $errors[] = "Please enter a valid email address";
    }
    
    // Check if email is being changed and if it already exists
    if ($email !== $user['email']) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user['id']]);
            if ($stmt->fetch()) {
                $errors[] = "Email address already exists";
            }
        } catch(PDOException $e) {
            $errors[] = "Database error. Please try again.";
        }
    }
    
    // Handle password change if provided
    if (!empty($currentPassword) || !empty($newPassword) || !empty($confirmPassword)) {
        if (empty($currentPassword)) {
            $errors[] = "Current password is required to change password";
        }
        
        if (empty($newPassword)) {
            $errors[] = "New password is required";
        }
        
        if (strlen($newPassword) < 8) {
            $errors[] = "New password must be at least 8 characters long";
        }
        
        if ($newPassword !== $confirmPassword) {
            $errors[] = "New passwords do not match";
        }
        
        if (!verifyPassword($currentPassword, $user['password'])) {
            $errors[] = "Current password is incorrect";
        }
    }
    
    if (empty($errors)) {
        try {
            // Update basic profile information
            $updateFields = "first_name = ?, last_name = ?, email = ?, phone = ?, institution = ?";
            $updateValues = [$firstName, $lastName, $email, $phone, $institution];
            
            // Add password update if provided
            if (!empty($newPassword)) {
                $hashedPassword = hashPassword($newPassword);
                $updateFields .= ", password = ?";
                $updateValues[] = $hashedPassword;
            }
            
            $updateFields .= " WHERE id = ?";
            $updateValues[] = $user['id'];
            
            $stmt = $pdo->prepare("UPDATE users SET $updateFields");
            $result = $stmt->execute($updateValues);
            
            if ($result) {
                $_SESSION['success'] = "Profile updated successfully!";
                
                // Update session data if email or name changed
                $_SESSION['user_name'] = $firstName . ' ' . $lastName;
                $_SESSION['user_email'] = $email;
                
                redirect('teacher_profile.php');
            } else {
                $errors[] = "Failed to update profile. Please try again.";
            }
        } catch(PDOException $e) {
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
    <title>Teacher Profile - AI Face Recognition Attendance System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .profile-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .profile-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 2rem;
            transition: all 0.3s ease;
        }
        
        .profile-header:hover {
            transform: translateY(-2px);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
        }
        
        .profile-info {
            display: flex;
            align-items: center;
            gap: 2rem;
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2.5rem;
            font-weight: 700;
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
            transition: all 0.3s ease;
        }
        
        .profile-avatar:hover {
            transform: scale(1.05);
            box-shadow: 0 12px 35px rgba(102, 126, 234, 0.5);
        }
        
        .profile-details h1 {
            margin: 0 0 0.5rem 0;
            color: #1f2937;
            font-size: 2rem;
            font-weight: 700;
        }
        
        .profile-details p {
            margin: 0 0 0.25rem 0;
            color: #6b7280;
            font-size: 1rem;
        }
        
        .profile-badge {
            display: inline-block;
            background: linear-gradient(135deg, #22C55E 0%, #16a34a 100%);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            font-size: 0.875rem;
            font-weight: 600;
            margin-top: 0.75rem;
            box-shadow: 0 4px 15px rgba(34, 197, 94, 0.3);
            transition: all 0.3s ease;
        }
        
        .profile-badge:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(34, 197, 94, 0.4);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--card-color) 0%, var(--card-color-light) 100%);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }
        
        .stat-card.primary {
            --card-color: #667eea;
            --card-color-light: #818CF8;
            --card-color-rgb: 102, 126, 234;
        }
        
        .stat-card.success {
            --card-color: #22C55E;
            --card-color-light: #4ADE80;
            --card-color-rgb: 34, 197, 94;
        }
        
        .stat-card.warning {
            --card-color: #F59E0B;
            --card-color-light: #FCD34D;
            --card-color-rgb: 245, 158, 11;
        }
        
        .stat-card.info {
            --card-color: #3b82f6;
            --card-color-light: #60A5FA;
            --card-color-rgb: 59, 130, 246;
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, var(--card-color) 0%, var(--card-color-light) 100%);
            color: white;
            box-shadow: 0 8px 25px rgba(var(--card-color-rgb), 0.3);
            transition: all 0.3s ease;
        }
        
        .stat-card:hover .stat-icon {
            transform: scale(1.1) rotate(5deg);
        }
        
        .stat-card.primary .stat-icon {
            --card-color-rgb: 102, 126, 234;
        }
        
        .stat-card.success .stat-icon {
            --card-color-rgb: 34, 197, 94;
        }
        
        .stat-card.warning .stat-icon {
            --card-color-rgb: 245, 158, 11;
        }
        
        .stat-card.info .stat-icon {
            --card-color-rgb: 59, 130, 246;
        }
        
        .stat-card h3 {
            margin: 0 0 0.5rem 0;
            font-size: 2.5rem;
            font-weight: 800;
            color: #1f2937;
            line-height: 1;
        }
        
        .stat-card p {
            margin: 0;
            color: #6b7280;
            font-size: 1rem;
            font-weight: 500;
        }
        
        .profile-form-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
        }
        
        .profile-form-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
        }
        
        .form-section {
            margin-bottom: 2.5rem;
        }
        
        .form-section:last-child {
            margin-bottom: 0;
        }
        
        .form-section h3 {
            margin: 0 0 1.5rem 0;
            color: #1f2937;
            font-size: 1.5rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .form-section h3::before {
            content: '';
            width: 5px;
            height: 28px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 3px;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.75rem;
            font-weight: 600;
            color: #374151;
            font-size: 0.95rem;
        }
        
        .form-group input {
            width: 100%;
            padding: 1rem 1.25rem;
            border: 2px solid rgba(229, 231, 235, 0.8);
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            color: #374151;
            font-weight: 500;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.15);
            background: rgba(255, 255, 255, 1);
            transform: translateY(-2px);
        }
        
        .form-group input::placeholder {
            color: #9ca3af;
            font-style: italic;
            font-weight: 400;
        }
        
        .form-group input[type="password"] {
            letter-spacing: 0.05em;
        }
        
        .btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            position: relative;
            overflow: hidden;
        }
        
        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }
        
        .btn:hover::before {
            left: 100%;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 35px rgba(102, 126, 234, 0.5);
        }
        
        .btn-secondary {
            background: rgba(255, 255, 255, 0.95);
            color: #667eea;
            border: 2px solid #667eea;
            backdrop-filter: blur(10px);
        }
        
        .btn-secondary:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }
        
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            backdrop-filter: blur(10px);
        }
        
        .alert-success {
            background: rgba(209, 250, 229, 0.9);
            color: #065f46;
            border: 1px solid rgba(167, 243, 208, 0.8);
        }
        
        .alert-error {
            background: rgba(254, 226, 226, 0.9);
            color: #991b1b;
            border: 1px solid rgba(252, 165, 165, 0.8);
        }
        
        @media (max-width: 768px) {
            .profile-container {
                padding: 1rem;
            }
            
            .profile-info {
                flex-direction: column;
                text-align: center;
                gap: 1.5rem;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .profile-form-card {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Dashboard Header -->
    <header class="dashboard-header">
        <div class="header-container">
            <div class="header-left">
                <div class="logo">
                    <h2><a href="teacher_dashboard.php" style="text-decoration: none; color: inherit;">AI Attendance</a></h2>
                </div>
                <nav class="dashboard-nav">
                    <ul>
                        <li><a href="teacher_dashboard.php" class="nav-link">Dashboard</a></li>
                        <li><a href="teacher_profile.php" class="nav-link active">Profile</a></li>
                        <li><a href="logout.php" class="nav-link">Logout</a></li>
                    </ul>
                </nav>
            </div>
            <div class="header-right">
                <div class="user-menu">
                    <div class="user-avatar">
                        <span><?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?></span>
                    </div>
                    <div class="user-dropdown">
                        <span class="user-name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></span>
                        <small><?php echo htmlspecialchars($user['user_type']); ?></small>
                    </div>
                    <div class="dropdown-menu">
                        <a href="teacher_profile.php">Edit Profile</a>
                        <a href="logout.php">Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="dashboard-main">
        <div class="profile-container">
            <!-- Profile Header -->
            <div class="profile-header">
                <div class="profile-info">
                    <div class="profile-avatar">
                        <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                    </div>
                    <div class="profile-details">
                        <h1><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h1>
                        <p><?php echo htmlspecialchars($user['email']); ?></p>
                        <p><?php echo htmlspecialchars($user['institution']); ?></p>
                        <span class="profile-badge">Teacher</span>
                    </div>
                </div>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    ✅ <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    ❌ <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    ❌
                    <div>
                        <?php foreach ($errors as $error): ?>
                            <div><?php echo htmlspecialchars($error); ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card primary">
                    <div class="stat-icon">📚</div>
                    <h3><?php echo $totalClasses; ?></h3>
                    <p>Total Classes</p>
                </div>
                
                <div class="stat-card success">
                    <div class="stat-icon">📊</div>
                    <h3><?php echo $totalAttendance; ?></h3>
                    <p>Total Attendance</p>
                </div>
                
                <div class="stat-card warning">
                    <div class="stat-icon">👥</div>
                    <h3><?php echo $uniqueStudents; ?></h3>
                    <p>Unique Students</p>
                </div>
                
                <div class="stat-card info">
                    <div class="stat-icon">📅</div>
                    <h3><?php echo $accountAge; ?></h3>
                    <p>Days Active</p>
                </div>
            </div>

            <!-- Profile Form -->
            <div class="profile-form-card">
                <form method="POST">
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="form-section">
                        <h3>Personal Information</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="first_name">First Name *</label>
                                <input type="text" id="first_name" name="first_name" required 
                                       value="<?php echo htmlspecialchars($user['first_name']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="last_name">Last Name *</label>
                                <input type="text" id="last_name" name="last_name" required 
                                       value="<?php echo htmlspecialchars($user['last_name']); ?>">
                            </div>
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="email">Email Address *</label>
                                <input type="email" id="email" name="email" required 
                                       value="<?php echo htmlspecialchars($user['email']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="phone">Phone Number</label>
                                <input type="tel" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="institution">Institution/Organization *</label>
                            <input type="text" id="institution" name="institution" required 
                                   value="<?php echo htmlspecialchars($user['institution']); ?>">
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3>Change Password</h3>
                        <p style="color: #6b7280; margin-bottom: 1.5rem;">Leave blank if you don't want to change your password</p>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="current_password">Current Password</label>
                                <input type="password" id="current_password" name="current_password">
                            </div>
                            
                            <div class="form-group">
                                <label for="new_password">New Password</label>
                                <input type="password" id="new_password" name="new_password">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password">
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 1rem;">
                        <button type="submit" class="btn btn-primary">
                            💾 Update Profile
                        </button>
                        <a href="teacher_dashboard.php" class="btn btn-secondary">
                            ← Back to Dashboard
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
