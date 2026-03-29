<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();

// Get user statistics
try {
    // Total attendance records
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_attendance FROM attendance WHERE user_id = ?");
    $stmt->execute([$user['id']]);
    $totalAttendance = $stmt->fetch()['total_attendance'];
    
    // This month's attendance
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as month_attendance 
        FROM attendance 
        WHERE user_id = ? AND MONTH(date) = MONTH(CURDATE()) AND YEAR(date) = YEAR(CURDATE())
    ");
    $stmt->execute([$user['id']]);
    $monthAttendance = $stmt->fetch()['month_attendance'];
    
    // Present days
    $stmt = $pdo->prepare("SELECT COUNT(*) as present_days FROM attendance WHERE user_id = ? AND status = 'present'");
    $stmt->execute([$user['id']]);
    $presentDays = $stmt->fetch()['present_days'];
    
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
    $totalAttendance = $monthAttendance = $presentDays = $accountAge = 0;
    $lastLogin = null;
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = sanitizeInput($_POST['firstName'] ?? '');
    $lastName = sanitizeInput($_POST['lastName'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $institution = sanitizeInput($_POST['institution'] ?? '');
    
    // Check if this is a face image upload only
    $isFaceUploadOnly = isset($_FILES['faceImage']) && $_FILES['faceImage']['error'] === UPLOAD_ERR_OK;
    
    // Check if this is a password change only
    $isPasswordChangeOnly = (
        !$isFaceUploadOnly &&
        empty($firstName) && empty($lastName) && empty($email) && 
        empty($phone) && empty($institution) && 
        !empty($_POST['currentPassword']) && !empty($_POST['newPassword'])
    );
    
    $errors = [];
    
    // Skip profile validation for face upload or password-only changes
    if (!$isFaceUploadOnly && !$isPasswordChangeOnly) {
        if (empty($firstName) || empty($lastName)) {
            $errors[] = "Please enter your full name";
        }
        
        if (!validateEmail($email)) {
            $errors[] = "Please enter a valid email address";
        }
        
        if (empty($institution)) {
            $errors[] = "Please enter your institution or organization name";
        }
        
        // Check if email already exists (excluding current user)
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
    }
    
    // Handle password change
    $currentPassword = $_POST['currentPassword'] ?? '';
    $newPassword = $_POST['newPassword'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';
    
    if (!empty($newPassword)) {
        if (empty($currentPassword)) {
            $errors[] = "Please enter your current password";
        } elseif (!verifyPassword($currentPassword, $user['password'])) {
            $errors[] = "Current password is incorrect";
        } elseif (strlen($newPassword) < 8) {
            $errors[] = "New password must be at least 8 characters long";
        } elseif ($newPassword !== $confirmPassword) {
            $errors[] = "New passwords do not match";
        }
    }
    
    if (empty($errors)) {
        try {
            // Update user profile (only if not face upload or password-only change)
            if (!$isPasswordChangeOnly && !$isFaceUploadOnly) {
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET first_name = ?, last_name = ?, email = ?, phone = ?, institution = ?, updated_at = CURRENT_TIMESTAMP 
                    WHERE id = ?
                ");
                $stmt->execute([$firstName, $lastName, $email, $phone, $institution, $user['id']]);
                
                logActivity($user['id'], 'profile_updated', "Profile updated by user");
            }
            
            // Update password if provided
            if (!empty($newPassword)) {
                $hashedPassword = hashPassword($newPassword);
                $stmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                $stmt->execute([$hashedPassword, $user['id']]);
                
                logActivity($user['id'], 'password_changed', "Password changed by user");
                
                $success = "Password changed successfully!";
            } else if (!$isPasswordChangeOnly && !$isFaceUploadOnly) {
                $success = "Profile updated successfully!";
            }
            
            // Refresh user data
            $user = getCurrentUser();
            
        } catch(PDOException $e) {
            $errors[] = "Update failed. Please try again.";
        }
    }
}

// Handle face data upload
if (isset($_FILES['faceImage']) && $_FILES['faceImage']['error'] === UPLOAD_ERR_OK) {
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    $maxSize = 5 * 1024 * 1024; // 5MB
    
    if (!in_array($_FILES['faceImage']['type'], $allowedTypes)) {
        $errors[] = "Invalid file type. Please upload JPG, PNG, or GIF.";
    } elseif ($_FILES['faceImage']['size'] > $maxSize) {
        $errors[] = "File size too large. Maximum size is 5MB.";
    } else {
        // Process face image for AI recognition
        $uploadDir = 'uploads/face_data/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $fileName = 'face_' . $user['id'] . '_' . time() . '.jpg';
        $uploadPath = $uploadDir . $fileName;
        
        // Convert and optimize image for face recognition
        $sourceImage = null;
        
        // Check if GD library is available
        if (!extension_loaded('gd') || !function_exists('imagecreatefromjpeg')) {
            // GD library not available, use simple file copy
            if (move_uploaded_file($_FILES['faceImage']['tmp_name'], $uploadPath)) {
                try {
                    $stmt = $pdo->prepare("UPDATE users SET face_data = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $stmt->execute([$uploadPath, $user['id']]);
                    
                    // Also store in face_recognition table for better management
                    $stmt = $pdo->prepare("
                        INSERT INTO face_recognition (user_id, image_path, confidence_score, is_active) 
                        VALUES (?, ?, 1.0, TRUE)
                        ON DUPLICATE KEY UPDATE 
                        image_path = VALUES(image_path),
                        confidence_score = VALUES(confidence_score),
                        is_active = TRUE,
                        updated_at = CURRENT_TIMESTAMP
                    ");
                    $stmt->execute([$user['id'], $uploadPath]);
                    
                    logActivity($user['id'], 'face_data_updated', "Face recognition data updated: $uploadPath");
                    $success = "Face recognition data updated successfully!";
                    $user = getCurrentUser();
                } catch(PDOException $e) {
                    $errors[] = "Failed to save face data. Please try again.";
                }
            } else {
                $errors[] = "Failed to upload image. Please try again.";
            }
        } else {
            // GD library available - process image
            switch ($_FILES['faceImage']['type']) {
                case 'image/jpeg':
                    $sourceImage = imagecreatefromjpeg($_FILES['faceImage']['tmp_name']);
                    break;
                case 'image/png':
                    $sourceImage = imagecreatefrompng($_FILES['faceImage']['tmp_name']);
                    break;
                case 'image/gif':
                    $sourceImage = imagecreatefromgif($_FILES['faceImage']['tmp_name']);
                    break;
            }
            
            if ($sourceImage) {
                // Resize to optimal size for face recognition (300x300)
                $width = imagesx($sourceImage);
                $height = imagesy($sourceImage);
                $size = min($width, $height);
                $x = ($width - $size) / 2;
                $y = ($height - $size) / 2;
                
                $resizedImage = imagecreatetruecolor(300, 300);
                imagecopyresampled($resizedImage, $sourceImage, 0, 0, $x, $y, 300, 300, $size, $size);
                
                if (imagejpeg($resizedImage, $uploadPath, 90)) {
                    try {
                        $stmt = $pdo->prepare("UPDATE users SET face_data = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                        $stmt->execute([$uploadPath, $user['id']]);
                        
                        // Also store in face_recognition table for better management
                        $stmt = $pdo->prepare("
                            INSERT INTO face_recognition (user_id, image_path, confidence_score, is_active) 
                            VALUES (?, ?, 1.0, TRUE)
                            ON DUPLICATE KEY UPDATE 
                            image_path = VALUES(image_path),
                            confidence_score = VALUES(confidence_score),
                            is_active = TRUE,
                            updated_at = CURRENT_TIMESTAMP
                        ");
                        $stmt->execute([$user['id'], $uploadPath]);
                        
                        logActivity($user['id'], 'face_data_updated', "Face recognition data updated: $uploadPath");
                        $success = "Face recognition data updated successfully!";
                        $user = getCurrentUser();
                    } catch(PDOException $e) {
                        $errors[] = "Failed to save face data. Please try again.";
                    }
                } else {
                    $errors[] = "Failed to process image. Please try again.";
                }
                
                imagedestroy($sourceImage);
                imagedestroy($resizedImage);
            } else {
                $errors[] = "Invalid image format. Please try again.";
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
    <title>Profile - AI Face Recognition Attendance System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/profile.css">
</head>
<body>
    <!-- Dashboard Header -->
    <header class="dashboard-header">
        <div class="header-container">
            <div class="header-left">
                <h1><a href="dashboard.php" style="text-decoration: none; color: inherit;">AI Attendance</a></h1>
            </div>
            <nav class="dashboard-nav">
                <ul>
                    <li><a href="dashboard.php" class="nav-link">Dashboard</a></li>
                    <li><a href="attendance.php" class="nav-link">Mark Attendance</a></li>
                    <li><a href="view_attendance.php" class="nav-link">View Attendance</a></li>
                    <li><a href="profile.php" class="nav-link active">Profile</a></li>
                    <?php if (isAdmin()): ?>
                        <li><a href="admin/" class="nav-link">Admin Panel</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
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
                        <a href="profile.php">Edit Profile</a>
                        <a href="logout.php">Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Profile Content -->
    <main class="dashboard-main">
        <div class="dashboard-container">
            <!-- Page Header -->
            <section class="page-header">
                <h2>My Profile</h2>
                <p>Manage your personal information and account settings</p>
            </section>

            <!-- Success/Error Messages -->
            <?php if (isset($success)): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <?php echo implode('<br>', $errors); ?>
                </div>
            <?php endif; ?>

            <div class="profile-grid">
                <!-- Account Statistics -->
                <section class="profile-section">
                    <h3>Account Statistics</h3>
                    <div class="stats-grid">
                        <div class="stat-item">
                            <div class="stat-icon">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                                    <rect x="3" y="4" width="18" height="16" rx="2" stroke="#6366F1" stroke-width="2"/>
                                    <path d="M8 8h8M8 12h8M8 16h5" stroke="#6366F1" stroke-width="2"/>
                                </svg>
                            </div>
                            <div class="stat-content">
                                <h4><?php echo $totalAttendance ?? 0; ?></h4>
                                <p>Total Attendance</p>
                            </div>
                        </div>

                        <div class="stat-item">
                            <div class="stat-icon">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                                    <circle cx="12" cy="12" r="10" stroke="#22C55E" stroke-width="2"/>
                                    <path d="M8 12L11 15L16 9" stroke="#22C55E" stroke-width="2"/>
                                </svg>
                            </div>
                            <div class="stat-content">
                                <h4><?php echo $presentDays ?? 0; ?></h4>
                                <p>Present Days</p>
                            </div>
                        </div>

                        <div class="stat-item">
                            <div class="stat-icon">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                                    <circle cx="12" cy="12" r="10" stroke="#F59E0B" stroke-width="2"/>
                                    <path d="M12 6v6l4 2" stroke="#F59E0B" stroke-width="2"/>
                                </svg>
                            </div>
                            <div class="stat-content">
                                <h4><?php echo $monthAttendance ?? 0; ?></h4>
                                <p>This Month</p>
                            </div>
                        </div>

                        <div class="stat-item">
                            <div class="stat-icon">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                                    <circle cx="12" cy="12" r="10" stroke="#10B981" stroke-width="2"/>
                                    <path d="M8 12h8" stroke="#10B981" stroke-width="2"/>
                                </svg>
                            </div>
                            <div class="stat-content">
                                <h4><?php echo $accountAge ?? 0; ?></h4>
                                <p>Days Active</p>
                            </div>
                        </div>
                    </div>

                    <div class="account-info">
                        <h4>Account Details</h4>
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-label">User ID:</span>
                                <span class="info-value">#<?php echo $user['id']; ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Account Type:</span>
                                <span class="info-value"><?php echo ucfirst($user['user_type']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Member Since:</span>
                                <span class="info-value"><?php echo date('M j, Y', strtotime($user['created_at'])); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Last Login:</span>
                                <span class="info-value">
                                    <?php 
                                    if ($lastLogin && $lastLogin['created_at']) {
                                        echo date('M j, Y h:i A', strtotime($lastLogin['created_at']));
                                    } else {
                                        echo 'First time login';
                                    }
                                    ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Profile Information -->
                <section class="profile-section">
                    <h3>Personal Information</h3>
                    <form method="POST" class="profile-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="firstName">First Name</label>
                                <input type="text" id="firstName" name="firstName" value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="lastName">Last Name</label>
                                <input type="text" id="lastName" name="lastName" value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="institution">Institution/Organization</label>
                            <input type="text" id="institution" name="institution" value="<?php echo htmlspecialchars($user['institution']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="userType">Account Type</label>
                            <input type="text" id="userType" value="<?php echo ucfirst(htmlspecialchars($user['user_type'])); ?>" readonly>
                        </div>
                        
                        <button type="submit" class="btn-primary">Update Profile</button>
                    </form>
                </section>

                <!-- Change Password -->
                <section class="profile-section">
                    <h3>Change Password</h3>
                    <form method="POST" class="profile-form">
                        <div class="form-group">
                            <label for="currentPassword">Current Password</label>
                            <input type="password" id="currentPassword" name="currentPassword">
                        </div>
                        
                        <div class="form-group">
                            <label for="newPassword">New Password</label>
                            <input type="password" id="newPassword" name="newPassword" minlength="8">
                        </div>
                        
                        <div class="form-group">
                            <label for="confirmPassword">Confirm New Password</label>
                            <input type="password" id="confirmPassword" name="confirmPassword" minlength="8">
                        </div>
                        
                        <button type="submit" class="btn-primary">Change Password</button>
                    </form>
                </section>

                <!-- Face Recognition Data -->
                <section class="profile-section">
                    <h3>🤖 AI Face Recognition</h3>
                    <div class="face-data-content">
                        <?php 
                        // Get current face image from face_recognition table
                        $stmt = $pdo->prepare("SELECT image_path, confidence_score FROM face_recognition WHERE user_id = ? AND is_active = TRUE ORDER BY updated_at DESC LIMIT 1");
                        $stmt->execute([$user['id']]);
                        $faceData = $stmt->fetch();
                        ?>
                        
                        <?php if ($faceData && file_exists($faceData['image_path'])): ?>
                            <div class="face-status">
                                <span class="status-badge status-present">✅ Face Data Registered</span>
                                <p>Your face recognition data has been registered for automated attendance marking.</p>
                                
                                <div class="current-face-image">
                                    <h4>Current Face Photo</h4>
                                    <div class="face-image-container">
                                        <img src="<?php echo htmlspecialchars($faceData['image_path']); ?>" alt="Your registered face" class="face-preview">
                                        <div class="face-info">
                                            <small>Confidence: <?php echo round($faceData['confidence_score'] * 100, 1); ?>%</small>
                                            <small>Updated: <?php echo date('M j, Y', strtotime($user['updated_at'])); ?></small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="face-status">
                                <span class="status-badge status-absent">❌ No Face Data</span>
                                <p>Upload your photo to enable face recognition for automatic attendance marking.</p>
                                <div class="no-face-placeholder">
                                    <svg width="80" height="80" viewBox="0 0 24 24" fill="none">
                                        <circle cx="12" cy="12" r="10" stroke="#9CA3AF" stroke-width="2"/>
                                        <path d="M12 6v6l4 2" stroke="#9CA3AF" stroke-width="2"/>
                                    </svg>
                                    <p>No face photo uploaded yet</p>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" enctype="multipart/form-data" class="face-upload-form">
                            <div class="form-group">
                                <label for="faceImage">📷 Upload New Face Photo</label>
                                <input type="file" id="faceImage" name="faceImage" accept="image/*" required>
                                <small>📋 Upload a clear, front-facing photo for best recognition results.</small>
                                <small>⚠️ Make sure:</small>
                                <ul>
                                    <li>Face is clearly visible and centered</li>
                                    <li>Good lighting (no shadows on face)</li>
                                    <li>No sunglasses or masks</li>
                                    <li>Recent photo (looks like you now)</li>
                                </ul>
                            </div>
                            
                            <button type="submit" class="btn-primary">
                                <?php echo $faceData ? '🔄 Update Face Data' : '📤 Upload Face Data'; ?>
                            </button>
                        </form>
                    </div>
                </section>

                <!-- Account Statistics -->
                <section class="profile-section">
                    <h3>Account Statistics</h3>
                    <div class="account-stats">
                        <div class="stat-item">
                            <label>Member Since</label>
                            <span><?php echo date('F j, Y', strtotime($user['created_at'])); ?></span>
                        </div>
                        <div class="stat-item">
                            <label>Last Updated</label>
                            <span><?php echo date('F j, Y', strtotime($user['updated_at'])); ?></span>
                        </div>
                        <div class="stat-item">
                            <label>Account Status</label>
                            <span class="status-badge status-present">Active</span>
                        </div>
                        <div class="stat-item">
                            <label>Admin Access</label>
                            <span class="status-badge status-<?php echo $user['is_admin'] ? 'present' : 'absent'; ?>">
                                <?php echo $user['is_admin'] ? 'Yes' : 'No'; ?>
                            </span>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </main>

    <script src="js/script.js"></script>
    <script src="js/dashboard.js"></script>
    <script src="js/profile.js"></script>
</body>
</html>
