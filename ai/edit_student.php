<?php
require_once 'config.php';
requireAdmin();

$currentUser = getCurrentUser();

// Get user ID from URL
$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($userId === 0) {
    $_SESSION['error'] = "Invalid user ID";
    redirect('manage_students.php');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = sanitizeInput($_POST['first_name'] ?? '');
    $lastName = sanitizeInput($_POST['last_name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $institution = sanitizeInput($_POST['institution'] ?? '');
    $userType = sanitizeInput($_POST['user_type'] ?? '');
    $isAdmin = isset($_POST['is_admin']) ? 1 : 0;
    $isTeacher = isset($_POST['is_teacher']) ? 1 : 0;
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    
    $errors = [];
    
    // Validation
    if (empty($firstName) || empty($lastName)) {
        $errors[] = "Please enter the user's full name";
    }
    
    if (!validateEmail($email)) {
        $errors[] = "Please enter a valid email address";
    }
    
    if (empty($institution)) {
        $errors[] = "Please enter the institution name";
    }
    
    if (!in_array($userType, ['student', 'teacher', 'admin'])) {
        $errors[] = "Invalid user type";
    }
    
    // Check if email already exists for other users
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$email, $userId]);
    if ($stmt->fetch()) {
        $errors[] = "Email already exists";
    }
    
    // Prevent admin from deactivating themselves
    if ($userId === $currentUser['id'] && !$isActive) {
        $errors[] = "You cannot deactivate your own account";
    }
    
    // Prevent admin from removing their own admin status
    if ($userId === $currentUser['id'] && !$isAdmin && $currentUser['is_admin']) {
        $errors[] = "You cannot remove your own admin status";
    }
    
    if (empty($errors)) {
        try {
            // Update user
            $stmt = $pdo->prepare("
                UPDATE users 
                SET first_name = ?, last_name = ?, email = ?, phone = ?, institution = ?, 
                    user_type = ?, is_admin = ?, is_teacher = ?, is_active = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$firstName, $lastName, $email, $phone, $institution, $userType, $isAdmin, $isTeacher, $isActive, $userId]);
            
            // Log activity
            logActivity($currentUser['id'], 'user_updated', "Updated user: $firstName $lastName (ID: $userId)");
            
            $_SESSION['success'] = "User updated successfully";
            redirect('manage_students.php');
            
        } catch(PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}

// Get user data
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $_SESSION['error'] = "User not found";
        redirect('manage_students.php');
    }
    
    // Set form values if not submitted
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $firstName = $user['first_name'];
        $lastName = $user['last_name'];
        $email = $user['email'];
        $phone = $user['phone'];
        $institution = $user['institution'];
        $userType = $user['user_type'];
        $isAdmin = $user['is_admin'];
        $isTeacher = $user['is_teacher'];
        $isActive = $user['is_active'];
    }
    
} catch(PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
    redirect('manage_students.php');
}

