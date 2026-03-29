<?php
require_once 'config.php';
requireAdmin();

// Ensure session is available for error messages
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentUser = getCurrentUser();

// Get user ID from URL
$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($userId === 0) {
    $_SESSION['error'] = "Invalid user ID";
    redirect('manage_students.php');
}

// Handle deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $confirmDelete = isset($_POST['confirm_delete']) ? $_POST['confirm_delete'] : '';
    
    // Debug: Show what was submitted
    error_log("Delete attempt - User ID: $userId, Confirm: '$confirmDelete', Current User ID: {$currentUser['id']}");
    
    if ($confirmDelete === 'DELETE') {
        // Prevent admin from deleting themselves
        if ($userId === $currentUser['id']) {
            error_log("Admin tried to delete themselves");
            $_SESSION['error'] = "You cannot delete your own account";
            redirect('manage_students.php');
        }
        
        try {
            // Get user information for logging
            $stmt = $pdo->prepare("SELECT first_name, last_name, email FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $userToDelete = $stmt->fetch();
            
            if (!$userToDelete) {
                $_SESSION['error'] = "User not found";
                redirect('manage_students.php');
            }
            
            // Check if user has attendance records
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM attendance WHERE user_id = ?");
            $stmt->execute([$userId]);
            $attendanceCount = $stmt->fetch()['count'];
            
            // Check if user is a teacher with classes
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM classes WHERE teacher_id = ?");
            $stmt->execute([$userId]);
            $classCount = $stmt->fetch()['count'];
            
            // Start transaction
            $pdo->beginTransaction();
            
            // Delete in order to respect foreign key constraints
            // 1. Delete face recognition records first
            $stmt = $pdo->prepare("DELETE FROM face_recognition WHERE user_id = ?");
            $stmt->execute([$userId]);
            
            // 2. Delete attendance records
            $stmt = $pdo->prepare("DELETE FROM attendance WHERE user_id = ?");
            $stmt->execute([$userId]);
            
            // 3. Delete activity logs
            try {
                $stmt = $pdo->prepare("DELETE FROM activity_logs WHERE user_id = ?");
                $stmt->execute([$userId]);
            } catch(PDOException $e) {
                // If activity_logs table doesn't exist, continue
                error_log("Activity logs deletion failed: " . $e->getMessage());
            }
            
            // 4. Delete sessions
            try {
                $stmt = $pdo->prepare("DELETE FROM sessions WHERE user_id = ?");
                $stmt->execute([$userId]);
            } catch(PDOException $e) {
                // If sessions table doesn't exist, continue
                error_log("Sessions deletion failed: " . $e->getMessage());
            }
            
            // 5. Update classes to remove teacher reference
            $stmt = $pdo->prepare("UPDATE classes SET teacher_id = NULL WHERE teacher_id = ?");
            $stmt->execute([$userId]);
            
            // 6. Delete the user last
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            
            // Commit transaction
            $pdo->commit();
            
            // Delete face data file if exists (outside transaction)
            if ($userToDelete['face_data']) {
                $faceFilePath = UPLOAD_PATH . $userToDelete['face_data'];
                if (file_exists($faceFilePath)) {
                    unlink($faceFilePath);
                }
            }
            
            // Log activity (try-catch to prevent issues if table doesn't exist)
            try {
                logActivity($currentUser['id'], 'user_deleted', "Deleted user: {$userToDelete['first_name']} {$userToDelete['last_name']} (ID: $userId)");
            } catch(PDOException $e) {
                error_log("Activity logging failed: " . $e->getMessage());
            }
            
            $_SESSION['success'] = "User '{$userToDelete['first_name']} {$userToDelete['last_name']}' has been deleted successfully";
            redirect('manage_students.php');
            
        } catch(PDOException $e) {
            $pdo->rollBack();
            $errorMsg = "Error deleting user: " . $e->getMessage();
            error_log("Delete failed: " . $errorMsg);
            $_SESSION['error'] = $errorMsg;
            redirect('manage_students.php');
        } catch(Exception $e) {
            $pdo->rollBack();
            $errorMsg = "General error deleting user: " . $e->getMessage();
            error_log("Delete failed: " . $errorMsg);
            $_SESSION['error'] = $errorMsg;
            redirect('manage_students.php');
        }
    } else {
        error_log("Delete confirmation failed - got: '$confirmDelete'");
        $error = "Please type 'DELETE' to confirm";
    }
}

