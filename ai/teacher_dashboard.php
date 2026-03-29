<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();

// Redirect non-teachers to student dashboard
if (!isset($user['is_teacher']) || $user['is_teacher'] != 1) {
    redirect('student_dashboard.php');
}

// Get teacher's classes
try {
    $stmt = $pdo->prepare("SELECT * FROM classes WHERE teacher_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user['id']]);
    $classes = $stmt->fetchAll();
    
    // Debug: Output classes for testing
    error_log("Classes found: " . print_r($classes, true));
    
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
    $classes = [];
    error_log("Database error fetching classes: " . $e->getMessage());
}

// Get teacher statistics
try {
    $stmt = $pdo->prepare("SELECT 
        COUNT(*) as total_classes,
        (SELECT COUNT(*) FROM attendance WHERE class_id IN (SELECT id FROM classes WHERE teacher_id = ?)) as total_attendance,
        (SELECT COUNT(DISTINCT user_id) FROM attendance WHERE class_id IN (SELECT id FROM classes WHERE teacher_id = ?)) as unique_students,
        (SELECT COUNT(*) FROM attendance WHERE class_id IN (SELECT id FROM classes WHERE teacher_id = ?) AND DATE(date) = CURDATE()) as today_attendance
        FROM classes WHERE teacher_id = ?");
    $stmt->execute([$user['id'], $user['id'], $user['id'], $user['id']]);
    $stats = $stmt->fetch();
} catch(PDOException $e) {
    $stats = ['total_classes' => 0, 'total_attendance' => 0, 'unique_students' => 0, 'today_attendance' => 0];
}

// Get recent activity
try {
    $stmt = $pdo->prepare("SELECT a.*, c.class_name, u.first_name, u.last_name 
                          FROM attendance a 
                          JOIN classes c ON a.class_id = c.id 
                          JOIN users u ON a.user_id = u.id 
                          WHERE c.teacher_id = ? 
                          ORDER BY a.check_in DESC LIMIT 5");
    $stmt->execute([$user['id']]);
    $recentActivity = $stmt->fetchAll();
} catch(PDOException $e) {
    $recentActivity = [];
}

// Handle class creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_class') {
    $className = sanitizeInput($_POST['class_name'] ?? '');
    $classCode = sanitizeInput($_POST['class_code'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    
    $errors = [];
    
    if (empty($className)) {
        $errors[] = "Class name is required";
    }
    
    if (empty($classCode)) {
        $errors[] = "Class code is required";
    } elseif (strlen($classCode) < 3) {
        $errors[] = "Class code must be at least 3 characters";
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO classes (class_name, class_code, description, teacher_id) VALUES (?, ?, ?, ?)");
            $result = $stmt->execute([$className, $classCode, $description, $user['id']]);
            
            // Debug: Check if insert was successful
            error_log("Insert result: " . ($result ? 'true' : 'false'));
            error_log("Insert data: " . print_r([$className, $classCode, $description, $user['id']], true));
            
            if ($result) {
                $_SESSION['success'] = "Class created successfully!";
                redirect('teacher_dashboard.php');
            } else {
                $errors[] = "Failed to create class. Please try again.";
            }
        } catch(PDOException $e) {
            // Debug: Log the actual error
            error_log("Database error during insert: " . $e->getMessage());
            
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                $errors[] = "Class code already exists";
            } else {
                $errors[] = "Database error: " . $e->getMessage();
            }
        }
    }
}

// Handle class deletion
if (isset($_GET['delete_class']) && is_numeric($_GET['delete_class'])) {
    $classId = $_GET['delete_class'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM classes WHERE id = ? AND teacher_id = ?");
        $stmt->execute([$classId, $user['id']]);
        
        $_SESSION['success'] = "Class deleted successfully!";
        redirect('teacher_dashboard.php');
    } catch(PDOException $e) {
        $error = "Error deleting class: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - AI Face Recognition Attendance System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <style>
        .stats-spacer {
            height: 2rem;
            margin-bottom: 1rem;
        }
        
        .modern-form-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05), 0 1px 3px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }
        
        .modern-form-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08), 0 2px 6px rgba(0, 0, 0, 0.15);
        }
        
        .modern-form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }
        
        .modern-form-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.75rem;
            font-weight: 600;
            color: #374151;
            font-size: 0.95rem;
            transition: color 0.3s ease;
        }
        
        .modern-form-label svg {
            transition: transform 0.3s ease;
        }
        
        .modern-form-group:focus-within .modern-form-label {
            color: #6366F1;
        }
        
        .modern-form-group:focus-within .modern-form-label svg {
            transform: scale(1.1);
        }
        
        .modern-input, .modern-textarea {
            width: 100%;
            padding: 1rem 1.25rem;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(5px);
        }
        
        .modern-input:focus, .modern-textarea:focus {
            outline: none;
            border-color: #6366F1;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
            background: white;
            transform: translateY(-1px);
        }
        
        .modern-textarea {
            resize: vertical;
            min-height: 100px;
            font-family: inherit;
        }
        
        .modern-input::placeholder, .modern-textarea::placeholder {
            color: #9ca3af;
            font-style: italic;
        }
        
        .modern-btn {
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
        
        .modern-btn-primary {
            background: linear-gradient(135deg, #6366F1 0%, #4f46e5 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
        }
        
        .modern-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(99, 102, 241, 0.4);
        }
        
        .modern-btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }
        
        .modern-btn-primary:hover::before {
            left: 100%;
        }
        
        .modern-empty-state {
            text-align: center;
            padding: 3rem 2rem;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-radius: 16px;
            border: 2px dashed #cbd5e1;
            transition: all 0.3s ease;
        }
        
        .modern-empty-state:hover {
            border-color: #6366F1;
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
        }
        
        .modern-empty-state svg {
            width: 80px;
            height: 80px;
            margin-bottom: 1.5rem;
            opacity: 0.6;
            transition: all 0.3s ease;
        }
        
        .modern-empty-state:hover svg {
            opacity: 1;
            transform: scale(1.05);
        }
        
        .modern-empty-state h4 {
            margin: 0 0 0.5rem 0;
            font-size: 1.25rem;
            color: #374151;
            font-weight: 600;
        }
        
        .modern-empty-state p {
            margin: 0;
            font-size: 0.95rem;
            line-height: 1.6;
            color: #6b7280;
        }
        
        .form-input-wrapper {
            position: relative;
        }
        
        .form-input-icon {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            transition: color 0.3s ease;
            pointer-events: none;
        }
        
        .modern-input:focus ~ .form-input-icon {
            color: #6366F1;
        }
        
        .modern-class-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05), 0 1px 3px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
            margin-bottom: 1rem;
        }
        
        .modern-class-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08), 0 2px 6px rgba(0, 0, 0, 0.15);
        }
        
        .item-content h4 {
            color: #1f2937;
            font-size: 1.25rem;
            font-weight: 700;
            margin: 0 0 0.5rem 0;
        }
        
        .item-content p {
            color: #6b7280;
            font-size: 1rem;
            line-height: 1.5;
            margin: 0 0 1rem 0;
        }
        
        .item-meta {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #6b7280;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .item-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-left: auto;
        }
        
        .modern-btn-secondary {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            color: #667eea;
            border: 2px solid #667eea;
            box-shadow: 0 2px 8px rgba(102, 126, 234, 0.1);
            padding: 0.75rem 1.5rem;
            font-size: 0.875rem;
            font-weight: 600;
            border-radius: 12px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .modern-btn-secondary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(102, 126, 234, 0.2), transparent);
            transition: left 0.5s ease;
        }
        
        .modern-btn-secondary:hover::before {
            left: 100%;
        }
        
        .modern-btn-secondary:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }
        
        .modern-btn-secondary svg {
            width: 16px;
            height: 16px;
            transition: transform 0.3s ease;
        }
        
        .modern-btn-secondary:hover svg {
            transform: scale(1.1);
        }
        
        .modern-btn-danger {
            background: linear-gradient(135deg, #ffffff 0%, #fef2f2 100%);
            color: #ef4444;
            border: 2px solid #ef4444;
            box-shadow: 0 2px 8px rgba(239, 68, 68, 0.1);
            padding: 0.75rem 1.5rem;
            font-size: 0.875rem;
            font-weight: 600;
            border-radius: 12px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .modern-btn-danger::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(239, 68, 68, 0.2), transparent);
            transition: left 0.5s ease;
        }
        
        .modern-btn-danger:hover::before {
            left: 100%;
        }
        
        .modern-btn-danger:hover {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
        }
        
        .modern-btn-danger svg {
            width: 16px;
            height: 16px;
            transition: transform 0.3s ease;
        }
        
        .modern-btn-danger:hover svg {
            transform: scale(1.1);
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
                        <li><a href="teacher_dashboard.php" class="nav-link active">Dashboard</a></li>
                        <li><a href="teacher_profile.php" class="nav-link">Profile</a></li>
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

    <!-- Main Dashboard Content -->
    <main class="dashboard-main">
        <div class="dashboard-container">
            <!-- Welcome Section -->
            <section class="welcome-section">
                <div class="welcome-content">
                    <h2>Welcome back, <?php echo htmlspecialchars($user['first_name']); ?>!</h2>
                    <p>Manage your classes and monitor student attendance</p>
                </div>
            </section>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $error): ?>
                        <div><?php echo htmlspecialchars($error); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Statistics Overview -->
            <section class="admin-stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" stroke="#6366F1" stroke-width="2"/>
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" stroke="#6366F1" stroke-width="2"/>
                            <path d="M9 7h6M9 11h4M9 15h4" stroke="#6366F1" stroke-width="2"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['total_classes']; ?></h3>
                        <p>Total Classes</p>
                        <span class="stat-period">Created</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none">
                            <rect x="3" y="4" width="18" height="16" rx="2" stroke="#22C55E" stroke-width="2"/>
                            <path d="M8 8h8M8 12h8M8 16h5" stroke="#22C55E" stroke-width="2"/>
                            <circle cx="12" cy="8" r="1" fill="#22C55E"/>
                            <circle cx="12" cy="12" r="1" fill="#22C55E"/>
                            <circle cx="12" cy="16" r="1" fill="#22C55E"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['total_attendance']; ?></h3>
                        <p>Total Attendance</p>
                        <span class="stat-period">Records</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" stroke="#F59E0B" stroke-width="2"/>
                            <circle cx="9" cy="7" r="4" stroke="#F59E0B" stroke-width="2"/>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87" stroke="#F59E0B" stroke-width="2"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75" stroke="#F59E0B" stroke-width="2"/>
                            <circle cx="9" cy="7" r="1.5" fill="#F59E0B"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['unique_students']; ?></h3>
                        <p>Unique Students</p>
                        <span class="stat-period">Active</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none">
                            <circle cx="12" cy="12" r="10" stroke="#EF4444" stroke-width="2"/>
                            <path d="M12 6v6l4 2" stroke="#EF4444" stroke-width="2"/>
                            <circle cx="12" cy="12" r="2" fill="#EF4444"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['today_attendance']; ?></h3>
                        <p>Today's Attendance</p>
                        <span class="stat-period">Checked in</span>
                    </div>
                </div>
            </section>

            <div class="stats-spacer"></div>

            <!-- Quick Actions -->
            <section class="quick-actions">
                <h3>Quick Actions</h3>
                <div class="actions-grid">
                    <a href="#" onclick="document.querySelector('.dashboard-form').scrollIntoView({behavior: 'smooth'}); return false;" class="action-card">
                        <div class="action-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none">
                                <circle cx="12" cy="12" r="10" stroke="#6366F1" stroke-width="2"/>
                                <line x1="12" y1="8" x2="12" y2="16" stroke="#6366F1" stroke-width="2"/>
                                <line x1="8" y1="12" x2="16" y2="12" stroke="#6366F1" stroke-width="2"/>
                            </svg>
                        </div>
                        <h4>Create Class</h4>
                        <p>Add new class</p>
                    </a>
                    
                    <a href="#classes-section" class="action-card">
                        <div class="action-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none">
                                <rect x="3" y="4" width="18" height="16" rx="2" stroke="#22C55E" stroke-width="2"/>
                                <path d="M8 8h8M8 12h8M8 16h5" stroke="#22C55E" stroke-width="2"/>
                            </svg>
                        </div>
                        <h4>View Classes</h4>
                        <p>Manage your classes</p>
                    </a>
                    
                    <a href="#activity-section" class="action-card">
                        <div class="action-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none">
                                <path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" stroke="#10B981" stroke-width="2"/>
                            </svg>
                        </div>
                        <h4>Recent Activity</h4>
                        <p>Student updates</p>
                    </a>
                    
                    <a href="teacher_profile.php" class="action-card">
                        <div class="action-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" stroke="#6366F1" stroke-width="2"/>
                                <circle cx="9" cy="7" r="4" stroke="#6366F1" stroke-width="2"/>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87" stroke="#6366F1" stroke-width="2"/>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75" stroke="#6366F1" stroke-width="2"/>
                            </svg>
                        </div>
                        <h4>Profile</h4>
                        <p>Edit your profile</p>
                    </a>
                </div>
            </section>

            <div class="dashboard-grid">
                <!-- Add New Class -->
                <section class="content-section" id="create-class-section">
                    <div class="section-header">
                        <h3>
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                                <path d="M12 4v16m8-8H4" stroke="#6366F1" stroke-width="2"/>
                            </svg>
                            Create New Class
                        </h3>
                        <p>Set up a new class for attendance tracking</p>
                    </div>
                    <?php if (empty($classes)): ?>
                        <div class="modern-empty-state">
                            <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="#6366F1">
                                <path d="M12 2L2 7v10c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V7l-10-5z"/>
                                <path d="M9 12l2 2 4-4" stroke="#6366F1" stroke-width="2"/>
                            </svg>
                            <h4>No Classes Yet</h4>
                            <p>Start by creating your first class to manage attendance tracking.</p>
                        </div>
                    <?php endif; ?>
                    <div class="modern-form-card">
                        <form method="POST" class="dashboard-form">
                            <input type="hidden" name="action" value="add_class">
                            
                            <div class="modern-form-group">
                                <label class="modern-form-label" for="class_name">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" stroke="#6366F1" stroke-width="2"/>
                                        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" stroke="#6366F1" stroke-width="2"/>
                                    </svg>
                                    Class Name *
                                </label>
                                <div class="form-input-wrapper">
                                    <input type="text" id="class_name" name="class_name" required 
                                           class="modern-input"
                                           placeholder="e.g., Mathematics 101" value="<?php echo htmlspecialchars($_POST['class_name'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="modern-form-group">
                                <label class="modern-form-label" for="class_code">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                        <path d="M10 2v20M14 2v20M4 7h16M4 17h16" stroke="#6366F1" stroke-width="2"/>
                                    </svg>
                                    Class Code *
                                </label>
                                <div class="form-input-wrapper">
                                    <input type="text" id="class_code" name="class_code" required 
                                           class="modern-input"
                                           placeholder="e.g., MATH101" value="<?php echo htmlspecialchars($_POST['class_code'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="modern-form-group">
                                <label class="modern-form-label" for="description">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                        <path d="M4 6h16M4 12h16M4 18h7" stroke="#6366F1" stroke-width="2"/>
                                    </svg>
                                    Description
                                </label>
                                <div class="form-input-wrapper">
                                    <textarea id="description" name="description" 
                                              class="modern-textarea"
                                              placeholder="Optional: Add class description, schedule, or important notes..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                                </div>
                            </div>
                            
                            <button type="submit" class="modern-btn modern-btn-primary">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                                    <path d="M12 4v16m8-8H4" stroke="white" stroke-width="2"/>
                                </svg>
                                Create Class
                            </button>
                        </form>
                    </div>
                </section>

                <!-- My Classes -->
                <section class="content-section" id="classes-section">
                    <div class="section-header">
                        <h3>
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                                <rect x="3" y="4" width="18" height="16" rx="2" stroke="#22C55E" stroke-width="2"/>
                                <path d="M8 8h8M8 12h8M8 16h5" stroke="#22C55E" stroke-width="2"/>
                            </svg>
                            My Classes
                        </h3>
                        <p>Manage your active classes</p>
                    </div>
                    <?php if (empty($classes)): ?>
                        <div class="modern-empty-state">
                            <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="#22C55E">
                                <rect x="3" y="4" width="18" height="16" rx="2"/>
                                <path d="M8 8h8M8 12h8M8 16h5"/>
                            </svg>
                            <h4>No Classes Created</h4>
                            <p>Create your first class to get started with attendance management.</p>
                        </div>
                    <?php else: ?>
                        <div class="data-list">
                            <?php foreach ($classes as $class): ?>
                                <div class="list-item modern-class-card">
                                    <div class="item-content">
                                        <div class="item-header">
                                            <h4><?php echo htmlspecialchars($class['class_name']); ?></h4>
                                            <span class="item-badge"><?php echo htmlspecialchars($class['class_code']); ?></span>
                                        </div>
                                        <p><?php echo htmlspecialchars($class['description'] ?? 'No description available'); ?></p>
                                        <div class="item-meta">
                                            <span class="meta-item">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none">
                                                    <circle cx="12" cy="12" r="10" stroke="#9CA3AF" stroke-width="2"/>
                                                    <path d="M12 6v6l4 2" stroke="#9CA3AF" stroke-width="2"/>
                                                </svg>
                                                Created <?php echo date('M j, Y', strtotime($class['created_at'])); ?>
                                            </span>
                                            <span class="meta-item">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none">
                                                    <rect x="3" y="4" width="18" height="16" rx="2" stroke="#9CA3AF" stroke-width="2"/>
                                                    <path d="M8 8h8M8 12h8M8 16h5" stroke="#9CA3AF" stroke-width="2"/>
                                                </svg>
                                                <?php 
                                                    // Get attendance count for this class
                                                    try {
                                                        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM attendance WHERE class_id = ?");
                                                        $stmt->execute([$class['id']]);
                                                        $attendanceCount = $stmt->fetch()['count'];
                                                        echo $attendanceCount . ' attendance records';
                                                    } catch(PDOException $e) {
                                                        echo '0 attendance records';
                                                    }
                                                ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="item-actions">
                                        <a href="view_class_attendance.php?id=<?php echo $class['id']; ?>" class="btn-secondary modern-btn-secondary">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke="currentColor" stroke-width="2"/>
                                                <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="2"/>
                                            </svg>
                                            View Attendance
                                        </a>
                                        <a href="teacher_dashboard.php?delete_class=<?php echo $class['id']; ?>" 
                                           class="btn-danger modern-btn-danger" 
                                           onclick="return confirm('Are you sure you want to delete this class? All attendance records will be preserved.')">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                                <path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6h14zM10 11v6M14 11v6" stroke="currentColor" stroke-width="2"/>
                                            </svg>
                                            Delete
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </div>

            <!-- Recent Activity -->
            <section class="content-section" id="activity-section">
                <div class="section-header">
                    <h3>
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                            <path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" stroke="#10B981" stroke-width="2"/>
                        </svg>
                        Recent Activity
                    </h3>
                    <p>Latest student attendance updates</p>
                </div>
                <?php if (empty($recentActivity)): ?>
                    <div class="empty-state">
                        <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="#9CA3AF">
                            <path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <h4>No Recent Activity</h4>
                        <p>Students will start appearing here as they mark attendance for your classes.</p>
                    </div>
                <?php else: ?>
                    <div class="activity-list">
                        <?php foreach ($recentActivity as $activity): ?>
                            <div class="activity-item">
                                <div class="activity-avatar">
                                    <?php echo strtoupper(substr($activity['first_name'], 0, 1) . substr($activity['last_name'], 0, 1)); ?>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-header">
                                        <h4><?php echo htmlspecialchars($activity['first_name'] . ' ' . $activity['last_name']); ?></h4>
                                        <span class="activity-status present">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none">
                                                <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2"/>
                                                <path d="M8 12l2 2 4-4" stroke="currentColor" stroke-width="2"/>
                                            </svg>
                                            Present
                                        </span>
                                    </div>
                                    <p>Marked attendance for <strong><?php echo htmlspecialchars($activity['class_name']); ?></strong></p>
                                    <div class="activity-meta">
                                        <span class="meta-time">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none">
                                                <circle cx="12" cy="12" r="10" stroke="#9CA3AF" stroke-width="2"/>
                                                <path d="M12 6v6l4 2" stroke="#9CA3AF" stroke-width="2"/>
                                            </svg>
                                            <?php echo date('M j, h:i A', strtotime($activity['check_in'])); ?>
                                        </span>
                                        <span class="meta-class">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none">
                                                <rect x="3" y="4" width="18" height="16" rx="2" stroke="#9CA3AF" stroke-width="2"/>
                                            </svg>
                                            <?php echo htmlspecialchars($activity['class_code']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>
</body>
</html>