// Get user statistics
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as attendance_count FROM attendance WHERE user_id = ?");
    $stmt->execute([$userId]);
    $attendanceCount = $stmt->fetch()['attendance_count'];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as class_count FROM classes WHERE teacher_id = ?");
    $stmt->execute([$userId]);
    $classCount = $stmt->fetch()['class_count'];
    
} catch(PDOException $e) {
    $attendanceCount = $classCount = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - AI Face Recognition Attendance System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/admin.css">
</head>
<body>
    <!-- Dashboard Header -->
    <header class="dashboard-header">
        <div class="header-container">
            <div class="header-left">
                <h1><a href="admin_dashboard.php" style="text-decoration: none; color: inherit;">AI Attendance Admin</a></h1>
            </div>
            <nav class="dashboard-nav">
                <ul>
                    <li><a href="admin_dashboard.php" class="nav-link">Dashboard</a></li>
                    <li><a href="manage_students.php" class="nav-link active">Students</a></li>
                    <li><a href="attendance_report.php" class="nav-link">Reports</a></li>
                    <li><a href="view_all_attendance.php" class="nav-link">Attendance</a></li>
                    <li><a href="admin_profile.php" class="nav-link">Profile</a></li>
                </ul>
            </nav>
            <div class="header-right">
                <div class="user-menu">
                    <div class="user-avatar">
                        <span><?php echo strtoupper(substr($currentUser['first_name'], 0, 1) . substr($currentUser['last_name'], 0, 1)); ?></span>
                    </div>
                    <div class="user-dropdown">
                        <span class="user-name"><?php echo htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']); ?></span>
                        <small>Administrator</small>
                    </div>
                    <div class="dropdown-menu">
                        <a href="admin_profile.php">Edit Profile</a>
                        <a href="dashboard.php">User Dashboard</a>
                        <a href="logout.php">Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="dashboard-main">
        <div class="dashboard-container">
            <!-- Page Header -->
            <section class="page-header">
                <div class="header-content">
                    <div>
                        <h2>Edit User</h2>
                        <p>Modify user information and permissions</p>
                    </div>
                    <a href="manage_students.php" class="btn-secondary">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                            <path d="M19 12H5M12 19l-7-7 7-7" stroke="#6366F1" stroke-width="2"/>
                        </svg>
                        Back to Users
                    </a>
                </div>
            </section>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="edit-user-grid">
                <!-- Edit Form -->
                <div class="edit-card">
                    <div class="card-header">
                        <h3>User Information</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="edit-form">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="first_name">First Name</label>
                                    <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($firstName); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="last_name">Last Name</label>
                                    <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($lastName); ?>" required>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email Address</label>
                                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="phone">Phone Number</label>
                                <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($phone); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="institution">Institution</label>
                                <input type="text" id="institution" name="institution" value="<?php echo htmlspecialchars($institution); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="user_type">User Type</label>
                                <select id="user_type" name="user_type" required>
                                    <option value="student" <?php echo $userType === 'student' ? 'selected' : ''; ?>>Student</option>
                                    <option value="teacher" <?php echo $userType === 'teacher' ? 'selected' : ''; ?>>Teacher</option>
                                    <option value="admin" <?php echo $userType === 'admin' ? 'selected' : ''; ?>>Administrator</option>
                                </select>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <div class="checkbox-group">
                                        <label class="checkbox-label">
                                            <input type="checkbox" name="is_admin" <?php echo $isAdmin ? 'checked' : ''; ?>>
                                            <span class="checkbox-custom"></span>
                                            Administrator Access
                                        </label>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <div class="checkbox-group">
                                        <label class="checkbox-label">
                                            <input type="checkbox" name="is_teacher" <?php echo $isTeacher ? 'checked' : ''; ?>>
                                            <span class="checkbox-custom"></span>
                                            Teacher Access
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <div class="checkbox-group">
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="is_active" <?php echo $isActive ? 'checked' : ''; ?>>
                                        <span class="checkbox-custom"></span>
                                        Active Account
                                    </label>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn-primary">Update User</button>
                                <a href="manage_students.php" class="btn-secondary">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- User Statistics -->
                <div class="stats-card">
                    <div class="card-header">
                        <h3>User Statistics</h3>
                    </div>
                    <div class="card-body">
                        <div class="user-info">
                            <div class="user-avatar-large">
                                <?php if ($user['face_data']): ?>
                                    <img src="<?php echo UPLOAD_PATH . $user['face_data']; ?>" alt="Profile">
                                <?php else: ?>
                                    <span><?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?></span>
                                <?php endif; ?>
                            </div>
                            <h4><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h4>
                            <p><?php echo htmlspecialchars($user['email']); ?></p>
                        </div>
                        
                        <div class="stats-grid">
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $attendanceCount; ?></div>
                                <div class="stat-label">Attendance Records</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $classCount; ?></div>
                                <div class="stat-label">Classes Created</div>
                            </div>
                        </div>
                        
                        <div class="account-details">
                            <h5>Account Details</h5>
                            <div class="detail-row">
                                <span>User ID:</span>
                                <span><?php echo $user['id']; ?></span>
                            </div>
                            <div class="detail-row">
                                <span>Joined:</span>
                                <span><?php echo date('M j, Y', strtotime($user['created_at'])); ?></span>
                            </div>
                            <div class="detail-row">
                                <span>Last Updated:</span>
                                <span><?php echo date('M j, Y g:i A', strtotime($user['updated_at'])); ?></span>
                            </div>
                            <div class="detail-row">
                                <span>Status:</span>
                                <span class="status-badge status-<?php echo $user['is_active'] ? 'present' : 'absent'; ?>">
                                    <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="js/script.js"></script>
    <script src="js/dashboard.js"></script>
    <style>
        .edit-user-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
            margin-top: 2rem;
        }
        
        .edit-card, .stats-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 12px;
            overflow: hidden;
        }
        
        .card-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border);
            background: var(--bg-primary);
        }
        
        .card-header h3 {
            margin: 0;
            color: var(--text-primary);
            font-weight: 600;
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        .edit-form {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .form-group label {
            color: var(--text-secondary);
            font-weight: 500;
            font-size: 0.875rem;
        }
        
        .form-group input,
        .form-group select {
            padding: 0.75rem 1rem;
            background: var(--bg-primary);
            border: 1px solid var(--border);
            border-radius: 8px;
            color: var(--text-primary);
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            cursor: pointer;
            color: var(--text-primary);
            font-weight: 500;
        }
        
        .checkbox-label input[type="checkbox"] {
            display: none;
        }
        
        .checkbox-custom {
            width: 20px;
            height: 20px;
            border: 2px solid var(--border);
            border-radius: 4px;
            background: var(--bg-primary);
            position: relative;
            transition: all 0.3s ease;
        }
        
        .checkbox-label input[type="checkbox"]:checked + .checkbox-custom {
            background: var(--accent);
            border-color: var(--accent);
        }
        
        .checkbox-label input[type="checkbox"]:checked + .checkbox-custom::after {
            content: '✓';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            font-size: 12px;
            font-weight: bold;
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .user-info {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .user-avatar-large {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: var(--accent);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            overflow: hidden;
        }
        
        .user-avatar-large img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .user-avatar-large span {
            color: white;
            font-size: 1.5rem;
            font-weight: 600;
        }
        
        .user-info h4 {
            margin: 0 0 0.5rem 0;
            color: var(--text-primary);
        }
        
        .user-info p {
            margin: 0;
            color: var(--text-secondary);
            font-size: 0.875rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-item {
            text-align: center;
            padding: 1rem;
            background: var(--bg-primary);
            border-radius: 8px;
            border: 1px solid var(--border);
        }
        
        .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--accent);
        }
        
        .stat-label {
            font-size: 0.75rem;
            color: var(--text-secondary);
            margin-top: 0.25rem;
        }
        
        .account-details h5 {
            margin: 0 0 1rem 0;
            color: var(--text-primary);
            font-weight: 600;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem 0;
            border-bottom: 1px solid var(--border);
        }
        
        .detail-row:last-child {
            border-bottom: none;
        }
        
        .detail-row span:first-child {
            color: var(--text-secondary);
            font-size: 0.875rem;
        }
        
        .detail-row span:last-child {
            color: var(--text-primary);
            font-weight: 500;
        }
        
        @media (max-width: 768px) {
            .edit-user-grid {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
            }
        }
    </style>
</body>
</html>