// Get user information
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $_SESSION['error'] = "User not found";
        redirect('manage_students.php');
    }
    
    // Get user statistics
    $stmt = $pdo->prepare("SELECT COUNT(*) as attendance_count FROM attendance WHERE user_id = ?");
    $stmt->execute([$userId]);
    $attendanceCount = $stmt->fetch()['attendance_count'];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as class_count FROM classes WHERE teacher_id = ?");
    $stmt->execute([$userId]);
    $classCount = $stmt->fetch()['class_count'];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as log_count FROM activity_logs WHERE user_id = ?");
    $stmt->execute([$userId]);
    $logCount = $stmt->fetch()['log_count'];
    
} catch(PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
    redirect('manage_students.php');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete User - AI Face Recognition Attendance System</title>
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
                        <h2>Delete User</h2>
                        <p>This action cannot be undone</p>
                    </div>
                    <a href="manage_students.php" class="btn-secondary">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                            <path d="M19 12H5M12 19l-7-7 7-7" stroke="#6366F1" stroke-width="2"/>
                        </svg>
                        Back to Users
                    </a>
                </div>
            </section>

            <!-- Warning Alert -->
            <div class="alert alert-warning">
                <div class="alert-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                        <path d="M12 9v4M12 17h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z" stroke="#F59E0B" stroke-width="2"/>
                    </svg>
                </div>
                <div class="alert-content">
                    <h4>Warning: This action is permanent!</h4>
                    <p>Deleting this user will permanently remove all their data including attendance records, activity logs, and face recognition data.</p>
                </div>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <div class="delete-content">
                <!-- User Information -->
                <div class="delete-card">
                    <div class="card-header">
                        <h3>User to Delete</h3>
                    </div>
                    <div class="card-body">
                        <div class="user-preview">
                            <div class="user-avatar">
                                <?php if ($user['face_data']): ?>
                                    <img src="<?php echo UPLOAD_PATH . $user['face_data']; ?>" alt="Profile">
                                <?php else: ?>
                                    <span><?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="user-details">
                                <h4><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h4>
                                <p><?php echo htmlspecialchars($user['email']); ?></p>
                                <div class="user-badges">
                                    <span class="user-type-badge type-<?php echo $user['user_type']; ?>">
                                        <?php echo ucfirst($user['user_type']); ?>
                                    </span>
                                    <span class="status-badge status-<?php echo $user['is_active'] ? 'present' : 'absent'; ?>">
                                        <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="user-stats">
                            <h5>User Statistics</h5>
                            <div class="stats-list">
                                <div class="stat-row">
                                    <span>Attendance Records:</span>
                                    <span><?php echo $attendanceCount; ?></span>
                                </div>
                                <div class="stat-row">
                                    <span>Classes Created:</span>
                                    <span><?php echo $classCount; ?></span>
                                </div>
                                <div class="stat-row">
                                    <span>Activity Logs:</span>
                                    <span><?php echo $logCount; ?></span>
                                </div>
                                <div class="stat-row">
                                    <span>Member Since:</span>
                                    <span><?php echo date('M j, Y', strtotime($user['created_at'])); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Deletion Form -->
                <div class="delete-card">
                    <div class="card-header">
                        <h3>Confirm Deletion</h3>
                    </div>
                    <div class="card-body">
                        <div class="warning-text">
                            <p>To confirm deletion, please type <strong>DELETE</strong> in the field below:</p>
                        </div>
                        
                        <form method="POST" class="delete-form">
                            <div class="form-group">
                                <label for="confirm_delete">Type "DELETE" to confirm</label>
                                <input type="text" id="confirm_delete" name="confirm_delete" 
                                       placeholder="DELETE" required
                                       pattern="DELETE"
                                       oninput="this.value = this.value.toUpperCase()">
                            </div>
                            
                            <div class="deletion-impact">
                                <h5>This will permanently delete:</h5>
                                <ul>
                                    <li>User profile and account information</li>
                                    <li>All attendance records (<?php echo $attendanceCount; ?> records)</li>
                                    <?php if ($classCount > 0): ?>
                                        <li>Teacher assignments from <?php echo $classCount; ?> classes</li>
                                    <?php endif; ?>
                                    <li>All activity logs and system interactions</li>
                                    <?php if ($user['face_data']): ?>
                                        <li>Face recognition data and images</li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn-danger">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                                        <polyline points="3,6 5,6 21,6" stroke="white" stroke-width="2"/>
                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" stroke="white" stroke-width="2"/>
                                    </svg>
                                    Delete User Permanently
                                </button>
                                <a href="manage_students.php" class="btn-secondary">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="js/script.js"></script>
    <script src="js/dashboard.js"></script>
    <style>
        .delete-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-top: 2rem;
        }
        
        .delete-card {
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
        
        .user-preview {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
            padding: 1rem;
            background: var(--bg-primary);
            border-radius: 8px;
            border: 1px solid var(--border);
        }
        
        .user-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--accent);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
        }
        
        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .user-avatar span {
            color: white;
            font-size: 1.25rem;
            font-weight: 600;
        }
        
        .user-details h4 {
            margin: 0 0 0.5rem 0;
            color: var(--text-primary);
        }
        
        .user-details p {
            margin: 0 0 0.75rem 0;
            color: var(--text-secondary);
            font-size: 0.875rem;
        }
        
        .user-badges {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .user-stats h5 {
            margin: 0 0 1rem 0;
            color: var(--text-primary);
            font-weight: 600;
        }
        
        .stats-list {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .stat-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem 0;
            border-bottom: 1px solid var(--border);
        }
        
        .stat-row:last-child {
            border-bottom: none;
        }
        
        .stat-row span:first-child {
            color: var(--text-secondary);
            font-size: 0.875rem;
        }
        
        .stat-row span:last-child {
            color: var(--text-primary);
            font-weight: 600;
        }
        
        .warning-text {
            margin-bottom: 1.5rem;
        }
        
        .warning-text p {
            margin: 0;
            color: var(--text-secondary);
            line-height: 1.5;
        }
        
        .delete-form {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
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
        
        .form-group input {
            padding: 0.75rem 1rem;
            background: var(--bg-primary);
            border: 1px solid var(--border);
            border-radius: 8px;
            color: var(--text-primary);
            font-size: 1rem;
            font-weight: 600;
            text-transform: uppercase;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        
        .deletion-impact {
            padding: 1rem;
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            border-radius: 8px;
        }
        
        .deletion-impact h5 {
            margin: 0 0 0.75rem 0;
            color: #EF4444;
            font-weight: 600;
        }
        
        .deletion-impact ul {
            margin: 0;
            padding-left: 1.25rem;
            color: var(--text-secondary);
        }
        
        .deletion-impact li {
            margin-bottom: 0.5rem;
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .btn-danger {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: #EF4444;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-danger:hover {
            background: #DC2626;
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
        }
        
        .alert-warning {
            background: rgba(245, 158, 11, 0.1);
            border: 1px solid rgba(245, 158, 11, 0.2);
            color: #F59E0B;
            padding: 1rem;
            border-radius: 8px;
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .alert-icon {
            flex-shrink: 0;
            margin-top: 0.125rem;
        }
        
        .alert-content h4 {
            margin: 0 0 0.5rem 0;
            font-weight: 600;
        }
        
        .alert-content p {
            margin: 0;
            line-height: 1.5;
        }
        
        @media (max-width: 768px) {
            .delete-content {
                grid-template-columns: 1fr;
            }
            
            .user-preview {
                flex-direction: column;
                text-align: center;
            }
            
            .form-actions {
                flex-direction: column;
            }
        }
    </style>
</body>
</html>
