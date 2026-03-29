<?php
require_once 'config.php';
requireAdmin();

$user = getCurrentUser();

// Get admin statistics
try {
    // Total users managed
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_users FROM users");
    $stmt->execute();
    $totalUsers = $stmt->fetch()['total_users'];
    
    // Total attendance records in system
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_attendance FROM attendance");
    $stmt->execute();
    $totalAttendance = $stmt->fetch()['total_attendance'];
    
    // This month's attendance
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as month_attendance 
        FROM attendance 
        WHERE MONTH(date) = MONTH(CURDATE()) AND YEAR(date) = YEAR(CURDATE())
    ");
    $stmt->execute();
    $monthAttendance = $stmt->fetch()['month_attendance'];
    
    // Total classes
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_classes FROM classes");
    $stmt->execute();
    $totalClasses = $stmt->fetch()['total_classes'];
    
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
    
    // Recent admin activities
    $stmt = $pdo->prepare("
        SELECT action, details, created_at 
        FROM activity_logs 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT 10
    ");
    $stmt->execute([$user['id']]);
    $recentActivities = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
    $totalUsers = $totalAttendance = $monthAttendance = $totalClasses = 0;
    $accountAge = 0;
    $lastLogin = null;
    $recentActivities = [];
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $firstName = sanitizeInput($_POST['first_name']);
        $lastName = sanitizeInput($_POST['last_name']);
        $email = sanitizeInput($_POST['email']);
        $phone = sanitizeInput($_POST['phone']);
        $institution = sanitizeInput($_POST['institution']);
        
        // Validate email
        if (!validateEmail($email)) {
            $profileError = "Invalid email format";
        } else {
            // Check if email already exists for other users
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user['id']]);
            if ($stmt->fetch()) {
                $profileError = "Email already exists";
            } else {
                // Update profile
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET first_name = ?, last_name = ?, email = ?, phone = ?, institution = ? 
                    WHERE id = ?
                ");
                $stmt->execute([$firstName, $lastName, $email, $phone, $institution, $user['id']]);
                
                logActivity($user['id'], 'profile_updated', 'Admin profile updated');
                $profileSuccess = "Profile updated successfully";
                
                // Refresh user data
                $user = getCurrentUser();
            }
        }
    }
    
    // Handle password change
    if (isset($_POST['change_password'])) {
        $currentPassword = $_POST['current_password'];
        $newPassword = $_POST['new_password'];
        $confirmPassword = $_POST['confirm_password'];
        
        // Verify current password
        if (!verifyPassword($currentPassword, $user['password'])) {
            $passwordError = "Current password is incorrect";
        } elseif (strlen($newPassword) < 6) {
            $passwordError = "New password must be at least 6 characters";
        } elseif ($newPassword !== $confirmPassword) {
            $passwordError = "Passwords do not match";
        } else {
            // Update password
            $hashedPassword = hashPassword($newPassword);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashedPassword, $user['id']]);
            
            logActivity($user['id'], 'password_changed', 'Admin password changed');
            $passwordSuccess = "Password changed successfully";
        }
    }
    
    // Handle face data update
    if (isset($_POST['update_face'])) {
        if (isset($_FILES['face_image']) && $_FILES['face_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['face_image'];
            $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
            $maxSize = 5 * 1024 * 1024; // 5MB
            
            $fileInfo = pathinfo($file['name']);
            $extension = strtolower($fileInfo['extension']);
            
            if (!in_array($extension, $allowedTypes)) {
                $faceError = "Invalid file type. Allowed: JPG, JPEG, PNG, GIF";
            } elseif ($file['size'] > $maxSize) {
                $faceError = "File size too large. Maximum: 5MB";
            } else {
                // Create uploads directory if not exists
                if (!is_dir(UPLOAD_PATH)) {
                    mkdir(UPLOAD_PATH, 0755, true);
                }
                
                // Generate unique filename
                $filename = 'admin_' . $user['id'] . '_' . time() . '.' . $extension;
                $uploadPath = UPLOAD_PATH . $filename;
                
                if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                    // Update face data in database
                    $stmt = $pdo->prepare("UPDATE users SET face_data = ? WHERE id = ?");
                    $stmt->execute([$filename, $user['id']]);
                    
                    logActivity($user['id'], 'face_data_updated', 'Admin face data updated');
                    $faceSuccess = "Face data updated successfully";
                    
                    // Refresh user data
                    $user = getCurrentUser();
                } else {
                    $faceError = "Failed to upload file";
                }
            }
        } else {
            $faceError = "Please select a file to upload";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile - AI Face Recognition Attendance System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="css/profile.css">
</head>
<body>
    <!-- Dashboard Header -->
    <header class="dashboard-header">
        <div class="header-container">
            <div class="header-left">
                <h1><a href="admin_dashboard.php" style="text-decoration: none; color: inherit;">AI Attendance</a></h1>
            </div>
            <nav class="dashboard-nav">
                <ul>
                    <li><a href="admin_dashboard.php" class="nav-link">Dashboard</a></li>
                    <li><a href="manage_students.php" class="nav-link">Students</a></li>
                    <li><a href="attendance_report.php" class="nav-link">Reports</a></li>
                    <li><a href="view_all_attendance.php" class="nav-link">Attendance</a></li>
                    <li><a href="admin_profile.php" class="nav-link active">Profile</a></li>
                </ul>
            </nav>
            <div class="header-right">
                <div class="user-info">
                    <div class="user-avatar">
                        <?php if ($user['face_data']): ?>
                            <img src="<?php echo UPLOAD_PATH . $user['face_data']; ?>" alt="Profile">
                        <?php else: ?>
                            <svg width="32" height="32" viewBox="0 0 32 32" fill="none">
                                <circle cx="16" cy="16" r="16" fill="#6366F1"/>
                                <circle cx="16" cy="12" r="6" fill="white"/>
                                <path d="M8 24C8 20 12 18 16 18C20 18 24 20 24 24" stroke="white" stroke-width="2"/>
                            </svg>
                        <?php endif; ?>
                    </div>
                    <div>
                        <div><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                        <small>Administrator</small>
                    </div>
                </div>
                <div class="dropdown-menu">
                    <a href="admin_profile.php">Edit Profile</a>
                    <a href="dashboard.php">User Dashboard</a>
                    <a href="logout.php">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="dashboard-main">
        <div class="container">
            <div class="profile-header">
                <h1>Admin Profile</h1>
                <p>Manage your administrator account and system settings</p>
            </div>

            <?php if (isset($profileError)): ?>
                <div class="alert alert-error"><?php echo $profileError; ?></div>
            <?php endif; ?>
            
            <?php if (isset($profileSuccess)): ?>
                <div class="alert alert-success"><?php echo $profileSuccess; ?></div>
            <?php endif; ?>

            <div class="profile-grid">
                <!-- Profile Information -->
                <div class="profile-card">
                    <div class="card-header">
                        <h3>Profile Information</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="profile-form">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="first_name">First Name</label>
                                    <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="last_name">Last Name</label>
                                    <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email Address</label>
                                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="phone">Phone Number</label>
                                <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="institution">Institution</label>
                                <input type="text" id="institution" name="institution" value="<?php echo htmlspecialchars($user['institution']); ?>" required>
                            </div>
                            
                            <button type="submit" name="update_profile" class="btn-primary">Update Profile</button>
                        </form>
                    </div>
                </div>

                <!-- Admin Statistics -->
                <div class="profile-card">
                    <div class="card-header">
                        <h3>Admin Statistics</h3>
                    </div>
                    <div class="card-body">
                        <div class="stats-grid">
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $totalUsers; ?></div>
                                <div class="stat-label">Total Users</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $totalClasses; ?></div>
                                <div class="stat-label">Total Classes</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $totalAttendance; ?></div>
                                <div class="stat-label">Total Attendance</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $monthAttendance; ?></div>
                                <div class="stat-label">This Month</div>
                            </div>
                        </div>
                        
                        <div class="account-info">
                            <h4>Account Information</h4>
                            <p><strong>Account Age:</strong> <?php echo $accountAge; ?> days</p>
                            <p><strong>User Type:</strong> Administrator</p>
                            <p><strong>Last Login:</strong> <?php echo $lastLogin ? date('M j, Y g:i A', strtotime($lastLogin['created_at'])) : 'First time login'; ?></p>
                        </div>
                    </div>
                </div>

                <!-- Password Change -->
                <div class="profile-card">
                    <div class="card-header">
                        <h3>Change Password</h3>
                    </div>
                    <div class="card-body">
                        <?php if (isset($passwordError)): ?>
                            <div class="alert alert-error"><?php echo $passwordError; ?></div>
                        <?php endif; ?>
                        
                        <?php if (isset($passwordSuccess)): ?>
                            <div class="alert alert-success"><?php echo $passwordSuccess; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" class="password-form">
                            <div class="form-group">
                                <label for="current_password">Current Password</label>
                                <input type="password" id="current_password" name="current_password" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="new_password">New Password</label>
                                <input type="password" id="new_password" name="new_password" required minlength="6">
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm_password">Confirm New Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                            </div>
                            
                            <button type="submit" name="change_password" class="btn-secondary">Change Password</button>
                        </form>
                    </div>
                </div>

                <!-- Face Recognition Data -->
                <div class="profile-card">
                    <div class="card-header">
                        <h3>Face Recognition Data</h3>
                    </div>
                    <div class="card-body">
                        <?php if (isset($faceError)): ?>
                            <div class="alert alert-error"><?php echo $faceError; ?></div>
                        <?php endif; ?>
                        
                        <?php if (isset($faceSuccess)): ?>
                            <div class="alert alert-success"><?php echo $faceSuccess; ?></div>
                        <?php endif; ?>
                        
                        <div class="current-face">
                            <h4>Current Face Data</h4>
                            <?php if ($user['face_data']): ?>
                                <div class="face-preview">
                                    <img src="<?php echo UPLOAD_PATH . $user['face_data']; ?>" alt="Current Face Data">
                                </div>
                            <?php else: ?>
                                <p>No face data uploaded yet</p>
                            <?php endif; ?>
                        </div>
                        
                        <form method="POST" enctype="multipart/form-data" class="face-form">
                            <div class="form-group">
                                <label for="face_image">Upload New Face Image</label>
                                <input type="file" id="face_image" name="face_image" accept="image/*" required>
                                <small>Allowed formats: JPG, JPEG, PNG, GIF. Maximum size: 5MB</small>
                            </div>
                            
                            <button type="submit" name="update_face" class="btn-primary">Update Face Data</button>
                        </form>
                    </div>
                </div>

                <!-- Recent Activities -->
                <div class="profile-card full-width">
                    <div class="card-header">
                        <h3>Recent Admin Activities</h3>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($recentActivities)): ?>
                            <div class="activities-list">
                                <?php foreach ($recentActivities as $activity): ?>
                                    <div class="activity-item">
                                        <div class="activity-action"><?php echo htmlspecialchars($activity['action']); ?></div>
                                        <div class="activity-details"><?php echo htmlspecialchars($activity['details']); ?></div>
                                        <div class="activity-time"><?php echo date('M j, Y g:i A', strtotime($activity['created_at'])); ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p>No recent activities found</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="js/script.js"></script>
    <script src="js/profile.js"></script>
</body>
</html>
