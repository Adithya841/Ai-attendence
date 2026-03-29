<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();

// Redirect admins to admin dashboard
if ($user['is_admin'] == 1) {
    redirect('admin_dashboard.php');
}

$stats = getAttendanceStats($user['id']);

// Get today's attendance
try {
    $stmt = $pdo->prepare("SELECT * FROM attendance WHERE user_id = ? AND DATE(date) = CURDATE()");
    $stmt->execute([$user['id']]);
    $todayAttendance = $stmt->fetch();
} catch(PDOException $e) {
    $todayAttendance = null;
}

// Get recent attendance records
try {
    $stmt = $pdo->prepare("SELECT * FROM attendance WHERE user_id = ? ORDER BY date DESC LIMIT 7");
    $stmt->execute([$user['id']]);
    $recentAttendance = $stmt->fetchAll();
} catch(PDOException $e) {
    $recentAttendance = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - AI Face Recognition Attendance System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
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
                    <li><a href="dashboard.php" class="nav-link active">Dashboard</a></li>
                    <li><a href="attendance.php" class="nav-link">Mark Attendance</a></li>
                    <li><a href="view_attendance.php" class="nav-link">View Attendance</a></li>
                    <li><a href="profile.php" class="nav-link">Profile</a></li>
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

    <!-- Main Dashboard Content -->
    <main class="dashboard-main">
        <div class="dashboard-container">
            <!-- Welcome Section -->
            <section class="welcome-section">
                <div class="welcome-content">
                    <h2>Welcome back, <?php echo htmlspecialchars($user['first_name']); ?>!</h2>
                    <p>Here's your attendance overview for today</p>
                    <?php if ($todayAttendance): ?>
                        <div class="today-status">
                            <span class="status-badge status-<?php echo $todayAttendance['status']; ?>">
                                <?php echo ucfirst($todayAttendance['status']); ?>
                            </span>
                            <?php if ($todayAttendance['check_in']): ?>
                                <span class="time-info">Checked in at <?php echo date('h:i A', strtotime($todayAttendance['check_in'])); ?></span>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="today-status">
                            <span class="status-badge status-absent">Not Marked</span>
                            <a href="attendance.php" class="btn-primary">Mark Attendance</a>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Stats Grid -->
            <section class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                            <path d="M9 12L11 14L15 10" stroke="#6366F1" stroke-width="2"/>
                            <circle cx="12" cy="12" r="10" stroke="#6366F1" stroke-width="2"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['present'] ?? 0; ?></h3>
                        <p>Present Days</p>
                        <span class="stat-period">Last 30 days</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                            <circle cx="12" cy="12" r="10" stroke="#EF4444" stroke-width="2"/>
                            <line x1="15" y1="9" x2="9" y2="15" stroke="#EF4444" stroke-width="2"/>
                            <line x1="9" y1="9" x2="15" y2="15" stroke="#EF4444" stroke-width="2"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['absent'] ?? 0; ?></h3>
                        <p>Absent Days</p>
                        <span class="stat-period">Last 30 days</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                            <circle cx="12" cy="12" r="10" stroke="#F59E0B" stroke-width="2"/>
                            <path d="M12 6v6l4 2" stroke="#F59E0B" stroke-width="2"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['late'] ?? 0; ?></h3>
                        <p>Late Arrivals</p>
                        <span class="stat-period">Last 30 days</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                            <path d="M12 2L2 7v10c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V7l-10-5z" stroke="#10B981" stroke-width="2"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['total_records'] ?? 0; ?></h3>
                        <p>Total Records</p>
                        <span class="stat-period">Last 30 days</span>
                    </div>
                </div>
            </section>

            <!-- Quick Actions -->
            <section class="quick-actions">
                <h3>Quick Actions</h3>
                <div class="actions-grid">
                    <?php if (!$todayAttendance): ?>
                        <a href="attendance.php" class="action-card">
                            <div class="action-icon">
                                <svg width="32" height="32" viewBox="0 0 24 24" fill="none">
                                    <circle cx="12" cy="12" r="10" stroke="#6366F1" stroke-width="2"/>
                                    <path d="M12 6v6l4 2" stroke="#6366F1" stroke-width="2"/>
                                </svg>
                            </div>
                            <h4>Mark Attendance</h4>
                            <p>Check in for today</p>
                        </a>
                    <?php endif; ?>
                    
                    <a href="view_attendance.php" class="action-card">
                        <div class="action-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none">
                                <rect x="3" y="4" width="18" height="16" rx="2" stroke="#6366F1" stroke-width="2"/>
                                <path d="M8 8h8M8 12h8M8 16h5" stroke="#6366F1" stroke-width="2"/>
                            </svg>
                        </div>
                        <h4>View History</h4>
                        <p>Check attendance records</p>
                    </a>
                    
                    <a href="profile.php" class="action-card">
                        <div class="action-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none">
                                <circle cx="12" cy="8" r="3" stroke="#6366F1" stroke-width="2"/>
                                <path d="M16 15c0-1.66-4-3-4-3s-4 1.34-4 3v1h8v-1z" stroke="#6366F1" stroke-width="2"/>
                            </svg>
                        </div>
                        <h4>Update Profile</h4>
                        <p>Edit your information</p>
                    </a>
                    
                    <?php if (isAdmin()): ?>
                        <a href="admin/" class="action-card">
                            <div class="action-icon">
                                <svg width="32" height="32" viewBox="0 0 24 24" fill="none">
                                    <rect x="3" y="3" width="18" height="18" rx="2" stroke="#6366F1" stroke-width="2"/>
                                    <path d="M9 9h6M9 12h6M9 15h4" stroke="#6366F1" stroke-width="2"/>
                                </svg>
                            </div>
                            <h4>Admin Panel</h4>
                            <p>Manage system</p>
                        </a>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Recent Attendance -->
            <section class="recent-attendance">
                <div class="section-header">
                    <h3>Recent Attendance</h3>
                    <a href="view_attendance.php" class="view-all">View All</a>
                </div>
                <div class="attendance-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Status</th>
                                <th>Location</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentAttendance)): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 2rem;">No attendance records found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentAttendance as $record): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y', strtotime($record['date'])); ?></td>
                                        <td><?php echo $record['check_in'] ? date('h:i A', strtotime($record['check_in'])) : '-'; ?></td>
                                        <td><?php echo $record['check_out'] ? date('h:i A', strtotime($record['check_out'])) : '-'; ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $record['status']; ?>">
                                                <?php echo ucfirst($record['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($record['location'] ?? 'Main Office'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>

    <script src="js/script.js"></script>
    <script src="js/dashboard.js"></script>
</body>
</html>
