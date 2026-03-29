<?php
require_once 'config.php';
requireAdmin();

$user = getCurrentUser();

// Get admin statistics with error handling and dynamic data
try {
    // Total users
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_users FROM users WHERE 1=1");
    $stmt->execute();
    $totalUsers = $stmt->fetch()['total_users'];
    
    // Total students
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_students FROM users WHERE user_type = ?");
    $stmt->execute(['student']);
    $totalStudents = $stmt->fetch()['total_students'];
    
    // Total teachers
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_teachers FROM users WHERE user_type = ?");
    $stmt->execute(['teacher']);
    $totalTeachers = $stmt->fetch()['total_teachers'];
    
    // Total admins
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_admins FROM users WHERE is_admin = ?");
    $stmt->execute([1]);
    $totalAdmins = $stmt->fetch()['total_admins'];
    
    // Today's attendance
    $stmt = $pdo->prepare("SELECT COUNT(*) as today_attendance FROM attendance WHERE DATE(date) = CURDATE()");
    $stmt->execute();
    $todayAttendance = $stmt->fetch()['today_attendance'];
    
    // This month's attendance
    $stmt = $pdo->prepare("SELECT COUNT(*) as month_attendance FROM attendance WHERE MONTH(date) = MONTH(CURDATE()) AND YEAR(date) = YEAR(CURDATE())");
    $stmt->execute();
    $monthAttendance = $stmt->fetch()['month_attendance'];
    
    // Attendance rate for today
    $stmt = $pdo->prepare("SELECT COUNT(*) as present_today FROM attendance WHERE DATE(date) = CURDATE() AND status = 'present'");
    $stmt->execute();
    $presentToday = $stmt->fetch()['present_today'];
    
    $attendanceRate = $totalUsers > 0 ? round(($presentToday / $totalUsers) * 100, 1) : 0;
    
    // Recent registrations (last 7 days)
    $stmt = $pdo->prepare("SELECT * FROM users WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) ORDER BY created_at DESC LIMIT 5");
    $stmt->execute();
    $recentUsers = $stmt->fetchAll();
    
    // Recent attendance (last 24 hours)
    $stmt = $pdo->prepare("SELECT a.*, u.first_name, u.last_name, u.email, u.user_type FROM attendance a JOIN users u ON a.user_id = u.id WHERE a.date >= DATE_SUB(NOW(), INTERVAL 24 HOUR) ORDER BY a.date DESC, a.check_in DESC LIMIT 5");
    $stmt->execute();
    $recentAttendance = $stmt->fetchAll();
    
    // Activity logs (last 10 activities) - with error handling
    try {
        $stmt = $pdo->prepare("SELECT al.*, u.first_name, u.last_name FROM activity_logs al JOIN users u ON al.user_id = u.id ORDER BY al.created_at DESC LIMIT 10");
        $stmt->execute();
        $activityLogs = $stmt->fetchAll();
    } catch(PDOException $e) {
        // Table doesn't exist or other error, set empty array
        $activityLogs = [];
        // Log the error for debugging
        error_log("Activity logs error: " . $e->getMessage());
    }
    
    // System statistics
    $stmt = $pdo->prepare("SELECT 
        COUNT(*) as total_attendance_records,
        COUNT(DISTINCT user_id) as unique_users_attended,
        COUNT(DISTINCT DATE(date)) as unique_attendance_days
        FROM attendance");
    $stmt->execute();
    $systemStats = $stmt->fetch();
    
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
    // Set default values to prevent errors
    $totalUsers = $totalStudents = $totalTeachers = $totalAdmins = 0;
    $todayAttendance = $monthAttendance = $presentToday = 0;
    $attendanceRate = 0;
    $recentUsers = $recentAttendance = $activityLogs = [];
    $systemStats = ['total_attendance_records' => 0, 'unique_users_attended' => 0, 'unique_attendance_days' => 0];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - AI Face Recognition Attendance System</title>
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
                    <li><a href="admin_dashboard.php" class="nav-link active">Dashboard</a></li>
                    <li><a href="manage_students.php" class="nav-link">Students</a></li>
                    <li><a href="attendance_report.php" class="nav-link">Reports</a></li>
                    <li><a href="view_all_attendance.php" class="nav-link">Attendance</a></li>
                    <li><a href="admin_profile.php" class="nav-link">Profile</a></li>
                </ul>
            </nav>
            <div class="header-right">
                <div class="user-menu">
                    <div class="user-avatar">
                        <span><?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?></span>
                    </div>
                    <div class="user-dropdown">
                        <span class="user-name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></span>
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

    <!-- Main Dashboard Content -->
    <main class="dashboard-main">
        <div class="dashboard-container">
            <!-- Page Header -->
            <section class="page-header">
                <h2>Admin Dashboard</h2>
                <p>System overview and management controls</p>
            </section>

            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <!-- Admin Stats Grid -->
            <section class="admin-stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                            <circle cx="12" cy="12" r="10" stroke="#6366F1" stroke-width="2"/>
                            <path d="M12 6v6l4 2" stroke="#6366F1" stroke-width="2"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $totalUsers ?? 0; ?></h3>
                        <p>Total Users</p>
                        <span class="stat-period">All time</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" stroke="#22C55E" stroke-width="2"/>
                            <circle cx="9" cy="7" r="4" stroke="#22C55E" stroke-width="2"/>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87" stroke="#22C55E" stroke-width="2"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75" stroke="#22C55E" stroke-width="2"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $totalStudents ?? 0; ?></h3>
                        <p>Total Students</p>
                        <span class="stat-period">Active</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" stroke="#F59E0B" stroke-width="2"/>
                            <circle cx="9" cy="7" r="4" stroke="#F59E0B" stroke-width="2"/>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87" stroke="#F59E0B" stroke-width="2"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75" stroke="#F59E0B" stroke-width="2"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $totalTeachers ?? 0; ?></h3>
                        <p>Total Teachers</p>
                        <span class="stat-period">Active</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" stroke="#EF4444" stroke-width="2"/>
                            <circle cx="9" cy="7" r="4" stroke="#EF4444" stroke-width="2"/>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87" stroke="#EF4444" stroke-width="2"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75" stroke="#EF4444" stroke-width="2"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $totalAdmins ?? 0; ?></h3>
                        <p>Total Admins</p>
                        <span class="stat-period">Active</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                            <rect x="3" y="4" width="18" height="16" rx="2" stroke="#10B981" stroke-width="2"/>
                            <path d="M8 8h8M8 12h8M8 16h5" stroke="#10B981" stroke-width="2"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $todayAttendance ?? 0; ?></h3>
                        <p>Today's Attendance</p>
                        <span class="stat-period"><?php echo date('M j, Y'); ?></span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                            <path d="M12 2L2 7l10 5 10-5-10-5z" stroke="#8B5CF6" stroke-width="2"/>
                            <path d="M2 17l10 5 10-5M2 12l10 5 10-5" stroke="#8B5CF6" stroke-width="2"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $attendanceRate ?? 0; ?>%</h3>
                        <p>Attendance Rate</p>
                        <span class="stat-period">Today</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                            <rect x="3" y="4" width="18" height="16" rx="2" stroke="#F59E0B" stroke-width="2"/>
                            <path d="M8 8h8M8 12h8M8 16h5" stroke="#F59E0B" stroke-width="2"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $systemStats['total_attendance_records'] ?? 0; ?></h3>
                        <p>Total Records</p>
                        <span class="stat-period">All time</span>
                    </div>
                </div>
            </section>

            <!-- Quick Actions -->
            <section class="quick-actions">
                <h3>Quick Actions</h3>
                <div class="actions-grid">
                    <a href="add_student.php" class="action-card">
                        <div class="action-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none">
                                <circle cx="12" cy="12" r="10" stroke="#6366F1" stroke-width="2"/>
                                <line x1="12" y1="8" x2="12" y2="16" stroke="#6366F1" stroke-width="2"/>
                                <line x1="8" y1="12" x2="16" y2="12" stroke="#6366F1" stroke-width="2"/>
                            </svg>
                        </div>
                        <h4>Add Student</h4>
                        <p>Register new student</p>
                    </a>
                    
                    <a href="manage_students.php" class="action-card">
                        <div class="action-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" stroke="#6366F1" stroke-width="2"/>
                                <circle cx="9" cy="7" r="4" stroke="#6366F1" stroke-width="2"/>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87" stroke="#6366F1" stroke-width="2"/>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75" stroke="#6366F1" stroke-width="2"/>
                            </svg>
                        </div>
                        <h4>Manage Students</h4>
                        <p>View and edit students</p>
                    </a>
                    
                    <a href="attendance_report.php" class="action-card">
                        <div class="action-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none">
                                <rect x="3" y="4" width="18" height="16" rx="2" stroke="#6366F1" stroke-width="2"/>
                                <path d="M8 8h8M8 12h8M8 16h5" stroke="#6366F1" stroke-width="2"/>
                            </svg>
                        </div>
                        <h4>View Reports</h4>
                        <p>Attendance analytics</p>
                    </a>
                    
                    <a href="view_all_attendance.php" class="action-card">
                        <div class="action-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none">
                                <rect x="3" y="4" width="18" height="16" rx="2" stroke="#6366F1" stroke-width="2"/>
                                <path d="M8 8h8M8 12h8M8 16h5" stroke="#6366F1" stroke-width="2"/>
                            </svg>
                        </div>
                        <h4>All Attendance</h4>
                        <p>View all records</p>
                    </a>
                </div>
            </section>

            <!-- Recent Activity -->
            <div class="recent-activity-grid">
                <!-- Recent Users -->
                <section class="recent-users">
                    <div class="section-header">
                        <h3>Recent Users (7 Days)</h3>
                        <a href="manage_students.php" class="view-all">View All</a>
                    </div>
                    <div class="users-list">
                        <?php if (empty($recentUsers)): ?>
                            <p class="no-activity">No recent users found</p>
                        <?php else: ?>
                            <?php foreach ($recentUsers as $recentUser): ?>
                                <div class="user-item">
                                    <div class="user-avatar-small">
                                        <span><?php echo strtoupper(substr($recentUser['first_name'], 0, 1) . substr($recentUser['last_name'], 0, 1)); ?></span>
                                    </div>
                                    <div class="user-info">
                                        <div class="user-name"><?php echo htmlspecialchars($recentUser['first_name'] . ' ' . $recentUser['last_name']); ?></div>
                                        <div class="user-details">
                                            <span class="user-type"><?php echo ucfirst($recentUser['user_type']); ?></span>
                                            <span class="user-email"><?php echo htmlspecialchars($recentUser['email']); ?></span>
                                        </div>
                                        <div class="user-date">
                                            Joined <?php echo date('M j, Y', strtotime($recentUser['created_at'])); ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- Recent Attendance -->
                <section class="recent-attendance-admin">
                    <div class="section-header">
                        <h3>Recent Attendance (24 Hours)</h3>
                        <a href="view_all_attendance.php" class="view-all">View All</a>
                    </div>
                    <div class="attendance-list">
                        <?php if (empty($recentAttendance)): ?>
                            <p class="no-activity">No recent attendance found</p>
                        <?php else: ?>
                            <?php foreach ($recentAttendance as $attendance): ?>
                                <div class="attendance-item-admin">
                                    <div class="attendance-info">
                                        <div class="attendance-user">
                                            <?php echo htmlspecialchars($attendance['first_name'] . ' ' . $attendance['last_name']); ?>
                                        </div>
                                        <div class="attendance-details">
                                            <span class="attendance-date"><?php echo date('M j, Y', strtotime($attendance['date'])); ?></span>
                                            <span class="attendance-time"><?php echo date('h:i A', strtotime($attendance['check_in'])); ?></span>
                                            <span class="attendance-status status-<?php echo $attendance['status']; ?>">
                                                <?php echo ucfirst($attendance['status']); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- Activity Logs -->
                <section class="activity-logs">
                    <div class="section-header">
                        <h3>System Activity</h3>
                        <a href="#" class="view-all">View All</a>
                    </div>
                    <div class="logs-list">
                        <?php if (empty($activityLogs)): ?>
                            <p class="no-activity">No recent activity found</p>
                        <?php else: ?>
                            <?php foreach ($activityLogs as $log): ?>
                                <div class="log-item">
                                    <div class="log-icon">
                                        <?php if ($log['action'] === 'user_added'): ?>
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" stroke="#22C55E" stroke-width="2"/>
                                                <circle cx="8.5" cy="7" r="4" stroke="#22C55E" stroke-width="2"/>
                                                <line x1="20" y1="8" x2="20" y2="14" stroke="#22C55E" stroke-width="2"/>
                                                <line x1="23" y1="11" x2="17" y2="11" stroke="#22C55E" stroke-width="2"/>
                                            </svg>
                                        <?php else: ?>
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                                <circle cx="12" cy="12" r="10" stroke="#6366F1" stroke-width="2"/>
                                                <polyline points="12,6 12,12 16,14" stroke="#6366F1" stroke-width="2"/>
                                            </svg>
                                        <?php endif; ?>
                                    </div>
                                    <div class="log-content">
                                        <div class="log-action">
                                            <?php echo htmlspecialchars($log['first_name'] . ' ' . $log['last_name']); ?>
                                            <span class="log-text"><?php echo htmlspecialchars($log['action']); ?></span>
                                        </div>
                                        <div class="log-details">
                                            <?php echo htmlspecialchars($log['details'] ?? ''); ?>
                                        </div>
                                        <div class="log-time">
                                            <?php echo date('M j, Y h:i A', strtotime($log['created_at'])); ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>
            </div>

            <!-- System Statistics -->
            <section class="system-stats">
                <h3>System Overview</h3>
                <div class="stats-grid">
                    <div class="system-stat">
                        <div class="stat-label">Total Attendance Records</div>
                        <div class="stat-value"><?php echo number_format($systemStats['total_attendance_records'] ?? 0); ?></div>
                    </div>
                    <div class="system-stat">
                        <div class="stat-label">Unique Users Attended</div>
                        <div class="stat-value"><?php echo number_format($systemStats['unique_users_attended'] ?? 0); ?></div>
                    </div>
                    <div class="system-stat">
                        <div class="stat-label">Active Days</div>
                        <div class="stat-value"><?php echo number_format($systemStats['unique_attendance_days'] ?? 0); ?></div>
                    </div>
                    <div class="system-stat">
                        <div class="stat-label">Average Attendance/Day</div>
                        <div class="stat-value">
                            <?php 
                            $avgPerDay = ($systemStats['unique_attendance_days'] ?? 0) > 0 ? 
                                round(($systemStats['total_attendance_records'] ?? 0) / ($systemStats['unique_attendance_days'] ?? 1), 1) : 0;
                            echo number_format($avgPerDay);
                            ?>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <script src="js/script.js"></script>
    <script src="js/dashboard.js"></script>
    <script src="js/admin.js"></script>
</body>
</html>
